import styled from "styled-components";

export const CalendarPreviewWrapper = styled.div`
  container: calendar-schedule-preview / inline-size;

  display: flex;
  flex-direction: row;
  gap: 20px;

  padding: 20px;
  width: 100%;
  min-width: 0;
  box-sizing: border-box;

  > .field {
    margin: 0;
    width: 100%;

    .input {
      display: flex;
      flex-direction: column;
      gap: 10px;

      width: 100%;
    }
  }

  table:not(.data) {
    th, td {
      padding-block: 0;

      &:not(:first-child) {
        padding-inline-start: 0;
      }

      &:not(:last-child) {
        padding-inline-end: 0;
      }
    }
  }

  .fc {
    --fc-border-color: color-mix(in srgb, var(--gray-200) 65%, var(--pane-bg));

    width: 100%;
    min-width: 0;
    max-width: 260px;
    color: var(--gray-600);

    .cancelled-date-label {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      overflow: hidden;
      clip-path: inset(50%);
      white-space: nowrap;
    }

    .fc-edited-date .fc-daygrid-day-frame::after {
      content: "";
      position: absolute;
      top: 4px;
      inset-inline-end: 4px;
      width: 4px;
      height: 4px;
      border-radius: 50%;
      background-color: var(--blue-600);
      pointer-events: none;
    }

    .fc-scrollgrid,
    th,
    td {
      border-color: var(--fc-border-color);
    }

    .fc-col-header-cell {
      background-color: color-mix(in srgb, var(--gray-100) 70%, var(--pane-bg));
      color: var(--gray-600);
      text-align: center;
    }

    .fc-col-header-cell-cushion {
      padding: 5px 0;
      font-weight: 700;
    }

    .fc-header-toolbar {
      margin-bottom: 10px;

      .fc-toolbar-title {
        font-size: 14px;
        font-weight: 600;
        font-family: inherit;
      }

      .fc-button-group {
        display: flex;
        flex-direction: row;
        gap: 3px;
      }

      .fc-button {
        font-size: 10px;
      }

      .fc-today-button {
        display: none;
      }

      .fc-prev-button,
      .fc-next-button {
        display: inline-grid;
        place-items: center;
        inline-size: 30px;
        block-size: 30px;
        padding: 0;
        font-size: 12px;
        outline: none !important;
        box-shadow: none !important;
        border: 0 !important;
        color: var(--gray-700);
        border-radius: var(--radius-lg);
        background-color: color-mix(in srgb, var(--gray-200) 65%, var(--pane-bg));

        &:hover {
          background-color: var(--gray-150);
        }

        &:focus {
          outline: none !important;
        }

        &:focus-visible {
          outline: 2px solid var(--focus-ring-color, var(--link-color)) !important;
          outline-offset: 2px;
        }

        &:active {
          background-color: var(--gray-150);
        }
      }

      .fc-prev-button {
        border-bottom-right-radius: 0;
        border-top-right-radius: 0;
      }

      .fc-next-button {
        border-bottom-left-radius: 0;
        border-top-left-radius: 0;
      }
    }

    .fc-scrollgrid {
      user-select: none;

      > thead {
        font-size: 13px;
      }

      >tbody {

        td.fc-day  {
          padding-inline-start: 0;
          padding-inline-end: 0;
          cursor: pointer;
          background-color: color-mix(in srgb, var(--gray-050) 55%, var(--pane-bg));

          box-sizing: border-box;
          height: 32px;
          padding: 0;
          line-height: 1;
          vertical-align: middle;

          .fc-daygrid-day-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            width: 26px;
            height: 26px;
            padding: 0;
            line-height: 1;
            border: 2px solid transparent;
            border-radius: 50%;
          }

          &.fc-day-today {
            .fc-daygrid-day-number {
              border-color: var(--gray-200);
              border-color: light-dark(
                var(--gray-200),
                color-mix(in srgb, var(--focus-ring-color, var(--link-color)) 70%, var(--gray-200))
              );
            }
          }

          &.fc-has-event {
            background-color: light-dark(
              color-mix(in srgb, var(--gray-200) 78%, var(--pane-bg)),
              color-mix(in srgb, var(--link-color, #8bb8ee) 25%, var(--pane-bg))
            );
            color: var(--text-color);

            .fc-daygrid-day-number {
              font-weight: 600;
            }
          }

          &.fc-excluded-date {
            background-color: light-dark(
              color-mix(in srgb, var(--red-100) 72%, white),
              color-mix(in srgb, var(--fg-error, #ff7b72) 14%, var(--pane-bg))
            );
            color: light-dark(var(--gray-600), var(--fg-error, #ff7b72));
          }

          &.fc-cancelled-date {
            background-color: var(--yellow-050);

            .fc-daygrid-day-number {
              color: var(--yellow-700);
              text-decoration: line-through;
            }
          }

          div.fc-daygrid-day-frame {
            display: flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            height: 31px;
            min-height: 31px;

            .fc-daygrid-day-top {
              display: flex;
              align-items: center;
              justify-content: center;
              flex-direction: row;
              font-size: 13px;
              width: 100%;
            }

            .fc-daygrid-day-events {
              display: none;
            }
          }
        }
      }
    }
  }
`;

