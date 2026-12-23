import{a as e,d as t,l as n,s as r,t as i}from"./translations-CL8ZheTP.js";import{r as a}from"./http-Nq9xtrrw.js";import{F as o,t as s}from"./clsx-cTcqfvCk.js";import{t as c}from"./mixins-BwkLGLSB.js";import{m as l}from"./calendar.events-C5eUsYZh.js";var u=`data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCA2NDAgNjQwIj48IS0tIUZvbnQgQXdlc29tZSBGcmVlIHY3LjEuMCBieSBAZm9udGF3ZXNvbWUgLSBodHRwczovL2ZvbnRhd2Vzb21lLmNvbSBMaWNlbnNlIC0gaHR0cHM6Ly9mb250YXdlc29tZS5jb20vbGljZW5zZS9mcmVlIENvcHlyaWdodCAyMDI2IEZvbnRpY29ucywgSW5jLi0tPjxwYXRoIGQ9Ik0yMTYgNjRDMjI5LjMgNjQgMjQwIDc0LjcgMjQwIDg4TDI0MCAxMjhMNDAwIDEyOEw0MDAgODhDNDAwIDc0LjcgNDEwLjcgNjQgNDI0IDY0QzQzNy4zIDY0IDQ0OCA3NC43IDQ0OCA4OEw0NDggMTI4TDQ4MCAxMjhDNTE1LjMgMTI4IDU0NCAxNTYuNyA1NDQgMTkyTDU0NCA0ODBDNTQ0IDUxNS4zIDUxNS4zIDU0NCA0ODAgNTQ0TDE2MCA1NDRDMTI0LjcgNTQ0IDk2IDUxNS4zIDk2IDQ4MEw5NiAxOTJDOTYgMTU2LjcgMTI0LjcgMTI4IDE2MCAxMjhMMTkyIDEyOEwxOTIgODhDMTkyIDc0LjcgMjAyLjcgNjQgMjE2IDY0ek0yMTYgMTc2TDE2MCAxNzZDMTUxLjIgMTc2IDE0NCAxODMuMiAxNDQgMTkyTDE0NCAyNDBMNDk2IDI0MEw0OTYgMTkyQzQ5NiAxODMuMiA0ODguOCAxNzYgNDgwIDE3NkwyMTYgMTc2ek0xNDQgMjg4TDE0NCA0ODBDMTQ0IDQ4OC44IDE1MS4yIDQ5NiAxNjAgNDk2TDQ4MCA0OTZDNDg4LjggNDk2IDQ5NiA0ODguOCA0OTYgNDgwTDQ5NiAyODhMMTQ0IDI4OHoiLz48L3N2Zz4=`,d=e.div`
  position: relative;

  table:not(.data) {
    td,
    th {
      padding-block: 0;

      &:not(:last-child) {
        padding-inline-end: 0;
      }

      &:not(:first-child) {
        padding-inline-start: 0;
      }
    }
  }

  .fc {
    --fc-border-color: var(--border-hairline);
    --fc-page-bg-color: var(--pane-bg);
    --fc-neutral-bg-color: var(--secondary-pane-bg);
    --fc-today-bg-color: color-mix(in srgb, var(--link-color) 6%, var(--pane-bg));
    --fc-button-text-color: var(--button-text-color);
    --fc-button-bg-color: var(--button-bg);
    --fc-button-hover-bg-color: var(--ui-control-bg-hover, var(--button-bg--hover));
    --fc-button-active-bg-color: var(--ui-control-bg-active, var(--button-bg--active));
    --fc-list-event-hover-bg-color: color-mix(in srgb, var(--text-color) 5%, var(--pane-bg));
    --fc-more-link-bg-color: transparent;
    --fc-more-link-text-color: var(--link-color);
    --fc-event-selected-overlay-color: rgb(0 0 0 / 15%);
    --fc-now-indicator-color: var(--fg-error, var(--error-color));

    --calendar-weekend-bg: color-mix(in srgb, var(--pane-bg) 75%, var(--body-bg));
    color: var(--text-color);
  }

  .calendar-now-indicator {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--fc-now-indicator-color);
    pointer-events: none;

    &::before {
      content: "";
      width: 8px;
      height: 8px;
      flex: 0 0 8px;
      border-radius: 50%;
      background: currentColor;
    }

    &::after {
      content: "";
      height: 2px;
      flex: 1 1 auto;
      background: currentColor;
    }

    span {
      flex: 0 0 auto;
      font-size: 12px;
      line-height: 20px;
      font-variant-numeric: tabular-nums;
    }
  }

  .calendar-now-month {
    position: absolute;
    inset-inline: 6px;
    z-index: 7;
    height: 8px;
    transform: translateY(-50%);
  }

  .fc-timegrid-now-indicator-line {
    border-top-width: 2px;
    pointer-events: none;

    &::before {
      content: "";
      position: absolute;
      inset-inline-start: 0;
      top: -1px;
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--fc-now-indicator-color);
      transform: translateY(-50%);
    }
  }

  .fc-timegrid-now-indicator-arrow {
    display: none;
  }

  && .calendar-now-agenda-row td {
    padding: 8px 16px;
    border: 0;
    background: var(--pane-bg);
  }

  .calendar-now-table + .fc-list-empty {
    height: auto;
  }

  .calendar-now-day .fc-list-day-cushion {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 32px;
  }

  .calendar-agenda-today {
    display: inline-flex;
    align-items: center;
    min-height: 20px;
    padding: 0 8px;
    border-radius: 10px;
    background: var(--bg-error);
    color: var(--fc-now-indicator-color);
    font-size: 11px;
    font-weight: 400;
    line-height: 20px;
  }

  @media print {
    .calendar-now-indicator,
    .calendar-now-agenda-row,
    .calendar-now-day,
    .fc-timegrid-now-indicator-container {
      display: none;
    }
  }

  .fc .fc-button-group {
    overflow: hidden;
    border-radius: var(--radius-lg);
  }

  .fc .fc-button-group > .fc-button:not(:first-child) {
    margin-inline-start: 0;
  }

  .fc .fc-button.fc-button-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-sizing: border-box;
    min-height: 36px;
    padding: 7px 14px;
    border: 0;
    border-radius: var(--radius-lg);
    text-shadow: none;
    font-weight: 400;
    line-height: 20px;

    &:disabled {
      color: var(--light-text-color);
      opacity: 1;
    }

    &:not(:disabled).fc-button-active {
      --calendar-view-selected-bg: var(--ui-control-selected-bg, var(--bg-selection-dark));
      --calendar-view-selected-color: var(--ui-control-selected-color, white);
      background-color: var(--calendar-view-selected-bg);
      color: var(--calendar-view-selected-color);

      &:hover {
        background-color: color-mix(
          in srgb, var(--calendar-view-selected-bg) 90%, var(--calendar-view-selected-color)
        );
      }

      &:active {
        background-color: color-mix(
          in srgb, var(--calendar-view-selected-bg) 80%, var(--fc-button-bg-color)
        );
      }
    }

    &:focus,
    &:not(:disabled):active:focus,
    &:not(:disabled).fc-button-active:focus {
      box-shadow: none;
    }

    &:focus-visible {
      outline: 2px solid var(--focus-ring-color, var(--link-color));
      outline-offset: -2px;
    }
  }

  .fc .fc-button-group > .fc-button.fc-button-primary {
    border-radius: 0;
  }

  .fc-view,
  .fc-scrollgrid {
    overflow: hidden;
    border-radius: 4px;
    background: var(--pane-bg);
    box-sizing: border-box;
  }

  .fc-scrollgrid,
  .fc-scrollgrid table,
  .fc-theme-standard td,
  .fc-theme-standard th {
    border-color: var(--border-hairline);
  }

  .fc-col-header-cell {
    background: var(--secondary-pane-bg);
  }

  .fc-col-header-cell-cushion {
    display: block;
    padding: 5px 7px;
    color: var(--gray-700);
    font-size: 18px;
    font-weight: 400;
    text-align: right;
    text-decoration: none;

    &:hover {
      text-decoration: none;
    }
  }

  .fc-dayGridMonth-view {
    .fc-col-header-cell-cushion {
      font-size: 16px;
    }

    .fc-daygrid-day {
      background: var(--pane-bg);
    }

    .fc-daygrid-day.fc-day-today {
      background: var(--fc-today-bg-color);
    }
    
    .fc-daygrid-day.fc-day-sat:not(.fc-day-other):not(.fc-day-today),
    .fc-daygrid-day.fc-day-sun:not(.fc-day-other):not(.fc-day-today) {
      background-color: var(--calendar-weekend-bg);
    }

    .fc-daygrid-day.fc-day-other {
      background-color: var(--secondary-pane-bg);

      .fc-daygrid-day-top {
        opacity: 1;
      }

      .fc-daygrid-day-number {
        color: var(--light-text-color);
      }
    }
  }

  .fc-daygrid-day-top {
    padding: 2px;
  }

  .fc-day-today .fc-daygrid-day-number {
    background-color: var(--primary-button-bg);
    color: #ffffff;
    font-weight: 400;
  }

  .fc-timeGridWeek-view {
    .fc-col-header-cell-cushion {
      position: relative;
      display: flex;
      align-items: center;
      padding-right: 35px;
      min-height: 30px;
      text-align: left;
    }

    .fc-day-header-label {
      color: var(--gray-500);
    }

    .fc-day-header-date {
      position: absolute;
      top: 50%;
      right: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 30px;
      height: 30px;
      border: 1px solid transparent;
      border-radius: 30px;
      transform: translateY(-50%);
      text-align: center;
    }

    .fc-title-today .fc-day-header-date {
      color: #ffffff;
      background-color: var(--primary-button-bg);
    }

    .fc-timegrid-col.fc-day-today {
      background-color: var(--fc-today-bg-color);
    }

    .fc-day-today.fc-col-header-cell {
      background-color: var(--fc-today-bg-color);
    }

    .fc-timegrid-col.fc-day-sat:not(.fc-day-today),
    .fc-timegrid-col.fc-day-sun:not(.fc-day-today) {
      background-color: var(--calendar-weekend-bg);
    }
  }

  .fc-timeGridDay-view {
    .fc-col-header {
      display: none;
    }

    .fc-timegrid-col.fc-day-today {
      background-color: var(--fc-today-bg-color);
    }
  }

  .fc-timegrid-axis {
    border-color: transparent;
  }

  .fc-timegrid-axis-cushion,
  .fc-timegrid-slot-label-cushion {
    padding-right: 4px;
    color: var(--text-color);
  }

  .fc-timegrid-event {
    padding: 0;
    border: none !important;
    border-radius: 0;
    opacity: 0.8;

    .fc-event-main {
      padding: 3px 5px;
    }

    .fc-event-time {
      margin-bottom: 0;
      font-size: 10px;
      white-space: normal;
    }

    .fc-event-title {
      font-size: 11px;
      font-weight: 700;
    }
  }

  .fc-daygrid-event-harness .fc-daygrid-event {
    margin: 1px 3px 0;
    border-radius: 3px;
  }

  .fc-daygrid-event {
    .fc-event-time {
      font-size: 10px;
      font-weight: 400;
    }

    .fc-event-title {
      font-size: 11px;
    }

    &.fc-event-all-day,
    &.fc-event-multi-day {
      padding: 0px 5px 0px;
      border: none !important;
      border-radius: 4px;
    }
  }

  .fc-daygrid-dot-event {
    padding: 0px;
  }

  .fc-daygrid-dot-event.fc-event-single-day,
  .fc-daygrid-dot-event.fc-event-single-day:hover {
    background: transparent;
  }

  .fc-daygrid-dot-event.fc-event-single-day {
    .fc-event-main {
      width: 100%;
      flex: 1 1 auto;
      min-width: 0;
    }

    .fc-event-main-frame-inline {
      display: flex;
      align-items: center;
      gap: 5px;
      min-width: 0;
      width: 100%;
    }

    .fc-color-icon {
      display: inline-block;
      flex: 0 0 auto;
      width: 4px;
      height: 12px;
      border: 0px solid transparent;
      border-radius: 2px;
    }

    .fc-event-title {
      color: var(--text-color);
      font-weight: 400;
    }

    .fc-event-title-container {
      flex: 1 1 auto;
      min-width: 0;
      overflow: hidden;
      white-space: nowrap;
      text-overflow: ellipsis;
    }

    .fc-event-title-inline {
      display: inline;
    }

    .fc-event-time {
      color: var(--light-text-color);
      font-weight: 400;
      flex: 0 0 auto;
      white-space: nowrap;
      margin-left: auto;
    }
  }

  .fc-color-black:not(.fc-daygrid-dot-event) .fc-event-time {
    color: #000000;
  }

  .fc-color-white:not(.fc-daygrid-dot-event) .fc-event-time {
    color: #ffffff;
  }

  .fc-event:is(.fc-timegrid-event, .fc-daygrid-block-event)
    :is(.calendar-overlap-flag, .fc-event-flag) {
    color: inherit;
  }

  .fc-event-cancelled {
    opacity: 0.6;
  }

  && .fc-event.fc-event-cancelled .fc-event-title {
    &,
    &:hover {
      text-decoration: line-through;
    }
  }

  .fc-event-flag {
    display: inline-flex;
    vertical-align: -0.22em;
    margin-inline-end: 4px;
    ${c}

    svg { display: block; }
  }

  .fc-event-disabled {
    opacity: 0.55 !important;
  }

  .fc-more-link {
    margin: 1px 5px 0;
    padding: 0;
    color: var(--fc-more-link-text-color);
  }

  .fc-datepicker-popover {
    position: fixed;
    z-index: 40;
    width: max-content;
    max-width: calc(100vw - 32px);
    transform: translateX(-100%);
    box-shadow: var(--modal-shadow);
    border-radius: var(--radius-lg, 8px);

    .react-datepicker {
      display: block;
      width: 280px;
      max-width: calc(100vw - 32px);
      box-sizing: border-box;
      border: 1px solid var(--border-hairline);
      border-radius: var(--radius-lg, 8px);
      background: var(--pane-bg);
      color: var(--gray-700);
      font-family: inherit;
      font-size: 13px;

      &__month-container,
      &__year-container {
        float: none;
      }

      &__header {
        min-height: 48px;
        box-sizing: border-box;
        padding: 12px 8px 8px;
        border-bottom: 1px solid var(--border-hairline);
        border-radius: var(--radius-lg, 8px) var(--radius-lg, 8px) 0 0;
        background: var(--gray-050);
        color: var(--gray-800);
        font-size: 15px;
        font-weight: 600;
        line-height: 24px;
      }

      &__current-month {
        margin: 0 32px;
        color: var(--gray-800);
        font-size: 15px;
        font-weight: 600;
      }

      &__navigation {
        top: 8px;
        width: 32px;
        height: 32px;
        border-radius: var(--radius-sm, 4px);

        &--previous { left: 8px; }
        &--next { right: 8px; }

        &:hover { background: var(--gray-100); }
      }

      &__navigation-icon::before {
        width: 8px;
        height: 8px;
        border-color: var(--gray-500);
        border-width: 2px 2px 0 0;
      }

      &__navigation:hover *::before { border-color: var(--gray-700); }

      &__month,
      &__year {
        margin: 12px;
      }

      &__month-wrapper,
      &__year-wrapper {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
        max-width: none;
      }

      &__month-wrapper + .react-datepicker__month-wrapper { margin-top: 6px; }

      &__month .react-datepicker__month-text,
      &__year .react-datepicker__year-text {
        width: auto;
        margin: 0;
        padding: 8px 4px;
        border-radius: var(--radius-sm, 4px);
        font-size: 13px;
        font-weight: 600;
        line-height: 22px;
      }

      &__day,
      &__day-name {
        width: 29px;
        margin: 2px;
        line-height: 30px;
      }

      &__day-name {
        color: var(--gray-500);
        font-size: 11px;
        font-weight: 600;
        line-height: 24px;
      }

      &__day-names { margin-top: 6px; }

      &__week-number {
        width: 22px;
        margin: 2px 0;
        color: var(--gray-500);
        font-size: 11px;
        line-height: 30px;
      }

      &__day--keyboard-selected,
      &__month-text--keyboard-selected,
      &__year-text--keyboard-selected {
        background: var(--gray-100);
        color: var(--gray-800);
      }

      &__day:not([aria-disabled="true"]):hover,
      &__month-text:not([aria-disabled="true"]):hover,
      &__year-text:not([aria-disabled="true"]):hover,
      &__week-number:not([aria-disabled="true"]):hover {
        border-radius: var(--radius-sm, 4px);
        background: var(--gray-100);
        color: var(--link-color);
      }

      &__day--selected,
      &__month-text--selected,
      &__year-text--selected,
      &__week-number--selected {
        &,
        &:not([aria-disabled="true"]):hover {
          border-radius: var(--radius-sm, 4px);
          background: var(--ui-control-selected-bg, var(--bg-selection-dark));
          color: var(--ui-control-selected-color, white);
        }
      }

      &__day--today:not(.react-datepicker__day--selected) {
        border-radius: var(--radius-sm, 4px);
        box-shadow: inset 0 0 0 1px var(--gray-300);
      }

      &__month-dropdown-container--select,
      &__year-dropdown-container--select { margin: 4px 3px 0; }

      &__month-select,
      &__year-select {
        max-width: 100%;
        padding: 4px;
        border: 1px solid var(--border-hairline);
        border-radius: var(--radius-sm, 4px);
        background: var(--pane-bg);
        color: var(--gray-700);
        font: inherit;
        font-size: 12px;
      }

      &__navigation:focus-visible,
      &__day:focus-visible,
      &__month-text:focus-visible,
      &__year-text:focus-visible,
      &__week-number:focus-visible {
        outline: 2px solid var(--focus-ring-color, var(--link-color));
        outline-offset: 2px;
      }
    }
  }

  .fc-event [data-calendar-event-title-link] {
    color: inherit;
    text-decoration: none;

    &:hover {
      text-decoration: underline;
    }
  }`,f=e.div`
  .calendar-search-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 20px;
    margin: 0;
  }

  .calendar-search-input {
    position: relative;
    width: 100%;
    max-width: 100%;

    input.text {
      min-height: var(--input-height, 34px);
      padding-inline: 36px;
      border: 1px solid var(--input-border-color);
      border-radius: 5px;
      background: var(--input-bg);
      color: var(--text-color);
      font-size: 14px;
      transition: background 150ms ease, border-color 150ms ease;

      &::placeholder {
        color: var(--gray-600);
        opacity: 1;
      }

      &:focus {
        border-color: var(--focus-ring-color, var(--link-color));
      }
    }

    input::-webkit-search-cancel-button {
      display: none;
    }
  }

  .calendar-search-icon,
  .calendar-search-clear {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gray-500);
  }

  .calendar-search-icon {
    inset-inline-start: 12px;
    font-size: 16px;
    pointer-events: none;
  }

  .calendar-search-clear {
    inset-inline-end: 4px;
    width: 26px;
    height: 26px;
    padding: 0;
    border: 0;
    background: transparent;
    cursor: pointer;

    &:hover {
      color: var(--link-color);
    }

    &:focus-visible {
      outline: 2px solid var(--link-color);
      border-radius: var(--radius-sm);
    }
  }

`,p=e(d)`
  .fc {
    --calendar-weekend-bg: light-dark(#f6f8fb, #1b222b);
    --fc-today-bg-color: light-dark(#f8f8fa, #22272e);
  }

  && .fc-dayGridMonth-view .fc-col-header-cell,
  && .fc-timeGridWeek-view .fc-col-header-cell:not(.fc-day-today) {
    background-color: light-dark(#dce4ee, #354152);
  }

  && .fc-dayGridMonth-view {
    .fc-daygrid-day:not(.fc-day-today) .fc-daygrid-day-number {
      color: var(--text-color);
    }

    .fc-daygrid-day.fc-day-other:not(.fc-day-today) {
      background-color: light-dark(#e9edf3, #202832);

      .fc-daygrid-day-number {
        opacity: 0.6;
      }
    }

    .fc-daygrid-day.fc-day-other.fc-day-today {
      background-color: var(--fc-today-bg-color);

      .fc-daygrid-day-number {
        color: #fff;
      }
    }
  }

  .calendar-event-load-error {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px 16px;
    margin-block-end: 16px;
    padding: 8px 12px;
    border: 1px solid var(--border-warning);
    border-radius: 4px;
    background: var(--bg-warning);
    color: var(--fg-warning);
  }

  .fc-calendarYear-view {
    overflow: visible;
    background: transparent;
  }
  container-type: inline-size;

  && .fc-list {
    border-color: var(--border-hairline);
    border-radius: 8px;
    background: var(--pane-bg);
  }

  && .fc-list-day-cushion {
    padding: 9px 16px;
    background: var(--gray-050);
    color: var(--gray-700);
    font-weight: 600;
    text-align: start;
  }

  .calendar-agenda-day {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    color: inherit;
    text-decoration: none;

    &:hover {
      color: var(--link-color);
      text-decoration: none;
    }

    &:focus-visible {
      outline: 2px solid var(--link-color);
      outline-offset: 3px;
      border-radius: 4px;
    }
  }

  .calendar-agenda-day-number {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border: 1px solid var(--border-hairline);
    border-radius: 7px;
    background: var(--pane-bg);
    font-size: 17px;
    font-weight: 500;
    font-variant-numeric: tabular-nums;
  }

  .calendar-agenda-day-label {
    display: grid;
    gap: 1px;
    font-size: 12px;
    line-height: 1.3;
  }

  .calendar-agenda-day-month {
    color: var(--gray-500);
    font-size: 11px;
    font-weight: 400;
  }

  .fc-day-today .calendar-agenda-day-number {
    background: var(--primary-button-bg);
    border-color: transparent;
    color: white;
  }

  && .fc-list-event td {
    padding: 14px 16px;
    vertical-align: top;
    border-color: var(--border-hairline);
  }

  && .fc-list-event-time {
    min-width: 140px;
    color: var(--gray-600);
    font-size: 13px;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
  }

  && .fc-list-event-graphic {
    width: 0;
    padding: 0;
  }

  && .fc-list-event-dot {
    display: none;
  }

  && .fc-list-event:hover td {
    background: var(--fc-list-event-hover-bg-color);
  }

  && .fc-list-event-title {
    text-align: start;
  }

  && .fc-list-event:hover .fc-event-title {
    color: var(--link-color);
    text-decoration: none;
  }

  && .fc-list-event.fc-event-cancelled {
    opacity: 1;
  }

  .calendar-agenda-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 16px;
  }

  .calendar-agenda-title {
    display: flex;
    flex: 1 1 220px;
    flex-wrap: wrap;
    align-items: center;
    min-width: 0;
    gap: 8px;
    font-size: 14px;

    .fc-event-title {
      color: var(--gray-700);
      font-weight: 600;
      text-align: start;
      cursor: pointer;

      &:hover {
        color: var(--link-color);
      }

      &:focus-visible {
        outline: 2px solid var(--link-color);
        outline-offset: 2px;
      }
    }
  }

  .fc-event-cancelled .calendar-agenda-title .fc-event-title {
    color: var(--gray-500);
  }

  .calendar-agenda-cancelled {
    padding: 1px 7px;
    border: 1px solid var(--border-warning);
    border-radius: 4px;
    background: var(--bg-warning);
    color: var(--fg-warning);
    font-size: 11px;
    font-weight: 400;
  }

  .calendar-agenda-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px 10px;
    margin-top: 5px;
    color: var(--gray-600);
    font-size: 12px;
  }

  .calendar-agenda-calendar {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    max-width: 100%;
    margin-inline-start: auto;
    padding: 1px 7px;
    border: 1px solid var(--border-hairline);
    border-radius: 4px;
    background: var(--gray-050);
    color: var(--gray-600);
    font-size: 11px;
    line-height: 18px;
  }

  .calendar-agenda-calendar-dot {
    width: 7px;
    height: 7px;
    flex: 0 0 7px;
    border-radius: 50%;
  }

  .calendar-agenda-description {
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 1;
    max-width: 78ch;
    overflow: hidden;
    margin-top: 6px;
    color: var(--gray-500);
    font-size: 12px;
    line-height: 1.5;
  }

  .calendar-agenda-location {
    max-width: min(380px, 100%);
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
  }

  .calendar-agenda-event {
    overflow-wrap: anywhere;
  }

  && .fc-list-empty {
    min-height: 180px;
    background: var(--pane-bg);
    color: var(--gray-500);
  }

  .fc-header-toolbar.fc-toolbar {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    align-items: center;
    gap: 16px;
    margin-bottom: 20px;

    .fc-toolbar-chunk {
      display: flex;
      align-items: center;

      &:first-child {
        justify-self: start;
        flex-wrap: wrap;
        gap: 8px 14px;
      }

      &:nth-child(2) {
        justify-self: center;
      }

      &:last-child {
        display: flex;
        justify-content: end;

        justify-self: end;
      }
    }
  }

  @container (max-width: 900px) {
    .fc-header-toolbar.fc-toolbar {
      grid-template-columns: minmax(0, 1fr) auto;

      .fc-toolbar-chunk:nth-child(2) {
        grid-column: 1 / -1;
        grid-row: 2;
        justify-self: start;
      }
    }
  }

  @container (max-width: 540px) {
    .fc-header-toolbar.fc-toolbar {
      grid-template-columns: 1fr;

      .fc-toolbar-chunk:last-child {
        grid-row: 3;
        justify-self: start;
      }
    }

    && .fc-list-event-time {
      min-width: 0;
      white-space: normal;
      width: 90px;
      padding-inline: 12px;
    }
  }

  .fc-toolbar-title {
    margin: 0;
    font-size: 24px;
    font-weight: 500;
    line-height: 1.2;
    color: var(--gray-800);
  }

  .fc-toolbar-chunk > .calendar-agenda-range {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin: 0;
    font-size: 13px;
    white-space: nowrap;

    label {
      color: var(--gray-600);
    }

    .select {
      margin: 0;
    }
  }

  .fc-datepicker-button {
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }

  .fc-button .fc-icon.fc-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    font-size: 20px;
    line-height: 1;
    vertical-align: middle;
  }

  .fc-icon.fc-icon {
    &-datepicker {
      width: 20px;
      height: 20px;
      background-color: currentColor;
      mask-repeat: no-repeat;
      mask-position: center;
      mask-size: contain;
      mask-image: url("${u}");

      &::before, &::after {
        content: none;
      }
    }
  }

  .fc-daygrid-day-number {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 27px;
    height: 27px;
    padding: 0;
    border-radius: 27px;
    color: var(--gray-500);
    font-size: 16px;
    line-height: 1;
    text-decoration: none;

    &:hover {
      text-decoration: none;
    }
  }
`,m=t(n()),h=e.div`
  .calendar-year-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
  }

  .calendar-year-month {
    min-width: 0;
    padding: 16px 12px 12px;
    border: 1px solid var(--border-hairline);
    border-radius: var(--radius-lg, 5px);
    background: var(--pane-bg);

    h3 {
      margin: 0 0 12px;
      text-align: center;
    }

    h3 button {
      padding: 2px 8px;
      border: 0;
      border-radius: 4px;
      background: transparent;
      color: var(--gray-800);
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;

      &:hover {
        background: var(--button-bg--hover);
        color: var(--link-color);
      }
    }
  }

  .calendar-year-weekdays,
  .calendar-year-days {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    text-align: center;
  }

  .calendar-year-weekdays {
    margin-bottom: 5px;
    color: var(--gray-500);
    font-size: 11px;
    font-weight: 600;
    line-height: 24px;
  }

  .calendar-year-days {
    row-gap: 3px;
  }

  .calendar-year-day {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    justify-self: center;
    width: 100%;
    max-width: 36px;
    min-height: 34px;
    padding: 3px 0;
    border: 0;
    border-radius: 5px;
    background: transparent;
    color: var(--text-color);
    font-size: 12px;
    line-height: 18px;
    cursor: pointer;

    &.has-events {
      color: var(--gray-800);
      font-weight: 600;
    }

    &:hover {
      background: var(--button-bg--hover);
      color: var(--link-color);
    }

    &.is-today .calendar-year-day-number {
      min-width: 21px;
      border-radius: 50%;
      background: var(--primary-button-bg);
      color: white;
      line-height: 21px;
    }
  }

  button:focus-visible {
    outline: 2px solid var(--focus-ring-color, var(--link-color));
    outline-offset: 2px;
  }

  button:disabled {
    cursor: default;
    opacity: 0.6;
  }

  .calendar-year-markers {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 3px;
    height: 7px;
    margin-top: 2px;
  }

  .calendar-year-dot {
    display: inline-block;
    width: 5px;
    height: 5px;
    flex: 0 0 5px;
    box-sizing: border-box;
    border-radius: 50%;

    &.is-cancelled {
      border: 1px solid var(--border-warning-emphasis, var(--fg-warning));
      background: var(--bg-warning) !important;
    }
  }

  .calendar-year-more {
    color: var(--gray-500);
    font-size: 9px;
    line-height: 7px;
  }

  .calendar-year-footer {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 8px 16px;
    padding-top: 14px;
    color: var(--gray-500);
    font-size: 12px;
  }

  .calendar-year-legend {
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }

  @container (min-width: 1150px) {
    .calendar-year-grid {
      grid-template-columns: repeat(4, minmax(0, 1fr));
    }
  }

  @container (max-width: 760px) {
    .calendar-year-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }
  }

  @container (max-width: 480px) {
    .calendar-year-grid {
      grid-template-columns: 1fr;
    }
  }
`,g=e.div`
  width: min(${({$compact:e})=>e?`280px`:`340px`}, calc(100vw - 40px));
  padding: 14px 0 6px;
  box-sizing: border-box;

  .day-preview-empty { margin: 0; padding: 0 14px 10px; color: var(--gray-600); font-size: 12px; }
  .day-preview-heading { display: flex; align-items: flex-start; gap: 8px; margin: 0 14px 10px; }
  .day-preview-close {
    display: flex; align-items: center; justify-content: center;
    flex: 0 0 24px; width: 24px; height: 24px; margin: -2px -4px 0 0; padding: 0;
    border: 0; border-radius: 4px; background: transparent; color: var(--gray-500); cursor: pointer;
    &:hover { background: var(--gray-100); color: var(--gray-700); }
    &:focus-visible { outline: 2px solid var(--link-color); outline-offset: 1px; }
  }

  h3 {
    flex: 1;
    min-width: 0;
    margin: 0;
    color: var(--gray-800);
    font-size: 14px;
    font-weight: 600;
    line-height: 1.4;
  }

  ul {
    max-height: 280px;
    margin: 0;
    padding: 0;
    overflow-y: auto;
    list-style: none;
  }

  li :is(button, a) {
    display: flex;
    align-items: start;
    gap: 9px;
    width: 100%;
    margin: 0;
    padding: 9px 14px;
    border: 0;
    background: transparent;
    text-align: start;
    cursor: pointer;
    box-sizing: border-box;
    text-decoration: none;

    &:hover,
    &:focus-visible {
      background: var(--button-bg--hover);
    }

    &.is-cancelled strong {
      text-decoration: line-through;
    }
  }

  .year-preview-dot {
    width: 7px;
    height: 7px;
    flex: 0 0 7px;
    margin-top: 5px;
    border-radius: 50%;
  }

  .year-preview-details {
    display: grid;
    gap: 3px;
    min-width: 0;
    font-size: 12px;
    line-height: 1.4;
  }

  .year-preview-title {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px 7px;
    color: var(--gray-800);
    font-size: 13px;
    overflow-wrap: anywhere;
  }

  .year-preview-time,
  .year-preview-calendar {
    color: var(--gray-600);
  }

  .year-preview-cancelled {
    padding: 1px 5px;
    border: 1px solid var(--border-warning);
    border-radius: 3px;
    background: var(--bg-warning);
    color: var(--fg-warning);
    font-size: 11px;
  }
`,_=r(),v=e=>e.filter(e=>e.start).sort((e,t)=>Number(t.allDay)-Number(e.allDay)||e.start.getTime()-t.start.getTime()||e.title.localeCompare(t.title)).map(e=>({id:e.id,title:e.title,start:e.start,end:e.end??e.start,allDay:e.allDay,color:e.extendedProps.calendarColor||e.backgroundColor,calendarName:e.extendedProps.calendarName,cancelled:e.extendedProps.cancelled,overlapCount:e.extendedProps.overlaps?.count,editUrl:e.url})),y=({date:e,events:t,anchor:n,onEventSelect:r,language:c,formats:u,compact:d=!1,closable:f=!1})=>{let{hidePopover:p}=a(),h=(0,m.useRef)(null),v=(0,m.useRef)(null),y=new Intl.DateTimeFormat(c,{month:`short`,day:`numeric`,year:`numeric`,timeZone:`UTC`}),b=new Intl.DateTimeFormat(c,{...u.time.short.js,timeZone:`UTC`});(0,m.useEffect)(()=>{let e=e=>{e.key===`Escape`&&(p(),f&&n.focus({preventScroll:!0}))},t=e=>{let t=e.target;!n.contains(t)&&!h.current?.contains(t)&&p()};return document.addEventListener(`keydown`,e),document.addEventListener(`pointerdown`,t),()=>{document.removeEventListener(`keydown`,e),document.removeEventListener(`pointerdown`,t)}},[n,p,f]),(0,m.useEffect)(()=>{if(!f)return;let e=requestAnimationFrame(()=>v.current?.focus({preventScroll:!0}));return()=>cancelAnimationFrame(e)},[f]);let x=e=>{let{start:t,end:n}=e;if(e.allDay){let e=new Date(n.getTime()-1);return o(t)===o(e)?i(`All Day`):`${i(`All Day`)} · ${y.format(t)} – ${y.format(e)}`}let r=o(t)===o(n),a=b.format(t),s=b.format(n);return r?`${a} – ${s}`:`${y.format(t)} ${a} – ${y.format(n)} ${s}`};return(0,_.jsxs)(g,{ref:h,$compact:d,"data-calendar-year-preview":!0,role:f?`dialog`:void 0,"aria-label":f?y.format(e):void 0,children:[(0,_.jsxs)(`div`,{className:`day-preview-heading`,children:[(0,_.jsx)(`h3`,{children:e.toLocaleDateString(c,{weekday:`long`,year:`numeric`,month:`long`,day:`numeric`,timeZone:`UTC`})}),f&&(0,_.jsx)(`button`,{ref:v,type:`button`,className:`day-preview-close`,"aria-label":i(`Close`),onClick:()=>{p(),n.focus({preventScroll:!0})},children:(0,_.jsx)(`svg`,{width:`14`,height:`14`,viewBox:`0 0 16 16`,fill:`none`,stroke:`currentColor`,strokeWidth:`1.5`,"aria-hidden":`true`,children:(0,_.jsx)(`path`,{d:`m4 4 8 8M12 4l-8 8`,strokeLinecap:`round`})})})]}),!t.length&&(0,_.jsx)(`p`,{className:`day-preview-empty`,children:i(`No events to display`)}),(0,_.jsx)(`ul`,{children:t.map(e=>{let t=(0,_.jsxs)(_.Fragment,{children:[(0,_.jsx)(`span`,{className:`year-preview-dot`,style:{backgroundColor:e.color}}),(0,_.jsxs)(`span`,{className:`year-preview-details`,children:[(0,_.jsxs)(`span`,{className:`year-preview-title`,children:[(0,_.jsxs)(`strong`,{children:[(0,_.jsx)(l,{count:e.overlapCount}),e.title]}),e.cancelled&&(0,_.jsx)(`span`,{className:`year-preview-cancelled`,children:i(`Cancelled`)})]}),(0,_.jsx)(`span`,{className:`year-preview-time`,children:x(e)}),e.calendarName&&(0,_.jsx)(`span`,{className:`year-preview-calendar`,children:e.calendarName})]})]});return(0,_.jsx)(`li`,{children:e.editUrl?(0,_.jsx)(`a`,{href:e.editUrl,className:s({"is-cancelled":e.cancelled}),children:t}):(0,_.jsx)(`button`,{type:`button`,className:s({"is-cancelled":e.cancelled}),onClick:t=>r(e.id,n,t),children:t})},e.id)})})]})};export{f as a,d as i,v as n,p as o,h as r,y as t};