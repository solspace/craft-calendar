import { editedOccurrenceAccent } from "@cal/styles/mixins";
import styled from "styled-components";

export const OccurrenceActionButton = styled.button`
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 22px;
  width: 22px;
  height: 22px;
  margin: 0;
  padding: 0;
  border: 0;
  border-radius: var(--small-border-radius, 3px);
  background: transparent;
  color: var(--gray-600);
  font-size: 12px;
  line-height: 1;
  cursor: pointer;

  &::before {
    color: inherit;
    font-size: inherit;
  }

  &.occurrence-edit {
    ${editedOccurrenceAccent}
  }

  &[data-icon="remove"]::before {
    font-size: 16px;
  }

  &:hover:not(:disabled) {
    color: var(--link-color);
  }

  &.occurrence-edit:hover:not(:disabled) {
    background-color: color-mix(in srgb, currentColor 10%, transparent);
  }

  &:is(.occurrence-discard, .occurrence-remove):hover:not(:disabled) {
    color: var(--fg-error, var(--error-color, #b42318));
    background-color: var(--bg-error, #f851491a);
  }

  &:focus-visible {
    outline: 2px solid var(--link-color);
    outline-offset: 1px;
  }

  &:disabled {
    opacity: 0.5;
    cursor: default;
  }
`;
