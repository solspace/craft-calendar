import styled from "styled-components";
import type { PopoverArrowSide } from "./popover.types";

export const PopoverBridge = styled.div`
  position: relative;
`;

export const PopoverContainer = styled.div<{ $maxHeight?: number }>`
  --calendar-popover-bg: var(--modal-bg, var(--pane-bg));
  --calendar-popover-border: var(--border-hairline-medium);
  --calendar-popover-max-height: ${({ $maxHeight }) => ($maxHeight === undefined ? "calc(100dvh - 32px)" : `${$maxHeight}px`)};
  position: fixed;
  top: 0;
  left: 0;
  /* Match Craft's menu layer. Garnish appends open menus later in the body. */
  z-index: 100;

  border: 1px solid var(--calendar-popover-border);
  border-radius: 5px;
  background-color: var(--calendar-popover-bg);
  color: var(--text-color);
  box-shadow: 0 8px 24px rgb(0 0 0 / 22%);

  &:has(> [data-quick-create-variant]) {
    box-shadow: 0 16px 48px rgb(0 0 0 / 34%);
    box-shadow:
      0 16px 48px rgb(0 0 0 / 34%),
      0 0 24px light-dark(
        color-mix(in srgb, var(--focus-ring-color, var(--link-color)) 15%, transparent),
        rgb(0 0 0 / 55%)
      );
  }
`;

type PopoverArrowProps = {
  side: PopoverArrowSide;
  top?: number;
  left?: number;
};

export const PopoverArrow = styled.span<PopoverArrowProps>`
  position: absolute;
  width: 0;
  height: 0;
  pointer-events: none;
  z-index: 12;

  ${({ side, left, top }) => {
    switch (side) {
      case "top":
        return `
          top: -9px;
          left: ${left ?? 0}px;
          transform: translateX(-50%);

          &::before,
          &::after {
            content: "";
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
          }

          &::before {
            border-left: 9px solid transparent;
            border-right: 9px solid transparent;
            border-bottom: 9px solid var(--calendar-popover-border);
          }

          &::after {
            top: 1px;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-bottom: 8px solid var(--calendar-popover-bg);
          }
        `;

      case "bottom":
        return `
          bottom: -1px;
          left: ${left ?? 0}px;
          transform: translateX(-50%);

          &::before,
          &::after {
            content: "";
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
          }

          &::before {
            border-left: 9px solid transparent;
            border-right: 9px solid transparent;
            border-top: 9px solid var(--calendar-popover-border);
          }

          &::after {
            top: -1px;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-top: 8px solid var(--calendar-popover-bg);
          }
        `;

      case "left":
        return `
          left: -9px;
          top: ${top ?? 0}px;
          transform: translateY(-50%);

          &::before,
          &::after {
            content: "";
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
          }

          &::before {
            border-top: 9px solid transparent;
            border-bottom: 9px solid transparent;
            border-right: 9px solid var(--calendar-popover-border);
          }

          &::after {
            left: 1px;
            border-top: 8px solid transparent;
            border-bottom: 8px solid transparent;
            border-right: 8px solid var(--calendar-popover-bg);
          }
        `;

      default:
        return `
          right: -1px;
          top: ${top ?? 0}px;
          transform: translateY(-50%);

          &::before,
          &::after {
            content: "";
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
          }

          &::before {
            border-top: 9px solid transparent;
            border-bottom: 9px solid transparent;
            border-left: 9px solid var(--calendar-popover-border);
          }

          &::after {
            left: -1px;
            border-top: 8px solid transparent;
            border-bottom: 8px solid transparent;
            border-left: 8px solid var(--calendar-popover-bg);
          }
        `;
    }
  }}
`;
