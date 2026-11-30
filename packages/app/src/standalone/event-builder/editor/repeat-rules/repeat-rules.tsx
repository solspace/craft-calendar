import { DatePicker } from "@cal/components/controls/date-picker/date-picker";
import { Dropdown, type Option } from "@cal/components/controls/dropdown/dropdown";
import { NumberInput } from "@cal/components/controls/number-input/number-input";
import { Flex } from "@cal/styles/components";
import { utcTimestampToLocalDisplayDate } from "@cal/utils/date";
import { getDateLocale } from "@cal/utils/localization";
import { appSelectors } from "@event-builder/store/app.slice";
import { eventActions, eventSelectors } from "@event-builder/store/event.slice";
import type { AppDispatch } from "@event-builder/store/store";
import type { RepeatEndType, RepeatType } from "@event-builder/types";
import { format } from "date-fns";
import { type FC, useMemo } from "react";
import { useDispatch, useSelector } from "react-redux";
import { Frequency } from "rrule";
import { CustomRules } from "./custom/custom-rules";
import { Interval } from "./custom/interval";
import { DateManager } from "./date-manager";
import { FixedDateSections, RepeatRulesWrapper } from "./repeat-rules.styles";
import { useRRuleUpdates } from "./use-rrule";

const options: Option<RepeatType>[] = [
  { value: "NEVER", label: "Never" },
  { value: "DAILY", label: "Every Day", icon: "day" },
  { value: "WEEKLY", label: "Every Week", icon: "week" },
  { value: "MONTHLY", label: "Every Month", icon: "month" },
  { value: "YEARLY", label: "Every Year", icon: "year" },
  { value: "CUSTOM", label: "Custom", icon: "custom" },
] as const;

const endOptions: Option<RepeatEndType>[] = [
  { value: "NEVER", label: "Never" },
  { value: "AFTER", label: "After" },
  { value: "ON_DATE", label: "On date" },
];

const freqOptions = (plural: boolean): Option<Frequency>[] => [
  { value: Frequency.DAILY, label: plural ? "Days" : "Day" },
  { value: Frequency.WEEKLY, label: plural ? "Weeks" : "Week" },
  { value: Frequency.MONTHLY, label: plural ? "Months" : "Month" },
  { value: Frequency.YEARLY, label: plural ? "Years" : "Year" },
];

const repeatCountDebounceMs = 300;

export const RepeatRules: FC = () => {
  const dispatch = useDispatch<AppDispatch>();
  const state = useSelector(eventSelectors.state);
  const weekStartDay = useSelector(appSelectors.weekStartDay);
  const dateFormat = useSelector(appSelectors.formats)?.date.short.icu ?? "P";
  const { repeatType, repeatEndType, count, until, freq, start, interval } = state;
  const showExclusions = repeatType !== "NEVER";

  const {
    addedDates,
    excludedDates,
    addFixedDate,
    removeFixedDate,
    canAddOccurrence,
    canExcludeOccurrence,
    firstExcludableDate,
  } = useRRuleUpdates();

  const pickerStartDate = useMemo(() => utcTimestampToLocalDisplayDate(start), [start]);

  const formatDate = (value: number) =>
    format(utcTimestampToLocalDisplayDate(value), dateFormat, { locale: getDateLocale() });

  return (
    <RepeatRulesWrapper>
      <Flex $alignItems="end" style={{ width: "100%" }}>
        <Dropdown
          translateOptions
          label="Repeats"
          value={repeatType}
          options={options}
          onChange={(value) => dispatch(eventActions.setRepeatType(value as RepeatType))}
        />

        {repeatType === "CUSTOM" && (
          <>
            <Interval />
            <Dropdown
              translateOptions
              label=""
              ariaLabel="Repeat interval"
              value={freq}
              options={freqOptions(interval > 1)}
              onChange={(value) =>
                dispatch(eventActions.setFreq(Number.parseInt(value, 10) as Frequency))
              }
            />
          </>
        )}
      </Flex>

      {repeatType === "CUSTOM" && <CustomRules />}

      {repeatType !== "NEVER" && (
        <Flex style={{ margin: "20px 0 0", width: "100%" }}>
          <Dropdown
            translateOptions
            label="Ends"
            options={endOptions}
            value={repeatEndType}
            onChange={(value) => dispatch(eventActions.setRepeatEndType(value as RepeatEndType))}
          />

          {repeatEndType === "AFTER" && (
            <NumberInput
              label="Times"
              value={count}
              min={1}
              debounceMs={repeatCountDebounceMs}
              onChange={(value) => dispatch(eventActions.setCount(value))}
            />
          )}
          {repeatEndType === "ON_DATE" && (
            <DatePicker
              label=""
              value={until || null}
              onChange={(value) => dispatch(eventActions.setUntil(value))}
              datePickerProps={{
                dateFormat,
                showTimeInput: false,
                showMonthDropdown: true,
                showYearDropdown: true,
                dropdownMode: "select",
                calendarStartDay: weekStartDay,
                minDate: pickerStartDate,
              }}
            />
          )}
        </Flex>
      )}

      <FixedDateSections>
        <DateManager
          title="Additional Dates"
          description="Add dates outside the recurring pattern."
          actionLabel="Add Dates"
          actionClass="icon add dashed"
          popoverTitle="Additional Dates"
          dates={addedDates}
          openToDate={pickerStartDate}
          formatDate={formatDate}
          filterDate={canAddOccurrence}
          weekStartDay={weekStartDay}
          onAdd={(value) => addFixedDate("rdate", value)}
          onRemove={(value) => removeFixedDate("rdate", value)}
        />

        {showExclusions && (
          <DateManager
            title="Excluded Dates"
            description="Remove dates generated by the recurring pattern."
            actionLabel="Remove Dates"
            actionClass="icon dashed minus"
            popoverTitle="Excluded Dates"
            dates={excludedDates}
            openToDate={firstExcludableDate}
            formatDate={formatDate}
            filterDate={canExcludeOccurrence}
            weekStartDay={weekStartDay}
            onAdd={(value) => addFixedDate("exdate", value)}
            onRemove={(value) => removeFixedDate("exdate", value)}
            onClear={() => dispatch(eventActions.clearExcludedDates())}
          />
        )}
      </FixedDateSections>
    </RepeatRulesWrapper>
  );
};
