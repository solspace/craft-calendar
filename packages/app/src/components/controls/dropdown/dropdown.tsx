import translate from "@cal/utils/translations";
import { type FC, useEffect, useId, useRef } from "react";
import { Control, type ControlProps } from "../control";
import { DropdownTrigger, type ScheduleIcon, scheduleIconStyle } from "./dropdown.styles";

export type Option<T = string | number> = {
  value: T;
  label: string;
  icon?: ScheduleIcon;
};

type Props = {
  options: Option[];
  translateOptions?: boolean;
  value?: string | number;
  onChange?: (value: string) => void;
  ariaLabel?: string;
} & ControlProps;

export const Dropdown: FC<Props> = ({
  options,
  value,
  onChange,
  translateOptions = false,
  ariaLabel,
  ...controlProps
}) => {
  const generatedId = useId();
  const id = controlProps.id ?? generatedId;
  const buttonRef = useRef<HTMLButtonElement>(null);
  const menuRef = useRef<HTMLDivElement>(null);
  const entries = options.map((option) => ({
    ...option,
    value: String(option.value),
    label: translateOptions ? translate(option.label) : option.label,
  }));
  const selected = entries.find((option) => option.value === String(value)) ?? entries[0];
  const selectedValue = selected?.value;
  const selectionRef = useRef({ onChange, selectedValue });
  const definition = JSON.stringify(entries);
  const label = translate(ariaLabel ?? controlProps.label ?? "");
  const hasCraftMenu = typeof Garnish !== "undefined" && typeof Garnish.MenuBtn === "function";

  useEffect(() => {
    selectionRef.current = { onChange, selectedValue };
  }, [onChange, selectedValue]);

  useEffect(() => {
    const button = buttonRef.current;
    if (!hasCraftMenu || !button) return;

    // Garnish reparents the menu, so React owns only the trigger.
    const menu = document.createElement("div");
    menu.className = "menu calendar-event-dropdown-menu";
    menu.setAttribute("aria-label", label);
    menu.style.minWidth = `${button.getBoundingClientRect().width}px`;
    menuRef.current = menu;
    const list = document.createElement("ul");
    menu.append(list);

    for (const entry of JSON.parse(definition) as Option<string>[]) {
      const item = document.createElement("li");
      const option = document.createElement("a");
      option.dataset.scheduleValue = entry.value;
      if (entry.icon) {
        const icon = document.createElement("span");
        icon.className = "calendar-event-dropdown-icon";
        icon.setAttribute("aria-hidden", "true");
        Object.assign(icon.style, scheduleIconStyle(entry.icon));
        option.append(icon);
      }

      const text = document.createElement("span");
      text.className = "calendar-event-dropdown-label";
      text.textContent = entry.label;
      const check = document.createElement("span");
      check.className = "calendar-event-dropdown-check";
      check.dataset.icon = "check";
      check.setAttribute("aria-hidden", "true");
      option.append(text, check);
      item.append(option);
      list.append(item);
    }
    button.after(menu);

    const menuButton = new Garnish.MenuBtn(button, {
      onOptionSelect: (option) => {
        const next = option.dataset.scheduleValue;
        menuButton.hideMenu();
        button.focus({ preventScroll: true });
        const selection = selectionRef.current;
        if (next !== undefined && next !== selection.selectedValue) {
          selection.onChange?.(next);
        }
      },
    });
    menuButton.menu.on("show", () => {
      menu.style.minWidth = `${button.getBoundingClientRect().width}px`;
    });
    const dismiss = (event: KeyboardEvent) => {
      if (event.key !== "Escape" || !menuButton.showingMenu) return;
      event.preventDefault();
      event.stopPropagation();
      menuButton.hideMenu();
      button.focus({ preventScroll: true });
    };
    button.addEventListener("keydown", dismiss, true);

    return () => {
      button.removeEventListener("keydown", dismiss, true);
      menuButton.hideMenu();
      menuButton.destroy();
      menu.remove();
      menuRef.current = null;
    };
  }, [definition, hasCraftMenu, label]);

  // biome-ignore lint/correctness/useExhaustiveDependencies: A rebuilt menu also needs the current selection applied.
  useEffect(() => {
    menuRef.current?.querySelectorAll<HTMLElement>("[data-schedule-value]").forEach((option) => {
      option.classList.toggle("sel", option.dataset.scheduleValue === selectedValue);
    });
  }, [definition, hasCraftMenu, label, selectedValue]);

  return (
    <Control {...controlProps} id={id}>
      {hasCraftMenu ? (
        <DropdownTrigger
          ref={buttonRef}
          id={id}
          type="button"
          className="btn menubtn fullwidth"
          aria-label={label ? `${label}: ${selected?.label ?? ""}` : selected?.label}
          disabled={!entries.length}
        >
          {selected?.icon && (
            <span
              className="calendar-event-dropdown-icon"
              style={scheduleIconStyle(selected.icon)}
              aria-hidden="true"
            />
          )}
          <span className="calendar-event-dropdown-label">{selected?.label}</span>
        </DropdownTrigger>
      ) : (
        <div className="select fullwidth">
          <select
            id={id}
            aria-label={ariaLabel ? label : undefined}
            className="fullwidth"
            value={selectedValue}
            onChange={(event) => onChange?.(event.target.value)}
          >
            {entries.map((entry) => (
              <option key={entry.value} value={entry.value}>
                {entry.label}
              </option>
            ))}
          </select>
        </div>
      )}
    </Control>
  );
};
