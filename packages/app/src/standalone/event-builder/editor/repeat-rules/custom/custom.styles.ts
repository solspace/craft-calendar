import styled from "styled-components";

const RADIUS = "5px";

const ButtonBase = styled.button`
  width: 100%;
  padding: 0.5rem;

  background-color: var(--gray-150);
  border-right: 1px solid var(--gray-050);
  border-bottom: 1px solid var(--gray-050);
  border-left: none;
  border-top: none;
`;

export const MatrixButton = styled(ButtonBase)`
  cursor: pointer;
  width: 100%;

  &:hover {
    background: var(--gray-200);
  }

  &.active {
    color: white;
    background: var(--gray-600);
  }
`;

export const MatrixPlaceholder = styled(ButtonBase)`
  background: var(--gray-150);

  user-select: none;
  pointer-events: none;
`;

const MatrixWrapper = styled.div`
  display: grid;
  gap: 0;
  padding: 0;

  background: var(--button-bg);
  border: 1px solid var(--gray-050);
  border-radius: var(--button-border-radius);

  &, &:after, &:before {
    box-sizing: initial !important;
  }
`;

export const DayMatrixWrapper = styled(MatrixWrapper)`
  grid-template-columns: repeat(7, 1fr);

  ${ButtonBase} {
    &:first-child {
      border-top-left-radius: var(--button-border-radius);
    }

    &:nth-child(7) {
      border-top-right-radius: var(--button-border-radius);
    }

    &:last-child {
      border-bottom-right-radius: var(--button-border-radius);
    }

    &:nth-child(29) {
      border-bottom-left-radius: var(--button-border-radius);
    }

    &:nth-child(7n) {
      border-right: none;
    }

    &:nth-child(n + 29) {
      border-bottom: none;
    }
  }
`;

export const WeekMatrixWrapper = styled(MatrixWrapper)`
  --weekday-selected-bg: var(--ui-control-selected-bg, var(--bg-selection-dark));
  --weekday-selected-color: var(--ui-control-selected-color, #fff);
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 1px;
  border: 0;
  background: var(--pane-bg);

  ${MatrixButton} {
    display: grid;
    place-items: center;
    min-width: 0;
    min-height: var(--ui-control-height, 34px);
    padding: 4px clamp(3px, 1vw, 10px);
    border: 0;
    background: var(--gray-200);
    background: light-dark(
      var(--gray-200),
      color-mix(in srgb, var(--button-bg) 95%, var(--button-text-color))
    );
    color: var(--button-text-color);

    &:hover {
      background: var(--button-bg--hover);
      background: light-dark(
        color-mix(in srgb, var(--gray-200), var(--gray-300) 25%),
        color-mix(in srgb, var(--button-bg) 90%, var(--button-text-color))
      );
    }

    &[aria-pressed="true"] {
      background: var(--weekday-selected-bg);
      color: var(--weekday-selected-color);

      &:hover {
        background: color-mix(in srgb, var(--weekday-selected-bg) 92%, var(--weekday-selected-color));
      }
    }

    &:focus-visible {
      outline: 2px solid var(--focus-ring-color, var(--link-color));
      outline-offset: -2px;
    }

    &:first-child {
      border-start-start-radius: var(--button-border-radius);
      border-end-start-radius: var(--button-border-radius);
    }

    &:last-child {
      border-start-end-radius: var(--button-border-radius);
      border-end-end-radius: var(--button-border-radius);
    }
  }
`;

export const MonthMatrixWrapper = styled(MatrixWrapper)`
  grid-template-columns: repeat(4, 1fr);

  ${ButtonBase} {
    &:first-child {
      border-top-left-radius: ${RADIUS};
    }

    &:nth-child(4) {
      border-top-right-radius: ${RADIUS};
    }

    &:nth-child(9) {
      border-bottom-left-radius: ${RADIUS};
    }

    &:last-child {
      border-bottom-right-radius: ${RADIUS};
    }

    &:nth-child(4n) {
      border-right: none;
    }

    &:nth-child(n + 9) {
      border-bottom: none;
    }
  }
`;
