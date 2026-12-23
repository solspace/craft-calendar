import styled, { createGlobalStyle, css } from "styled-components";

const calendarFrame =
  '<rect x="2" y="3" width="12" height="11" rx="2"/><path d="M2 6h12M5 2v2m6-2v2"/>';
const scheduleIcons = {
  day: `${calendarFrame}<circle cx="5.25" cy="9" r="1" fill="black" stroke="none"/>`,
  week: `${calendarFrame}<rect x="4.2" y="8.5" width="7.6" height="2.2" rx=".6" fill="black" stroke="none"/>`,
  month: `${calendarFrame}<path d="M5 8.5h.1m2.9 0h.1m2.9 0h.1M5 11.2h.1m2.9 0h.1m2.9 0h.1" stroke-width="1.8"/>`,
  year: '<rect x="1.75" y="1.75" width="5" height="5" rx=".8"/><rect x="9.25" y="1.75" width="5" height="5" rx=".8"/><rect x="1.75" y="9.25" width="5" height="5" rx=".8"/><rect x="9.25" y="9.25" width="5" height="5" rx=".8"/>',
  custom:
    '<path d="M2 3.5h3m3 0h6M2 8h7m3 0h2M2 12.5h4m3 0h5"/><circle cx="6.5" cy="3.5" r="1.5"/><circle cx="10.5" cy="8" r="1.5"/><circle cx="7.5" cy="12.5" r="1.5"/>',
} as const;

export type ScheduleIcon = keyof typeof scheduleIcons;

export const scheduleIconStyle = (icon: ScheduleIcon) => ({
  maskImage: `url("data:image/svg+xml,${encodeURIComponent(
    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="none" stroke="black" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">${scheduleIcons[icon]}</svg>`,
  )}")`,
});

const optionRow = css`
  display: flex;
  align-items: center;
  gap: 10px;

  .calendar-event-dropdown-icon {
    width: 15px;
    height: 15px;
    flex: 0 0 15px;
    background-color: currentColor;
    mask-position: center;
    mask-repeat: no-repeat;
    mask-size: contain;
  }

  .calendar-event-dropdown-label {
    flex: 1;
    min-width: 0;
  }
`;

export const DropdownTrigger = styled.button`
  && {
    ${optionRow}
    justify-content: flex-start;
    text-align: start;
    min-height: var(--ui-control-height, 34px);

    :root[data-dark-mode="dark"] & {
      background-color: color-mix(in srgb, var(--button-bg), var(--gray-300) 30%);

      &:hover:not(:disabled), &[aria-expanded="true"] {
        background-color: color-mix(in srgb, var(--button-bg), var(--gray-300) 50%);
      }
    }

    :root:not([data-dark-mode="dark"]) & {
      background-color: var(--gray-200);

      &:hover:not(:disabled), &[aria-expanded="true"] {
        background-color: color-mix(in srgb, var(--gray-200), var(--gray-300) 25%);
      }
    }
  }

  .calendar-event-dropdown-label {
    overflow: hidden;
    text-overflow: ellipsis;
  }
`;

export const DropdownMenuStyles = createGlobalStyle`
  .menu.calendar-event-dropdown-menu [data-schedule-value] {
    ${optionRow}
    box-sizing: border-box;
    min-height: 40px;
    line-height: 20px;
    padding: 8px 14px;

    .calendar-event-dropdown-icon {
      width: 18px;
      height: 18px;
      flex-basis: 18px;
    }
  }

  .calendar-event-dropdown-menu .calendar-event-dropdown-check {
    flex: 0 0 14px;
    height: 14px;
    background: currentColor;
    mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 14 14'%3E%3Cpath d='m1.5 7 3.5 3.5L12.5 3' fill='none' stroke='black' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center / contain no-repeat;
    visibility: hidden;
  }

  .menu.calendar-event-dropdown-menu .sel .calendar-event-dropdown-check {
    visibility: visible;
  }

  :root .menu.calendar-event-dropdown-menu [data-schedule-value].sel:not(.hover, :hover) {
    background: transparent;
    color: var(--text-color);
  }
`;
