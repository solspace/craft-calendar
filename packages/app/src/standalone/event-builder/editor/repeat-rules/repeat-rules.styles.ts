import styled from "styled-components";

export const RepeatRulesWrapper = styled.div`
  display: flex;
  flex-direction: column;
  padding: 0 20px 20px;
  box-sizing: border-box;
  width: 100%;

  > div:not(:last-child) {
    flex-wrap: wrap;
  }
`;

export const FixedDateSections = styled.div`
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
  margin-top: 20px;
  border-block-start: 1px solid var(--gray-200);

  @container calendar-event-controls (max-width: 440px) {
    grid-template-columns: minmax(0, 1fr);
    gap: 0;
  }
`;
