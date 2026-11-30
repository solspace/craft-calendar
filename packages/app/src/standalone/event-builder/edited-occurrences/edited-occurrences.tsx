import { EditedOccurrenceIcon } from "@cal/pages/calendar/calendar.edited-occurrence-icon";
import { openOccurrenceEditor } from "@cal/pages/calendar/calendar.events";
import { craftFetch } from "@cal/utils/http";
import translate from "@cal/utils/translations";
import { eventSelectors } from "@event-builder/store/event.slice";
import clsx from "clsx";
import { type FC, useCallback, useEffect, useRef, useState } from "react";
import { useSelector } from "react-redux";
import { SectionHeading, SectionInstructions } from "../editor/repeat-rules/date-manager.styles";
import { OccurrenceActionButton } from "../occurrence-action.styles";
import { findElementEditor, getDraftEventId } from "../occurrence-editor";
import { appSelectors } from "../store/app.slice";
import type { BuilderContext } from "../types";
import {
  EditedOccurrenceItem,
  EditedOccurrenceList,
  EditedOccurrencesWrapper,
} from "./edited-occurrences.styles";
import { formatOccurrenceRange } from "./edited-occurrences.utilities";

export type EditedOccurrence = {
  recurrenceId: string;
  // The projected schedule anchor to use after pending changes are saved into the draft.
  scheduleRecurrenceId?: string;
  start: number;
  end: number;
  allDay: boolean;
  title: string | null;
  changes: string[];
  cancelled: boolean;
  orphaned: boolean;
};

type Props = {
  context: BuilderContext;
  refreshKey?: number;
  onOccurrencesChanged?: (occurrences: EditedOccurrence[]) => void;
};

const SCHEDULE_INPUTS = [
  "start",
  "end",
  "until",
  "timezone",
  "allDay",
  "repeatType",
  "repeatEndType",
  "rrule",
];

// The schedule the way saving posts it: from the builder's hidden inputs
const readSchedule = (node: HTMLElement | null): Record<string, string> => {
  const container = node?.closest("[data-event-builder]");
  const schedule: Record<string, string> = {};

  for (const name of SCHEDULE_INPUTS) {
    const input = container?.querySelector<HTMLInputElement>(`input[name="${name}"]`);
    if (input) {
      schedule[name] = input.value;
    }
  }

  return schedule;
};

/**
 * The event's edited occurrences, including ones the schedule no longer has.
 * Changes made from here are saved into the event's draft.
 */
