import { DatePickerHeader } from "@cal/components/controls/date-picker/date-picker.header";
import type { WeekStartDay } from "@cal/types/config";
import { localDisplayDateToUtcTimestamp } from "@cal/utils/date";
import { getDatePickerTranslations } from "@cal/utils/localization";
import translate from "@cal/utils/translations";
import clsx, { type ClassValue } from "clsx";
import { startOfDay } from "date-fns";
import { type FC, forwardRef, useEffect, useRef, useState } from "react";
import DatePicker from "react-datepicker";
import { useCloseOnOutsideInteraction, useDatePopoverPosition } from "./date-manager.hooks";
import {
  ActionButton,
  BadgeWrapper,
  CountBadge,
  DateItem,
  DateList,
  DatesPopover,
  DatesPopoverHeader,
  DatesPopoverTitle,
  FixedDatesSection,
  FixedDatesToolbar,
  PickerButtonWrapper,
  SectionHeading,
  SectionInstructions,
} from "./date-manager.styles";
import type { PickerTriggerProps } from "./repeat-rules.types";

type FixedDateManagerProps = {
  title: string;
  description?: string;
  actionLabel: string;
  actionClass?: ClassValue;
  popoverTitle: string;
  dates: number[];
  openToDate: Date | null;
  weekStartDay: WeekStartDay;
  formatDate: (value: number) => string;
  filterDate: (date: Date) => boolean;
  onAdd: (value: number) => void;
  onRemove: (value: number) => void;
  onClear?: () => void;
};

export const DateManager: FC<FixedDateManagerProps> = ({
  title,
  description,
  actionLabel,
  actionClass,
  popoverTitle,
  dates,
  openToDate,
  weekStartDay,
  formatDate,
  filterDate,
  onAdd,
  onRemove,
  onClear,
}) => {
  const [isPopoverOpen, setIsPopoverOpen] = useState(false);
  const badgeWrapperRef = useRef<HTMLDivElement>(null);
  const badgeRef = useRef<HTMLButtonElement>(null);
  const popoverRef = useRef<HTMLDivElement>(null);
  const popoverPosition = useDatePopoverPosition(
    isPopoverOpen,
    badgeRef,
    popoverRef,
    badgeWrapperRef,
  );

  useEffect(() => {
    if (dates.length === 0) {
      setIsPopoverOpen(false);
    }
  }, [dates.length]);

  useCloseOnOutsideInteraction(isPopoverOpen, [badgeRef, popoverRef], () =>
    setIsPopoverOpen(false),
  );

  return (
    <FixedDatesSection>
      <SectionHeading>{translate(title)}</SectionHeading>

      {description && <SectionInstructions>{translate(description)}</SectionInstructions>}

      <FixedDatesToolbar>
        <BadgeWrapper ref={badgeWrapperRef}>
          <CountBadge
            ref={badgeRef}
            type="button"
            disabled={dates.length === 0}
            className={clsx({ active: isPopoverOpen })}
            onClick={() => {
              if (dates.length === 0) {
                return;
              }

              setIsPopoverOpen((open) => !open);
            }}
          >
            {dates.length}
          </CountBadge>

          {isPopoverOpen && (
            <DatesPopover
              ref={popoverRef}
              style={{
                top: popoverPosition?.top ?? 0,
                left: popoverPosition?.left ?? 0,
                visibility: popoverPosition ? "visible" : "hidden",
              }}
            >
              <DatesPopoverHeader>
                <DatesPopoverTitle>{translate(popoverTitle)}</DatesPopoverTitle>
                {onClear && (
                  <button type="button" className="btn small" onClick={onClear}>
                    {translate("Clear all")}
                  </button>
                )}
              </DatesPopoverHeader>
              <DateList>
                {dates.map((value) => (
                  <DateItem key={value}>
                    <span>{formatDate(value)}</span>
                    <button
                      type="button"
                      aria-label={translate("Remove date {date}", { date: formatDate(value) })}
                      onClick={() => onRemove(value)}
                    >
                      ×
                    </button>
                  </DateItem>
                ))}
              </DateList>
            </DatesPopover>
          )}
        </BadgeWrapper>

        {openToDate ? (
          <PickerButtonWrapper>
            <DatePicker
              {...getDatePickerTranslations()}
              selected={null}
              onChange={(date: Date | null) => {
                if (!date) {
                  return;
                }

                onAdd(localDisplayDateToUtcTimestamp(startOfDay(date)));
              }}
              customInput={
                <PickerTrigger label={actionLabel} className={clsx("btn", actionClass)} />
              }
              shouldCloseOnSelect
              showTimeSelect={false}
              showMonthDropdown
              showYearDropdown
              dropdownMode="select"
              renderCustomHeader={(header) => <DatePickerHeader {...header} />}
              todayButton={translate("Today")}
              openToDate={openToDate}
              calendarStartDay={weekStartDay}
              filterDate={filterDate}
            />
          </PickerButtonWrapper>
        ) : (
          <PickerTrigger label={actionLabel} className={clsx("btn", actionClass)} disabled />
        )}
      </FixedDatesToolbar>
      {!openToDate && (
        <SectionInstructions role="status" style={{ marginBlockStart: 8 }}>
          {translate("No dates to exclude.")}
        </SectionInstructions>
      )}
    </FixedDatesSection>
  );
};

const PickerTrigger = forwardRef<HTMLButtonElement, PickerTriggerProps>(
  ({ label, ...props }, ref) => (
    <ActionButton type="button" ref={ref} {...props}>
      {translate(label)}
    </ActionButton>
  ),
);

PickerTrigger.displayName = "PickerTrigger";
