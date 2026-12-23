import { calendarIconPath } from "@cal/components/controls/date-picker/calendar.icon";
import { DatePicker } from "@cal/components/controls/date-picker/date-picker";
import {
  localDisplayDateToUtcTimestamp,
  utcDateKey,
  utcTimestampToLocalDisplayDate,
} from "@cal/utils/date";
import translate from "@cal/utils/translations";
import { useEffect, useLayoutEffect, useRef } from "react";
import { flushSync } from "react-dom";
import { createRoot, type Root } from "react-dom/client";

import "./picker.css";

const craftDateSelector =
  ":is(.calendar-scheduling-date, .calendar-availability-exceptions) .datewrapper input.text";
const selector = `input[data-calendar-booking-date], ${craftDateSelector}`;

type CraftDateOptions = { dateFormat: string; firstDay?: 0 | 1 | 2 | 3 | 4 | 5 | 6 };
declare const Craft: { datepickerOptions: CraftDateOptions };
declare const $: {
  (input: HTMLInputElement): { datepicker(action: "destroy"): void };
  datepicker: {
    parseDate(format: string, value: string, options: CraftDateOptions): Date | null;
    formatDate(format: string, value: Date, options: CraftDateOptions): string;
  };
};

function detachCraftDatePicker(input: HTMLInputElement) {
  if (input.matches(craftDateSelector) && input.classList.contains("hasDatepicker")) {
    $(input).datepicker("destroy");
  }
}

function dateFromInput(value: string): Date | undefined {
  if (!value) return undefined;
  const date = new Date(`${value}T00:00:00`);
  return Number.isNaN(date.getTime()) ? undefined : date;
}

function focusPickerDay(popup: HTMLElement | null) {
  const target =
    popup?.querySelector<HTMLElement>('.react-datepicker__day[tabindex="0"]') ??
    popup?.querySelector<HTMLElement>(".calendar-picker-nav:not(:disabled)");
  target?.focus({ preventScroll: true });
}

type DateRange = [from: string, until: string];
type BookingDateRules = {
  active: boolean;
  minDate: string;
  maxDate: string | null;
  openWeekdays: number[];
  closedDates: DateRange[];
  customHours: DateRange[];
};

function rulesForInput(input: HTMLInputElement): BookingDateRules | undefined {
  const rules = JSON.parse(input.dataset.bookingDateRules ?? "null");
  const resourceSelector = input.dataset.bookingDateResource;
  if (!resourceSelector) return rules ?? undefined;
  const resource = input.form?.querySelector<HTMLSelectElement>(resourceSelector);
  return resource ? rules?.[resource.value] : undefined;
}

function BookingDatePicker({ input, close }: { input: HTMLInputElement; close: () => void }) {
  const panel = useRef<HTMLDivElement>(null);
  const rules = rulesForInput(input);
  const minDate = dateFromInput(rules?.minDate ?? input.min);
  const maxDate = dateFromInput(rules?.maxDate ?? input.max);
  const localized =
    input.type === "text" && input.matches(craftDateSelector) ? Craft.datepickerOptions : undefined;
  let selected: Date | undefined;
  try {
    selected = localized
      ? ($.datepicker.parseDate(localized.dateFormat, input.value, localized) ?? undefined)
      : dateFromInput(input.value);
  } catch {
    // Keep an unfinished typed value intact until the user selects a date.
  }
  const today = new Date();
  const probe = input.cloneNode() as HTMLInputElement;

  function canSelect(date: Date) {
    const day = utcDateKey(new Date(localDisplayDateToUtcTimestamp(date) * 1000));
    probe.value = day;
    if (!probe.validity.valid) return false;
    if (!rules) return true;
    if (!rules.active || day < rules.minDate || (rules.maxDate && day > rules.maxDate))
      return false;

    const includesDay = ([from, until]: DateRange) => day >= from && day <= until;
    return (
      !rules.closedDates.some(includesDay) &&
      (rules.openWeekdays.includes(date.getDay() || 7) || rules.customHours.some(includesDay))
    );
  }

  useLayoutEffect(() => {
    const popup = panel.current;
    if (!popup) return;

    const gutter = 8;
    const gap = 10;
    const field = input.getBoundingClientRect();
    const widestMonthHeight = popup.offsetHeight + 32;
    const spaceBelow = window.innerHeight - field.bottom - gap - gutter;
    const spaceAbove = field.top - gap - gutter;
    const above = spaceBelow < widestMonthHeight && spaceAbove > spaceBelow;
    popup.dataset.placement = above ? "top" : "bottom";

    function position() {
      if (!popup || !input.isConnected) return;
      const field = input.getBoundingClientRect();
      const center = field.left + field.width / 2;
      const width = popup.offsetWidth;
      const height = popup.offsetHeight;
      const left = Math.max(
        gutter,
        Math.min(center - width / 2, window.innerWidth - width - gutter),
      );
      const anchor = above ? field.top - gap : field.bottom + gap;
      const edge = above
        ? Math.max(height + gutter, Math.min(anchor, window.innerHeight - gutter))
        : Math.max(gutter, Math.min(anchor, window.innerHeight - height - gutter));
      popup.style.left = `${left}px`;
      popup.style.top = `${edge}px`;
      popup.style.setProperty(
        "--booking-picker-arrow",
        `${Math.max(16, Math.min(center - left, width - 16))}px`,
      );
    }

    position();

    function followField(event: Event) {
      if (event.target instanceof Node && popup?.contains(event.target)) return;
      position();
    }

    window.addEventListener("scroll", followField, { capture: true, passive: true });
    window.addEventListener("resize", position);
    return () => {
      window.removeEventListener("scroll", followField, true);
      window.removeEventListener("resize", position);
    };
  }, [input]);

  useEffect(() => {
    const onEscape = (event: KeyboardEvent) => {
      if (event.key !== "Escape") return;
      const target = event.target;
      // The month and year menus handle their own Escape before the date picker closes.
      if (target instanceof Element && target.closest(".calendar-picker-menu")) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      const stopKeyUp = (release: KeyboardEvent) => {
        if (release.key !== "Escape") return;
        window.removeEventListener("keyup", stopKeyUp, true);
        release.stopImmediatePropagation();
      };
      window.addEventListener("keyup", stopKeyUp, true);
      close();
      input.focus({ preventScroll: true });
    };
    window.addEventListener("keydown", onEscape, true);
    const observer = new MutationObserver(() => {
      if (!input.isConnected || input.matches(":disabled") || !input.getClientRects().length)
        close();
    });
    observer.observe(document.body, {
      childList: true,
      subtree: true,
      attributes: true,
      attributeFilter: ["disabled", "hidden"],
    });

    return () => {
      window.removeEventListener("keydown", onEscape, true);
      observer.disconnect();
    };
  }, [input, close]);

  return (
    <div
      ref={panel}
      className="calendar-booking-datepicker"
      role="dialog"
      aria-label={translate("Choose date")}
    >
      <DatePicker
        value={selected ? localDisplayDateToUtcTimestamp(selected) : null}
        datePickerProps={{
          inline: true,
          showMonthDropdown: true,
          showYearDropdown: true,
          dropdownMode: "select",
          calendarStartDay:
            typeof Craft === "undefined" ? undefined : Craft.datepickerOptions?.firstDay,
          minDate,
          maxDate,
          filterDate: canSelect,
          todayButton: canSelect(today) ? (
            <button type="button">{input.dataset.todayLabel || translate("Today")}</button>
          ) : undefined,
          onClickOutside: (event) => {
            if (event.target !== input) close();
          },
          onSelect: () => {
            close();
            input.focus({ preventScroll: true });
          },
        }}
        onChange={(next) => {
          if (next === null) return;
          const date = utcTimestampToLocalDisplayDate(next);
          const value = localized
            ? $.datepicker.formatDate(localized.dateFormat, date, localized)
            : utcDateKey(new Date(next * 1000));
          if (input.value === value) return;
          input.value = value;
          input.dispatchEvent(new Event("input", { bubbles: true }));
          input.dispatchEvent(new Event("change", { bubbles: true }));
        }}
      />
    </div>
  );
}