export const EditedOccurrences: FC<Props> = ({ context, refreshKey, onOccurrencesChanged }) => {
  const ref = useRef<HTMLDivElement>(null);
  const [occurrences, setOccurrences] = useState<EditedOccurrence[]>([]);
  const [busyRecurrenceId, setBusyRecurrenceId] = useState<string | null>(null);
  // Recurrence IDs the unsaved schedule doesn't have; null until it has been checked
  const [notOnSchedule, setNotOnSchedule] = useState<Set<string> | null>(null);
  // Checks can answer out of order, so only the latest one counts
  const latestScheduleCheck = useRef(0);
  const [projected, setProjected] = useState<Map<string, Partial<EditedOccurrence>>>(new Map());
  const schedule = useSelector(eventSelectors.state);
  const formats = useSelector(appSelectors.formats);
  const formatOccurrenceDate = (occurrence: EditedOccurrence): string =>
    formatOccurrenceRange({ ...occurrence, ...projected.get(occurrence.recurrenceId) }, formats);

  // The editor moves on to a draft as soon as there are changes, so its ID wins over the one the page loaded with
  const getEventId = useCallback(
    () => findElementEditor(ref.current)?.settings.elementId ?? context.eventId,
    [context.eventId],
  );

  const load = useCallback(async () => {
    const eventId = getEventId();
    if (!eventId) {
      return;
    }

    const url = new URL(Craft.getActionUrl("calendar/occurrences/list"), window.location.origin);
    url.searchParams.set("eventId", String(eventId));
    url.searchParams.set("siteId", String(context.siteId));

    const response = await craftFetch(url, { headers: { Accept: "application/json" } });
    if (!response.ok) {
      return;
    }

    const data: { occurrences?: EditedOccurrence[] } = await response.json();
    const loaded = data.occurrences ?? [];
    ++latestScheduleCheck.current;
    setOccurrences(loaded);
    setNotOnSchedule(null);
    setProjected(new Map());
  }, [context.siteId, getEventId]);

  // biome-ignore lint/correctness/useExhaustiveDependencies: Reload after a preview occurrence is saved.
  useEffect(() => {
    void load();
  }, [load, refreshKey]);

  const checkSchedule = useCallback(async () => {
    const eventId = getEventId();
    if (!eventId) {
      return;
    }

    const check = ++latestScheduleCheck.current;
    const response = await craftFetch(Craft.getActionUrl("calendar/occurrences/check-schedule"), {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify({ eventId, siteId: context.siteId, ...readSchedule(ref.current) }),
    });

    if (!response.ok) {
      return;
    }

    const data: {
      orphaned?: string[];
      occurrences?: Pick<
        EditedOccurrence,
        "recurrenceId" | "scheduleRecurrenceId" | "start" | "end" | "allDay"
      >[];
    } = await response.json();
    if (check === latestScheduleCheck.current) {
      setNotOnSchedule(new Set(data.orphaned ?? []));
      setProjected(
        new Map(data.occurrences?.map((occurrence) => [occurrence.recurrenceId, occurrence]) ?? []),
      );
    }
  }, [context.siteId, getEventId]);

  // Say which edited occurrences a schedule change would leave behind, before it's saved
  // biome-ignore lint/correctness/useExhaustiveDependencies: Rechecked whenever the schedule changes.
  useEffect(() => {
    ++latestScheduleCheck.current;
    if (occurrences.length === 0) {
      return;
    }

    const timer = setTimeout(() => void checkSchedule(), 400);

    return () => clearTimeout(timer);
  }, [schedule, occurrences, checkSchedule]);

  const isOrphaned = (occurrence: EditedOccurrence): boolean =>
    notOnSchedule ? notOnSchedule.has(occurrence.recurrenceId) : occurrence.orphaned;

  useEffect(() => {
    onOccurrencesChanged?.(
      occurrences.map((occurrence) => ({
        ...occurrence,
        ...projected.get(occurrence.recurrenceId),
        orphaned: notOnSchedule ? notOnSchedule.has(occurrence.recurrenceId) : occurrence.orphaned,
      })),
    );
  }, [occurrences, notOnSchedule, projected, onOccurrencesChanged]);

  // Creating the draft takes a moment, so the buttons stay disabled until the slideout opens
  const edit = async (occurrence: EditedOccurrence) => {
    setBusyRecurrenceId(occurrence.recurrenceId);

    try {
      const eventId = await getDraftEventId(ref.current);
      if (!eventId) {
        return;
      }

      openOccurrenceEditor({
        eventId,
        recurrenceId:
          projected.get(occurrence.recurrenceId)?.scheduleRecurrenceId ?? occurrence.recurrenceId,
        siteId: context.siteId,
        onSave: () => void load(),
      });
    } catch {
      Craft.cp.displayError(translate("Couldn’t open the occurrence for editing."));
    } finally {
      setBusyRecurrenceId(null);
    }
  };

  const discard = async (occurrence: EditedOccurrence, trigger: HTMLButtonElement) => {
    if (!(await Craft.Calendar.confirmOccurrenceReset(trigger, formatOccurrenceDate(occurrence)))) {
      return;
    }

    setBusyRecurrenceId(occurrence.recurrenceId);

    try {
      const eventId = await getDraftEventId(ref.current);
      if (!eventId) {
        return;
      }

      const response = await craftFetch(Craft.getActionUrl("calendar/occurrences/reset"), {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        body: JSON.stringify({
          eventId,
          siteId: context.siteId,
          recurrenceId:
            projected.get(occurrence.recurrenceId)?.scheduleRecurrenceId ?? occurrence.recurrenceId,
        }),
      });

      if (!response.ok) {
        const data: { message?: string } | null = await response.json().catch((): null => null);
        Craft.cp.displayError(data?.message || translate("Couldn’t reset the occurrence."));

        return;
      }

      await load();
    } catch {
      Craft.cp.displayError(translate("Couldn’t reset the occurrence."));
    } finally {
      setBusyRecurrenceId(null);
    }
  };

  return (
    <EditedOccurrencesWrapper ref={ref}>
      {occurrences.length > 0 && (
        <>
          <SectionHeading as="h3">{translate("Edited occurrences")}</SectionHeading>
          <SectionInstructions>
            {translate(
              "Occurrences with their own changes. Changes made here go live with the event.",
            )}
          </SectionInstructions>
          {occurrences.some(isOrphaned) && (
            <SectionInstructions className="warning">
              {translate(
                "Edited occurrences that don’t fall on the schedule are kept, but hidden, until you discard them.",
              )}
            </SectionInstructions>
          )}

          <EditedOccurrenceList>
            {occurrences.map((occurrence) => (
              <EditedOccurrenceItem
                key={occurrence.recurrenceId}
                className={clsx(
                  isOrphaned(occurrence) && "is-orphaned",
                  occurrence.cancelled && "is-cancelled",
                )}
              >
                <div className="occurrence-details">
                  <span className="occurrence-title">{occurrence.title}</span>
                  {occurrence.cancelled && (
                    <span className="occurrence-state cancelled">{translate("Cancelled")}</span>
                  )}
                  {isOrphaned(occurrence) && (
                    <span className="occurrence-state off-schedule">
                      <span data-icon="alert" aria-hidden="true" />
                      {translate("Off schedule")}
                    </span>
                  )}
                </div>
                <div className="occurrence-date">{formatOccurrenceDate(occurrence)}</div>
                <div className="occurrence-changes">
                  <span>{occurrence.changes.join(", ")}</span>
                </div>

                <div className="occurrence-actions">
                  {!isOrphaned(occurrence) && (
                    <OccurrenceActionButton
                      type="button"
                      className="occurrence-edit"
                      aria-label={translate("Edit occurrence on {date}", {
                        date: formatOccurrenceDate(occurrence),
                      })}
                      title={translate("Edit occurrence")}
                      disabled={busyRecurrenceId !== null}
                      onClick={() => void edit(occurrence)}
                    >
                      <EditedOccurrenceIcon />
                    </OccurrenceActionButton>
                  )}
                  <OccurrenceActionButton
                    type="button"
                    className="icon occurrence-discard"
                    data-icon="remove"
                    aria-label={`${translate("Discard")}: ${formatOccurrenceDate(occurrence)}`}
                    title={translate("Removes everything this occurrence changes.")}
                    disabled={busyRecurrenceId !== null}
                    onClick={(event) => void discard(occurrence, event.currentTarget)}
                  />
                </div>
              </EditedOccurrenceItem>
            ))}
          </EditedOccurrenceList>
        </>
      )}
    </EditedOccurrencesWrapper>
  );
};