export const FullCalendarOccurrencePreviewWrapper = styled.div`
  display: grid;
  grid-template-columns: 260px minmax(0, 1fr);
  align-items: start;
  gap: 16px;

  margin-top: 10px;
  width: 100%;
  box-sizing: border-box;

  @container calendar-schedule-preview (max-width: 449px) {
    grid-template-columns: minmax(0, 1fr);
  }
`;

export const OccurrencePreviewHeading = styled.h4`
  margin: 0;
  padding: 0;
  font-size: 14px;
  font-weight: 700;
  color: var(--gray-700);
`;

export const OccurrencePreviewDescription = styled.p`
  margin: 0;
  padding: 0;
  font-size: 13px;
  color: var(--gray-600);
`;

export const OccurrencePreviewSummary = styled.p`
  margin: 0;
  padding: 0;
  font-size: 13px;
  color: var(--gray-600);
`;

export const OccurrencePreviewDateList = styled.div`
  min-width: 0;

  p {
    padding-top: 57px;
    word-wrap: break-word;
  }
`;

type DateListProps = {
  $count: number;
};

export const DateList = styled.ul<DateListProps>`
  display: flex;
  flex-direction: column;
  justify-content: ${(props) => (props.$count > 7 ? "space-between" : "start")};
  gap: 5px;

  margin: 0;
  padding: 0;
  list-style: none;
`;

export const DateItem = styled.li`
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  margin: 0;
  padding: 4px 6px;

  font-size: 13px;
  line-height: 20px;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;

  background-color: var(--gray-050);
  border: 1px solid var(--gray-200);
  border-radius: var(--small-border-radius, 3px);

  > span {
    flex: 1;
    min-width: 0;
  }

  .occurrence-actions {
    display: inline-flex;
    align-items: center;
    flex: 0 0 auto;
    gap: 0;
  }

  .occurrence-date {
    display: flex;
    align-items: center;
    gap: 6px;
    line-height: 18px;

    > span:first-child {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .occurrence-state {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      overflow: hidden;
      clip-path: inset(50%);
      white-space: nowrap;
    }
  }

  &.is-edited .occurrence-date::after {
    content: "";
    flex: 0 0 4px;
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background-color: var(--blue-600);
  }

  &.is-cancelled {
    background-color: var(--yellow-050);

    .occurrence-date > span:first-child {
      color: var(--gray-600);
      text-decoration: line-through;
    }
  }
`;

export const ScheduleChangeList = styled.ul`
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;

  li {
    padding: 3px 8px;
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-sm);
    background: var(--gray-050);
    font-size: 12px;
    line-height: 1.4;
    color: var(--gray-700);
  }
`;
