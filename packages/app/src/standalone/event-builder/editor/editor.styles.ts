import styled from "styled-components";

export const EventEditorWrapper = styled.div`
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1fr);

  padding: 0;
  width: 100%;

  background-color: color-mix(in srgb, var(--gray-100) 55%, var(--pane-bg));
  border-radius: var(--radius-lg);
  box-shadow: 0 2px 6px -1px rgba(0,0,0,.05);

  @container calendar-event-builder (min-width: 760px) {
    grid-template-columns: minmax(0, 1fr) 320px;
  }

  @container calendar-event-builder (min-width: 1140px) {
    grid-template-columns: minmax(0, 1fr) 535px;
  }

  &:before {
    content: "";
    position: absolute;
    z-index: 1;

    inset: 0;
    pointer-events: none;
    border-radius: var(--radius-lg);
    box-shadow: inset 0 0 0 1px var(
      --custom-border-color,
      light-dark(var(--gray-200), var(--input-border-color, var(--gray-200)))
    );
  }
`;

export const DatePickersLightSwitchRepeatRulesWrapper = styled.div`
  container: calendar-event-controls / inline-size;

  display: flex;
  flex-direction: column;

  padding: 0;
  width: 100%;
  min-width: 0;

  background-color: var(--custom-bg-color, color-mix(in srgb, var(--gray-050) 35%, var(--pane-bg)));
`;

export const DatePickersLightSwitchWrapper = styled.div`
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr)) auto;
  align-items: start;
  gap: 16px;

  padding: 20px;
  box-sizing: border-box;

  > .field {
    margin: 0;
    min-width: 0;
  }

  > .field > .input:has(> .lightswitch) {
    display: flex;
    align-items: center;
    min-block-size: 34px;
  }

  @container calendar-event-controls (max-width: 550px) {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  @container calendar-event-controls (max-width: 395px) {
    grid-template-columns: minmax(0, 1fr);
  }
`;
