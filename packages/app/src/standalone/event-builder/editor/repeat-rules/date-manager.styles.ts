import { datePickerTheme } from "@cal/components/controls/date-picker/date-picker.theme";
import styled from "styled-components";

export const FixedDatesSection = styled.div`
  padding-top: 16px;
  width: 100%;
`;

export const SectionHeading = styled.div`
  && {
    margin: 0 0 3px;
    padding: 0;
    color: var(--gray-700);
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    line-height: 18px;
  }
`;

export const SectionInstructions = styled.p`
  && {
    margin: 0 0 8px;
    padding: 0;
    color: var(--gray-600);
    font-size: 13px;
    font-weight: 400;
    line-height: 18px;
  }
`;

export const FixedDatesToolbar = styled.div`
  display: flex;
  align-items: center;
  gap: 10px;
`;

export const PickerButtonWrapper = styled.div`
  position: relative;
  flex: 1;

  .react-datepicker-wrapper {
    display: block;
  }

  .react-datepicker-popper {
    z-index: 20;
  }

  ${datePickerTheme}

  .react-datepicker__current-month {
    display: none;
  }

  .react-datepicker__day:not([aria-disabled="true"], .react-datepicker__day--selected) {
    --available-date-fill: color-mix(
      in srgb, var(--gray-300, #a9b5c4) 13%, var(--pane-bg, white)
    );
    background-color: var(--available-date-fill);
    color: var(--gray-900, #263440);
    font-weight: 600;

    &:hover {
      background-color: light-dark(
        color-mix(in srgb, var(--available-date-fill), black 3%),
        color-mix(in srgb, var(--available-date-fill), black 8%)
      );
    }
  }
`;

export const ActionButton = styled.button`
  cursor: pointer;

  &.icon.minus {
    &::before {
      content: "minus";
    }
  }
`;

export const BadgeWrapper = styled.div`
  position: relative;
  flex-shrink: 0;
`;

export const CountBadge = styled.button`
  display: inline-grid;
  place-items: center;
  box-sizing: border-box;
  width: max-content;
  min-width: 36px;
  aspect-ratio: 1;
  padding: 0 5px;

  color: var(--gray-800);
  background: var(--gray-100);
  border: 1px solid var(--gray-300);
  border-radius: 100%;

  font-size: 12px;
  font-weight: 700;
  line-height: 1;
  cursor: pointer;

  &:hover:not(:disabled) {
    background: var(--gray-150);
  }

  &:disabled {
    opacity: 0.5;
    cursor: default;
  }

  &.active {
    --active-background: var(--ui-control-selected-bg, var(--gray-600));
    color: var(--ui-control-selected-color, var(--white));
    background: var(--active-background);
    border-color: var(--active-background);

    &:hover:not(:disabled) {
      background: color-mix(in srgb, var(--active-background) 90%, currentColor);
    }
  }
`;

export const DatesPopover = styled.div`
  position: absolute;
  z-index: 20;

  box-sizing: border-box;
  width: min(350px, calc(100vw - 16px));
  max-height: calc(100vh - 16px);
  padding: 14px;
  overflow-y: auto;

  background: var(--modal-bg, var(--pane-bg));
  color: var(--text-color);
  border: 1px solid var(--modal-border-color, var(--gray-250, var(--gray-200)));
  border-radius: var(--radius-lg, 10px);
  box-shadow: 0 16px 36px light-dark(rgba(15, 23, 42, 0.12), rgba(0, 0, 0, 0.45));

  ul {
    margin: 0;
  }
`;

export const DatesPopoverHeader = styled.div`
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 10px;
`;

export const DatesPopoverTitle = styled.div`
  color: var(--gray-700);
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
`;

export const DateList = styled.ul`
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 5px;
`;

export const DateItem = styled.li`
  display: flex;
  align-items: center;
  gap: 3px;
  padding: 3px 8px;

  background: var(--gray-050);
  border: 1px solid var(--gray-200);
  border-radius: 5px;

  font-family: monospace;
  font-size: 12px;
  line-height: 12px;

  button {
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--gray-600);
    font-size: 14px;
    line-height: 1;
    cursor: pointer;
  }
`;
