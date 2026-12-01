(() => {
    const selector = 'input[type="date"]';
    const labels = document.currentScript.dataset;
    const locale = document.documentElement.lang || undefined;
    const dayLabel = new Intl.DateTimeFormat(locale, { dateStyle: "full", timeZone: "UTC" });
    const monthLabel = new Intl.DateTimeFormat(locale, { month: "long", year: "numeric", timeZone: "UTC" });
    const weekdayLabel = new Intl.DateTimeFormat(locale, { weekday: "short", timeZone: "UTC" });
    const dayNumber = new Intl.NumberFormat(locale);
    let activePicker;

    function dateAt(year, month, day) {
        const date = new Date(0);
        date.setUTCFullYear(year, month, day);
        return date;
    }

    function inputValue(date) {
        return [
            String(date.getUTCFullYear()).padStart(4, "0"),
            String(date.getUTCMonth() + 1).padStart(2, "0"),
            String(date.getUTCDate()).padStart(2, "0"),
        ].join("-");
    }

    function button(text, action, accessibleLabel) {
        const control = document.createElement("button");
        control.type = "button";
        control.textContent = text;
        if (accessibleLabel) control.setAttribute("aria-label", accessibleLabel);
        control.addEventListener("click", action);
        return control;
    }

    function openCalendar(input) {
        if (activePicker?.input === input && activePicker.popover.matches(":popover-open")) return;
        if (activePicker) {
            activePicker.input.setAttribute("aria-expanded", "false");
            activePicker.popover.remove();
        }

        const now = new Date();
        const today = dateAt(now.getFullYear(), now.getMonth(), now.getDate());
        const todayValue = inputValue(today);
        const probe = input.cloneNode();
        const canSelect = (value) => {
            probe.value = value;
            return probe.value === value && probe.validity.valid;
        };
        const initial = input.value || (input.min > todayValue ? input.min : input.max && input.max < todayValue ? input.max : todayValue);
        let month = new Date(initial + "T00:00:00Z");

        const popover = document.createElement("div");
        popover.className = "calendar-demo-date-picker";
        popover.popover = "auto";
        popover.setAttribute("role", "dialog");
        popover.setAttribute("aria-label", labels.chooseDate);

        function selectDate(value) {
            if (value && !canSelect(value)) return;
            if (input.value !== value) {
                input.value = value;
                input.dispatchEvent(new Event("input", { bubbles: true }));
                input.dispatchEvent(new Event("change", { bubbles: true }));
            }
            popover.hidePopover();
            input.focus();
        }

        const header = document.createElement("div");
        header.className = "calendar-demo-date-picker__header";
        const heading = document.createElement("strong");
        heading.setAttribute("aria-live", "polite");
        const previous = button("‹", () => moveMonth(-1), labels.previousMonth);
        const next = button("›", () => moveMonth(1), labels.nextMonth);
        header.append(heading, previous, next);

        const days = document.createElement("div");
        days.className = "calendar-demo-date-picker__days";
        const footer = document.createElement("div");
        footer.className = "calendar-demo-date-picker__footer";
        const todayButton = button(labels.today, () => selectDate(todayValue));
        todayButton.disabled = !canSelect(todayValue);
        footer.append(button(labels.clear, () => selectDate("")), todayButton);
        popover.append(header, days, footer);

        function renderDays(focusValue) {
            const year = month.getUTCFullYear();
            const index = month.getUTCMonth();
            const first = dateAt(year, index, 1);
            const lastDay = dateAt(year, index + 1, 0).getUTCDate();
            heading.textContent = monthLabel.format(first);
            previous.disabled = first.getUTCFullYear() === 1 && index === 0
                || !!input.min && inputValue(dateAt(year, index, 0)) < input.min;
            next.disabled = !!input.max && inputValue(dateAt(year, index + 1, 1)) > input.max;
            days.replaceChildren();
            for (let weekday = 4; weekday <= 10; weekday++) {
                const label = document.createElement("span");
                label.textContent = weekdayLabel.format(dateAt(1970, 0, weekday));
                days.append(label);
            }
            for (let blank = 0; blank < first.getUTCDay(); blank++) days.append(document.createElement("span"));
            for (let day = 1; day <= lastDay; day++) {
                const date = dateAt(year, index, day);
                const value = inputValue(date);
                const choice = button(dayNumber.format(day), () => selectDate(value), dayLabel.format(date));
                choice.dataset.date = value;
                choice.disabled = !canSelect(value);
                choice.tabIndex = -1;
                choice.setAttribute("aria-pressed", String(value === input.value));
                if (value === todayValue) choice.setAttribute("aria-current", "date");
                days.append(choice);
            }
            const enabledDays = [...days.querySelectorAll("button:not(:disabled)")];
            const current = enabledDays.find((day) => day.dataset.date === (focusValue || input.value))
                ?? enabledDays.find((day) => day.dataset.date === todayValue)
                ?? enabledDays[0];
            if (current) current.tabIndex = 0;
            return current;
        }

        function moveMonth(offset) {
            month = dateAt(month.getUTCFullYear(), month.getUTCMonth() + offset, 1);
            renderDays();
            if (document.activeElement.disabled) (offset < 0 ? next : previous).focus();
        }

        days.addEventListener("keydown", (event) => {
            const offsets = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
            const offset = offsets[event.key];
            if (!offset || !event.target.dataset.date) return;
            event.preventDefault();
            const date = new Date(event.target.dataset.date + "T00:00:00Z");
            date.setUTCDate(date.getUTCDate() + offset);
            const value = inputValue(date);
            if (!canSelect(value)) return;
            month = date;
            renderDays(value)?.focus();
        });

        const initialFocus = renderDays();
        const container = input.closest(".modal, dialog") || document.body;
        container.append(popover);
        activePicker = { input, popover };
        input.setAttribute("aria-haspopup", "dialog");
        input.setAttribute("aria-expanded", "true");
        popover.addEventListener("toggle", (event) => {
            if (event.newState !== "closed") return;
            const focusWasInside = popover.contains(document.activeElement);
            input.setAttribute("aria-expanded", "false");
            popover.remove();
            if (focusWasInside) input.focus();
            if (activePicker?.popover === popover) activePicker = undefined;
        });
        popover.showPopover();

        const anchor = input.getBoundingClientRect();
        const { offsetWidth: width, offsetHeight: height } = popover;
        const top = anchor.bottom + height + 6 <= window.innerHeight ? anchor.bottom + 6 : anchor.top - height - 6;
        popover.style.left = Math.max(8, Math.min(anchor.left, window.innerWidth - width - 8)) + "px";
        popover.style.top = Math.max(8, Math.min(top, window.innerHeight - height - 8)) + "px";
        (initialFocus ?? (next.disabled ? footer.querySelector("button") : next)).focus({ preventScroll: true });
    }

    function showPicker(event) {
        const input = event.target;
        if (event.defaultPrevented || !input.matches?.(selector) || input.matches(":disabled") || input.readOnly) return;
        if (typeof HTMLElement.prototype.showPopover === "function") {
            event.preventDefault();
            input.focus({ preventScroll: true });
            openCalendar(input);
        } else {
            try { input.showPicker?.(); } catch { /* Keep the browser's date control available. */ }
        }
    }

    // Capture before a booking form's own click handler can open the browser picker.
    document.addEventListener("click", showPicker, true);
    document.addEventListener("keydown", (event) => {
        if (event.altKey && event.key === "ArrowDown") showPicker(event);
    });
})();
