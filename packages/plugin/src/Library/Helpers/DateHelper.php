<?php

namespace Solspace\Calendar\Library\Helpers;

use Carbon\Carbon;
use craft\i18n\Locale;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Exceptions\DateHelperException;

class DateHelper
{
    public const FLOATING_TIMEZONE = 'floating';
    public const UTC = 'utc';

    private static array $weekDays = [
        'SU' => 'Sunday',
        'MO' => 'Monday',
        'TU' => 'Tuesday',
        'WE' => 'Wednesday',
        'TH' => 'Thursday',
        'FR' => 'Friday',
        'SA' => 'Saturday',
    ];

    private static array $monthNames = [
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    ];

    public static function toLocalized(Carbon $date): Carbon
    {
        return new Carbon($date->toDateTimeString());
    }

    /**
     * A floating date-time as the same wall-clock time in the control panel's timezone, for date inputs and formatting.
     */
    public static function floatingToLocal(Carbon $date): \DateTime
    {
        return new \DateTime($date->format('Y-m-d H:i:s'), new \DateTimeZone(\Craft::$app->getTimeZone()));
    }

    /**
     * A floating date-time formatted for the control panel: the date alone for all-day dates.
     */
    public static function formatFloating(Carbon $date, bool $allDay): string
    {
        $formatter = \Craft::$app->getFormatter();

        return $allDay
            ? $formatter->asDate(self::floatingToLocal($date), Locale::LENGTH_MEDIUM)
            : $formatter->asDatetime(self::floatingToLocal($date), Locale::LENGTH_SHORT);
    }

    public static function formatFloatingRange(Carbon $start, Carbon $end, bool $allDay): string
    {
        $formatter = \Craft::$app->getFormatter();
        $localStart = self::floatingToLocal($start);
        $localEnd = self::floatingToLocal($end);
        $dateFormat = DateFormatHelper::get(DateFormatHelper::TYPE_DATE, length: 'short');
        $startDate = $formatter->asDate($localStart, $dateFormat);
        $sameDay = $start->isSameDay($end);
        $endDate = $sameDay ? '' : $formatter->asDate($localEnd, $dateFormat);

        if ($allDay) {
            $range = $sameDay ? $startDate : $startDate.' – '.$endDate;

            return $range.' ('.Calendar::t('all day').')';
        }

        $timeFormat = DateFormatHelper::get(DateFormatHelper::TYPE_TIME, length: 'short');
        $startTime = $formatter->asTime($localStart, $timeFormat);
        $endTime = $formatter->asTime($localEnd, $timeFormat);

        return $startDate.' '.$startTime.' – '.($sameDay ? '' : $endDate.' ').$endTime;
    }