let active: { input: HTMLInputElement; root: Root; host: HTMLElement } | undefined;
function closePicker() {
  if (!active) return;
  const { input, root, host } = active;
  active = undefined;
  input.setAttribute("aria-expanded", "false");
  root.unmount();
  host.remove();
}

function handleOpen(event: MouseEvent | KeyboardEvent) {
  const input = event.target;
  if (
    event.defaultPrevented ||
    !(input instanceof HTMLInputElement) ||
    !input.matches(selector) ||
    input.matches(":disabled") ||
    input.readOnly
  )
    return;
  event.preventDefault();
  detachCraftDatePicker(input);
  if (active?.input === input) {
    if (event instanceof KeyboardEvent) {
      focusPickerDay(active.host.querySelector(".calendar-booking-datepicker"));
    }
    return;
  }
  closePicker();

  const host = document.createElement("div");
  document.body.append(host);
  const root = createRoot(host);
  input.setAttribute("aria-haspopup", "dialog");
  input.setAttribute("aria-expanded", "true");
  active = { input, root, host };
  flushSync(() => root.render(<BookingDatePicker input={input} close={closePicker} />));
  if (event instanceof KeyboardEvent) {
    focusPickerDay(host.querySelector(".calendar-booking-datepicker"));
  }
}

window.addEventListener(
  "focus",
  (event) => {
    if (event.target instanceof HTMLInputElement) detachCraftDatePicker(event.target);
  },
  true,
);
window.addEventListener("click", handleOpen, true);
window.addEventListener(
  "keydown",
  (event) => {
    const inputIsOpen = active?.input === event.target;
    if (
      (event.key === "ArrowDown" && (event.altKey || inputIsOpen)) ||
      (event.key === "ArrowUp" && inputIsOpen)
    ) {
      handleOpen(event);
    } else if (event.key === "Tab" && inputIsOpen) {
      closePicker();
    }
  },
  true,
);

function addCalendarIcon(input: HTMLInputElement) {
  if (input.parentElement?.classList.contains("calendar-booking-date-control")) return;
  const wrapper = input.closest(".datewrapper") ?? document.createElement("span");
  wrapper.classList.add("calendar-booking-date-control");
  if (!wrapper.isConnected) {
    input.before(wrapper);
    wrapper.append(input);
  }
  const icon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  icon.classList.add("calendar-booking-date-icon");
  icon.setAttribute("viewBox", "0 0 640 640");
  icon.setAttribute("aria-hidden", "true");
  icon.setAttribute("focusable", "false");
  const path = document.createElementNS(icon.namespaceURI, "path");
  path.setAttribute("d", calendarIconPath);
  icon.append(path);
  wrapper.append(icon);
}

document.querySelectorAll<HTMLInputElement>(selector).forEach(addCalendarIcon);
new MutationObserver((records) => {
  for (const { addedNodes } of records) {
    addedNodes.forEach((node) => {
      if (!(node instanceof Element)) return;
      if (node instanceof HTMLInputElement && node.matches(selector)) addCalendarIcon(node);
      node.querySelectorAll<HTMLInputElement>(selector).forEach(addCalendarIcon);
    });
  }
}).observe(document.body, { childList: true, subtree: true });
