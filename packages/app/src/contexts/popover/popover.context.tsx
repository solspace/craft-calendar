import {
  createContext,
  type FC,
  type PropsWithChildren,
  type ReactNode,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
} from "react";
import { createPortal } from "react-dom";
import { usePopoverPosition } from "./popover.hooks";
import { PopoverArrow, PopoverBridge, PopoverContainer } from "./popover.styles";
import type { PopoverAnchor, ShowPopoverOptions } from "./popover.types";

type PopoverContextType = {
  showPopover: (content: ReactNode, anchor: PopoverAnchor, options?: ShowPopoverOptions) => void;
  hidePopover: () => void;
  keepPopoverOpen: () => void;
};

type PopoverState = {
  content: ReactNode;
  anchor: PopoverAnchor;
  options?: ShowPopoverOptions;
};

const PopoverContext = createContext<PopoverContextType | null>(null);

export const usePopover = () => {
  const context = useContext(PopoverContext);
  if (!context) {
    throw new Error("usePopover must be used within a PopoverProvider");
  }

  return context;
};

export const PopoverProvider: FC<PropsWithChildren> = ({ children }) => {
  const [state, setState] = useState<PopoverState>();
  const popoverRef = useRef<HTMLDivElement>(null);
  const closeTimer = useRef<ReturnType<typeof setTimeout> | undefined>(undefined);
  const autoClosePaused = useRef(false);

  const showPopover = useCallback<PopoverContextType["showPopover"]>((content, anchor, options) => {
    clearTimeout(closeTimer.current);
    autoClosePaused.current = false;
    setState({ content, anchor, options });
  }, []);

  const hidePopover = useCallback(() => {
    clearTimeout(closeTimer.current);
    setState(undefined);
  }, []);

  const keepPopoverOpen = useCallback(() => {
    clearTimeout(closeTimer.current);
    autoClosePaused.current = true;
  }, []);

  // Opening a preview shouldn't rerender (and remount) FullCalendar's custom views.
  const controls = useMemo(
    () => ({ showPopover, hidePopover, keepPopoverOpen }),
    [showPopover, hidePopover, keepPopoverOpen],
  );

  const layout = usePopoverPosition({ state, popoverRef });
  const closeDelayMs = state?.options?.closeDelayMs;

  const cancelClose = useCallback(() => clearTimeout(closeTimer.current), []);

  const scheduleClose = useCallback(
    ({ relatedTarget }: { relatedTarget: EventTarget | null }) => {
      if (closeDelayMs === undefined || autoClosePaused.current) {
        return;
      }

      clearTimeout(closeTimer.current);
      const anchor = state?.anchor;
      if (
        relatedTarget instanceof Node &&
        (popoverRef.current?.contains(relatedTarget) ||
          (anchor instanceof HTMLElement && anchor.contains(relatedTarget)))
      ) {
        return;
      }

      closeTimer.current = setTimeout(() => setState(undefined), closeDelayMs);
    },
    [closeDelayMs, state?.anchor],
  );

  useEffect(() => {
    const anchor = state?.anchor;
    if (closeDelayMs === undefined || !(anchor instanceof HTMLElement)) {
      return;
    }

    anchor.addEventListener("mouseenter", cancelClose);
    anchor.addEventListener("mouseleave", scheduleClose);

    return () => {
      anchor.removeEventListener("mouseenter", cancelClose);
      anchor.removeEventListener("mouseleave", scheduleClose);
    };
  }, [state, closeDelayMs, cancelClose, scheduleClose]);

  useEffect(() => () => clearTimeout(closeTimer.current), []);

  const PopoverElement = state?.content ? (
    <PopoverContainer
      $maxHeight={layout?.maxHeight}
      ref={popoverRef}
      onMouseEnter={cancelClose}
      onMouseLeave={scheduleClose}
      style={{
        top: layout?.top ?? 0,
        left: layout?.left ?? 0,
        visibility: layout ? "visible" : "hidden",
        pointerEvents: "auto",
      }}
    >
      {layout && (
        <PopoverArrow side={layout.arrow.side} top={layout.arrow.top} left={layout.arrow.left} />
      )}
      {layout?.hoverBridge && (
        <span aria-hidden="true" style={{ position: "fixed", ...layout.hoverBridge }} />
      )}
      {state.content}
    </PopoverContainer>
  ) : null;

  return (
    <PopoverContext.Provider value={controls}>
      <PopoverBridge>
        {children}
        {PopoverElement && createPortal(PopoverElement, document.body)}
      </PopoverBridge>
    </PopoverContext.Provider>
  );
};