    public static function parseFloatingCarbon(mixed $value): Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return new Carbon($value->format('Y-m-d H:i:s'), self::UTC);
        }

        if (\is_numeric($value)) {
            return Carbon::createFromTimestampUTC((int) $value);
        }

        if (!\is_string($value)) {
            throw new \InvalidArgumentException(\sprintf(
                'Invalid floating date value type: %s',
                \is_object($value) ? $value::class : \gettype($value),
            ));
        }

        $value = trim($value);
        if ('' === $value) {
            throw new \InvalidArgumentException('Invalid empty floating date value');
        }

        $floatingDate = self::parseFloatingDateString($value);
        if ($floatingDate instanceof Carbon) {
            return $floatingDate;
        }

        return new Carbon($value, self::UTC);
    }

    public static function getCurrentWeekDay(Carbon $date): string
    {
        $weekDays = array_keys(self::$weekDays);

        return $weekDays[$date->dayOfWeek];
    }

    public static function getWeekDays(int $dayOffset = 0): array
    {
        return self::reOrderArray(self::$weekDays, $dayOffset);
    }

    /**
     * Returns a list of weekdays with the day names as abbreviations.
     */
    public static function getWeekDaysShort(
        int $dayOffset = 0,
        int $abbreviationLength = 2,
        bool $translate = false
    ): array {
        $weekDays = self::getWeekDays($dayOffset);
        array_walk(
            $weekDays,
            static function (&$value) use ($abbreviationLength, $translate) {
                $value = substr($value, 0, $abbreviationLength);
                if ($translate) {
                    $value = Calendar::t($value);
                }
            }
        );

        return $weekDays;
    }

    /**
     * Returns a list of month day numbers indexed by that same number.
     */
    public static function getMonthDays(): array
    {
        $monthDays = [];
        for ($i = 1; $i <= 31; ++$i) {
            $monthDays[$i] = $i;
        }

        return $monthDays;
    }

    /**
     * Returns month names indexed by their respective month numbers.
     */
    public static function getMonthNames(bool $translate = false): array
    {
        $monthNames = self::$monthNames;

        if ($translate) {
            array_walk(
                $monthNames,
                static function (&$value) {
                    $value = ucfirst(Calendar::t($value));
                }
            );
        }

        return $monthNames;
    }

    /**
     * Parses seconds into a fully fledged interval.
     */
    public static function getDateIntervalFromSeconds(int $seconds): \DateInterval
    {
        $inverse = 0;
        if ($seconds < 0) {
            $seconds = abs($seconds);
            $inverse = 1;
        }

        $epoch = new \DateTime('@0');
        $fromSeconds = new \DateTime("@{$seconds}");

        $interval = $epoch->diff($fromSeconds);
        $interval->invert = $inverse;

        return $interval;
    }

    /**
     * Compares two Carbon dates and returns -1, 0, 1 respectively.
     */
    public static function compareCarbons(Carbon $carbonA, Carbon $carbonB): int
    {
        return $carbonA <=> $carbonB;
    }

    /**
     * Returns the number of days between two dates __IGNORING THE TIME__
     * For example:
     *   2016-01-01 23:59:59 and 2016-01-02 00:00:00 would have 1 day in between.
     */
    public static function carbonDiffInDays(Carbon $carbonA, Carbon $carbonB): int
    {
        $carbonA = $carbonA->copy()->setTime(0, 0, 0);
        $carbonB = $carbonB->copy()->setTime(0, 0, 0);

        return $carbonA->diffInDays($carbonB, false);
    }

    /**
     * Returns the number of months between two dates __IGNORING THE TIME__
     * For example:
     *   2016-01-31 23:59:59 and 2016-02-01 00:00:00 would have 1 month in between.
     */
    public static function carbonDiffInMonths(Carbon $carbonA, Carbon $carbonB): int
    {
        $diffInYears = $carbonA->year - $carbonB->year;

        return $carbonB->month - ($carbonA->month + ($diffInYears * 12));
    }

    /**
     * Checks whether a $date is below the overlap threshold
     * Returns true if it is below.
     */
    public static function isDateBeforeOverlap(Carbon $date, int $overlapThreshold): bool
    {
        $hourBelowThreshold = $date->hour < $overlapThreshold;
        $hourAtExactThreshold = $date->hour === $overlapThreshold;
        $timeAtZero = '0000' === $date->format('is');

        return $hourBelowThreshold || ($hourAtExactThreshold && $timeAtZero);
    }

    /**
     * All-day events and occurrences end at the end of their last day, the way the event builder stores them.
     */
    public static function allDayEnd(Carbon $lastDay): Carbon
    {
        return $lastDay->copy()->setTime(23, 59, 59);
    }

    /**
     * All-day ends arrive the way FullCalendar and the CP date pickers send them: as the day after
     * the last day. They're stored the way the event builder stores them: at the end of the last day.
     */
    public static function allDayEndFromExclusive(Carbon $start, Carbon $exclusiveEnd): Carbon
    {
        $lastDay = $exclusiveEnd->copy()->startOfDay()->subDay();
        $firstDay = $start->copy()->startOfDay();

        return self::allDayEnd($lastDay < $firstDay ? $firstDay : $lastDay);
    }

    /**
     * The day after an all-day end's last day, which is how FullCalendar expects all-day ends.
     */
    public static function allDayExclusiveEnd(Carbon $end): Carbon
    {
        return $end->copy()->startOfDay()->addDay();
    }

    /**
     * Checks whether $start and $end fall on different days.
     * Ending on the next day before the overlap threshold doesn't count.
     */
    public static function isMultiDay(Carbon $start, Carbon $end, int $overlapThreshold): bool
    {
        $diffInDays = self::carbonDiffInDays($start, $end);
        if ($diffInDays > 1) {
            return true;
        }

        return 1 === $diffInDays && !self::isDateBeforeOverlap($end, $overlapThreshold);
    }

    /**
     * Changes the first day and last day of the week for the given $date Carbon.
     */
    public static function updateWeekStartDate(Carbon $date, int $firstDay = 0): void
    {
        $lastDay = ($firstDay + 6) % 7;

        // $date::setWeekStartsAt($firstDay);
        // $date::setWeekEndsAt($lastDay);
    }

    /**
     * Shifts BYDAY rule forward or backward by a given amount of days.
     *
     * @throws DateHelperException
     */
    public static function shiftByDays(?string $dayList, int $shiftAmount): ?string
    {
        if (!$shiftAmount || empty($dayList)) {
            return $dayList;
        }

        $dayListArray = explode(',', $dayList);

        $modifiedDayList = [];
        foreach ($dayListArray as $day) {
            if (preg_match('/^(-)?(\d+)?(SU|MO|TU|WE|TH|FR|SA)$/', $day, $matches)) {
                $isDayNegative = '-' === $matches[1];
                $offsetNumber = $matches[2];
                $day = strtoupper($matches[3]);
            } else {
                throw new DateHelperException(
                    \sprintf(
                        'shiftByDays() only accepts these array values: %s. %s given.',
                        implode(',', array_keys(self::$weekDays)),
                        $day
                    )
                );
            }

            $date = new Carbon(self::$weekDays[$day], 'UTC');
            $date->addDays($shiftAmount);

            $dayAbbreviation = strtoupper(substr($date->format('D'), 0, 2));
            $modifiedDayList[] = ($isDayNegative ? '-' : '').$offsetNumber.$dayAbbreviation;
        }

        return implode(',', $modifiedDayList);
    }

    /**
     * Shifts BYMONTHDAY rule forward or backward by a given amount of days.
     */
    public static function shiftByMonthDay(?string $monthDayList, int $shiftAmount): ?string
    {
        if (empty($monthDayList)) {
            return $monthDayList;
        }

        $daysInMonth = 31;
        $shiftAmount %= $daysInMonth;

        if (!$shiftAmount) {
            return $monthDayList;
        }

        $monthDayListArray = explode(',', $monthDayList);
        $modifiedMonthDayList = [];
        foreach ($monthDayListArray as $day) {
            $dayIsNegative = $day < 0;
            $day = abs($day) + $shiftAmount;

            if ($day > $daysInMonth) {
                $day %= $daysInMonth;
            } elseif ($day < 0) {
                $day = $daysInMonth - abs($day);
            }

            if (0 === (int) $day) {
                $day = $daysInMonth;
            }

            $modifiedMonthDayList[] = $day * ($dayIsNegative ? -1 : 1);
        }

        return implode(',', $modifiedMonthDayList);
    }

    /**
     * Shifts BYMONTH rule forward or backward by a given amount of days.
     */
    public static function shiftByMonth(?string $monthList, int $shiftAmount): ?string
    {
        if (empty($monthList)) {
            return $monthList;
        }

        $monthsInYear = 12;
        $shiftAmount %= $monthsInYear;

        if (!$shiftAmount) {
            return $monthList;
        }

        $monthListArray = explode(',', $monthList);
        $modifiedMonthList = [];
        foreach ($monthListArray as $month) {
            $dayIsNegative = $month < 0;
            $month = abs($month) + $shiftAmount;

            if ($month > $monthsInYear) {
                $month %= $monthsInYear;
            } elseif ($month < 0) {
                $month = $monthsInYear - abs($month);
            }

            if (0 === (int) $month) {
                $month = $monthsInYear;
            }

            $modifiedMonthList[] = $month * ($dayIsNegative ? -1 : 1);
        }

        return implode(',', $modifiedMonthList);
    }

    /**
     * Sorts an array of dates ASC-endingly.
     */
    public static function sortArrayOfDates(array &$dateArray): void
    {
        usort(
            $dateArray,
            static function (\DateTime $dateA, \DateTime $dateB) {
                if ($dateA < $dateB) {
                    return -1;
                }

                if ($dateA > $dateB) {
                    return 1;
                }

                return 0;
            }
        );
    }

    /**
     * Returns an array of [relativeStartDate, relativeEndDate]
     * The start date will acquire the date from $occurrence, but retain it's time
     * The end date will adjust accordingly.
     *
     * @return array - [relativeStartDate, relativeEndDate]
     */
    public static function getRelativeEventDates(Carbon $startDate, Carbon $endDate, \DateTime $occurrence): array
    {
        $occurrenceStartDate = $startDate->copy();
        $occurrenceStartDate->setDate(
            $occurrence->format('Y'),
            $occurrence->format('m'),
            $occurrence->format('d')
        );
        $occurrenceEndDate = $occurrenceStartDate->copy();
        $occurrenceEndDate->add($startDate->diff($endDate));

        return [$occurrenceStartDate, $occurrenceEndDate];
    }

    public static function getTimezoneOptions(): array
    {
        // Assemble the timezone options array (Technique adapted from http://stackoverflow.com/a/7022536/1688568)
        $timezoneOptions = [];

        $utc = new \DateTime();
        $offsets = [];
        $timezoneIds = [];

        foreach (\DateTimeZone::listIdentifiers() as $timezoneId) {
            $timezone = new \DateTimeZone($timezoneId);
            $transition = $timezone->getTransitions($utc->getTimestamp(), $utc->getTimestamp());
            $abbr = $transition[0]['abbr'];

            $offset = round($timezone->getOffset($utc) / 60);

            if ($offset) {
                $hour = floor($offset / 60);
                $minutes = floor(abs($offset) % 60);

                $format = \sprintf('%+d', $hour);

                if ($minutes) {
                    $format .= ':'.\sprintf('%02u', $minutes);
                }
            } else {
                $format = '';
            }

            $offsets[] = $offset;
            $timezoneIds[] = $timezoneId;
            $timezoneOptions[] = [
                'value' => $timezoneId,
                'label' => 'UTC'.$format.('UTC' !== $abbr ? " ({$abbr})" : '').('UTC' !== $timezoneId ? ' – '.$timezoneId : ''),
            ];
        }

        array_multisort($offsets, $timezoneIds, $timezoneOptions);

        $appended = [self::FLOATING_TIMEZONE => Calendar::t('Floating (Recommended)')];

        return array_merge($appended, $timezoneOptions);
    }

    private static function parseFloatingDateString(string $value): ?Carbon
    {
        if (!preg_match(
            '/^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{2}):(\d{2})(?::(\d{2})(?:\.\d{1,6})?)?(?:Z|[+-]\d{2}:?\d{2})?)?$/',
            $value,
            $matches,
        )) {
            return null;
        }

        $dateTime = \sprintf(
            '%04d-%02d-%02d %02d:%02d:%02d',
            (int) $matches[1],
            (int) $matches[2],
            (int) $matches[3],
            isset($matches[4]) && '' !== $matches[4] ? (int) $matches[4] : 0,
            isset($matches[5]) && '' !== $matches[5] ? (int) $matches[5] : 0,
            isset($matches[6]) && '' !== $matches[6] ? (int) $matches[6] : 0,
        );

        $date = Carbon::createFromFormat('!Y-m-d H:i:s', $dateTime, self::UTC);
        if (!$date instanceof Carbon || $date->format('Y-m-d H:i:s') !== $dateTime) {
            throw new \InvalidArgumentException(\sprintf('Invalid floating date value: %s', $value));
        }

        return $date;
    }

    /**
     * @param int $keyOffset - reorders the array putting $keyOffset amount of elements at the end
     */
    private static function reOrderArray(array $array, int $keyOffset = 0): array
    {
        while ($keyOffset > 0) {
            $key = key($array);
            $value = $array[$key];

            unset($array[$key]);
            $array[$key] = $value;

            --$keyOffset;
        }

        return $array;
    }
}
