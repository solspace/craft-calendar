<?php

namespace Solspace\Calendar\Library\Scheduling;

/** Availability is calculated in local wall time; saved booking times are UTC. */
class Availability
{
    public static function effectiveIncrement(int $increment, int $duration): int
    {
        return max(1, 0 === $increment ? $duration : $increment);
    }

    public static function configurationErrors(array $settings): array
    {
        $errors = [];
        foreach (['availableFrom', 'availableUntil'] as $attribute) {
            if (null !== ($settings[$attribute] ?? null) && '' !== $settings[$attribute] && !self::validDate($settings[$attribute])) {
                $errors[$attribute][] = 'Availability dates must use a valid date (YYYY-MM-DD).';
            }
        }
        if (!empty($settings['availableFrom']) && !empty($settings['availableUntil']) && $settings['availableUntil'] < $settings['availableFrom']) {
            $errors['availableUntil'][] = 'Available Until must be on or after Available From.';
        }
        foreach ($settings['hours'] ?? [] as $row) {
            if (!\is_array($row) || false === filter_var($row['day'] ?? null, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 7]]) || !self::validPeriod($row)) {
                $errors['hours'][] = 'Opening hours need a weekday and valid start and end times (HH:MM).';

                break;
            }
        }
        if (\count($settings['hours'] ?? []) > 100 || \count($settings['exceptions'] ?? []) > 100) {
            $errors['exceptions'][] = 'Use no more than 100 opening periods or exceptions.';
        }
        foreach ($settings['exceptions'] ?? [] as $row) {
            if (!\is_array($row) || !self::validDate($row['dateFrom'] ?? '') || !self::validDate($row['dateTo'] ?? '') || $row['dateTo'] < $row['dateFrom'] || !\in_array($row['type'] ?? '', ['closed', 'hours', 'block'], true) || ('closed' !== $row['type'] && !self::validPeriod($row))) {
                $errors['exceptions'][] = 'Exceptions need valid dates (YYYY-MM-DD), a type, and start and end times unless closed.';

                break;
            }
        }

        return $errors;
    }

    public static function effectiveBuffer(array $settings): int
    {
        return $settings['allowOverlap'] ? 0 : max(0, (int) $settings['buffer']);
    }

    /** @return array<array{start: string, end: string, label: string, available?: bool, unavailableReason?: string}> */
    public static function slots(array $settings, string $date, array $busy = [], ?\DateTimeImmutable $now = null, bool $public = true, bool $firstOnly = false, ?\DateTimeImmutable $notBefore = null, bool $includeBooked = false): array
    {
        // Occupied slots are only exposed to the permission-checked staff picker.
        $includeBooked = $includeBooked && !$public;
        if (!self::dateIsAvailable($settings, $date) || self::configurationErrors($settings)) {
            return [];
        }
        $zone = new \DateTimeZone($settings['timezone']);
        $now ??= new \DateTimeImmutable('now', $zone);
        $localNow = $now->setTimezone($zone);
        if ($public && ($date < $localNow->format('Y-m-d') || $date > $localNow->modify('+'.(int) $settings['maximumAdvance'].' days')->format('Y-m-d'))) {
            return [];
        }
        [$periods, $blocks] = self::dayRules($settings, $date, $zone);
        if (!$periods) {
            return [];
        }
        $slots = [];
        $blocks = self::intervals($blocks);
        $busy = $settings['allowOverlap'] ? [] : $busy;
        [$bookingTimes, $bookingIntervals] = $includeBooked ? self::bookingTimes($busy) : [[], []];
        $busy = self::intervals($busy);
        $increment = self::effectiveIncrement((int) $settings['increment'], (int) $settings['duration']) * 60;
        $duration = max(1, (int) $settings['duration']) * 60;
        $buffer = self::effectiveBuffer($settings) * 60;
        $earliest = $now->getTimestamp() + (int) $settings['minimumNotice'] * 3600;
        if ($notBefore) {
            $earliest = $public ? max($earliest, $notBefore->getTimestamp()) : $notBefore->getTimestamp();
        }
        foreach ($periods as ['start' => $opening, 'end' => $closing]) {
            for ($stamp = $opening->getTimestamp(); $stamp + $duration + $buffer <= $closing->getTimestamp(); $stamp += $increment) {
                if (($public || $notBefore) && $stamp < $earliest) {
                    continue;
                }
                $start = $opening->setTimestamp($stamp);
                $end = $start->setTimestamp($stamp + $duration);
                if (self::overlaps($stamp, $stamp + $duration + $buffer, $blocks)) {
                    continue;
                }
                $available = !self::overlaps($stamp, $stamp + $duration + $buffer, $busy);
                if (!$available && !$includeBooked) {
                    continue;
                }
                $slots[$stamp] = ['start' => $start->format(\DATE_ATOM), 'end' => $end->format(\DATE_ATOM), 'label' => $start->format('H:i').'–'.$end->format('H:i')];
                if ($includeBooked) {
                    $slots[$stamp]['available'] = $available;
                    if (!$available) {
                        $slots[$stamp]['unavailableReason'] = isset($bookingTimes[$stamp][$end->getTimestamp()]) ? 'booked'
                            : (self::overlaps($stamp, $end->getTimestamp(), $bookingIntervals) ? 'overlap' : 'buffer');
                    }
                }
                if ($firstOnly) {
                    break;
                }
            }
        }
        ksort($slots);

        return array_values($firstOnly ? \array_slice($slots, 0, 1, true) : $slots);
    }

    /** Describe internal closures only, leaving the time before opening and after closing off the picker. */
    public static function openingGaps(array $settings, string $date): array
    {
        if (!self::dateIsAvailable($settings, $date) || self::configurationErrors($settings)) {
            return [];
        }
        $zone = new \DateTimeZone($settings['timezone']);
        [$periods] = self::dayRules($settings, $date, $zone);
        $gaps = [];
        $previousEnd = null;
        foreach (self::intervals($periods) as [$start, $end]) {
            if (null !== $previousEnd) {
                $gaps[] = [
                    'start' => (new \DateTimeImmutable('@'.$previousEnd))->setTimezone($zone),
                    'end' => (new \DateTimeImmutable('@'.$start))->setTimezone($zone),
                ];
            }
            $previousEnd = $end;
        }

        return $gaps;
    }

    /** Both availability date bounds are inclusive, in the booking calendar's timezone. */
    public static function dateIsAvailable(array $settings, string $date): bool
    {
        return ($settings['active'] ?? true) && self::validDate($date)
            && (null === ($settings['availableFrom'] ?? null) || '' === $settings['availableFrom'] || self::validDate($settings['availableFrom']) && $date >= $settings['availableFrom'])
            && (null === ($settings['availableUntil'] ?? null) || '' === $settings['availableUntil'] || self::validDate($settings['availableUntil']) && $date <= $settings['availableUntil']);
    }

    /** Date-level rules for booking pickers. Slot availability is checked separately. */
    public static function pickerRules(array $settings, bool $public = true, ?\DateTimeImmutable $now = null): array
    {
        $zone = new \DateTimeZone($settings['timezone']);
        $now = ($now ?? new \DateTimeImmutable())->setTimezone($zone);
        $earliest = $public ? $now->setTimestamp($now->getTimestamp() + (int) $settings['minimumNotice'] * 3600) : $now;
        $minDate = max($earliest->format('Y-m-d'), $settings['availableFrom'] ?? '');
        $maxDate = ($settings['availableUntil'] ?? '') ?: null;
        if ($public) {
            $advanceLimit = $now->modify('+'.(int) $settings['maximumAdvance'].' days')->format('Y-m-d');
            $maxDate = null === $maxDate ? $advanceLimit : min($maxDate, $advanceLimit);
        }

        $valid = !self::configurationErrors($settings);
        $exceptions = ['closed' => [], 'hours' => []];
        if ($valid) {
            foreach ($settings['exceptions'] as $row) {
                if (isset($exceptions[$row['type']])) {
                    $exceptions[$row['type']][] = [$row['dateFrom'], $row['dateTo']];
                }
            }
        }

        return [
            'active' => ($settings['active'] ?? true) && $valid,
            'minDate' => $minDate,
            'maxDate' => $maxDate,
            'openWeekdays' => array_values(array_unique(array_map('intval', array_column($settings['hours'], 'day')))),
            'closedDates' => $exceptions['closed'],
            'customHours' => $exceptions['hours'],
        ];
    }

    /** Measure the time covered by staff booking slots, counting overlapping starts only once. */
    public static function capacity(array $settings, array $busy, \DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        if ($settings['allowOverlap']) {
            $busy = [];
        }
        $zone = new \DateTimeZone($settings['timezone']);
        $day = $start->setTimezone($zone)->setTime(0, 0);
        $candidateSlots = [];
        $openSlots = [];
        for (; $day < $end; $day = $day->modify('+1 day')) {
            foreach (self::slots($settings, $day->format('Y-m-d'), $busy, public: false, notBefore: $start, includeBooked: true) as $slot) {
                $candidateSlots[] = $slot;
                if ($slot['available']) {
                    $openSlots[] = $slot;
                }
            }
        }

        $endStamp = $end->getTimestamp();
        $candidates = self::intervals($candidateSlots);
        $open = self::intervals($openSlots);
        $bookings = self::intervals(array_map(static fn (array $row) => ['buffer' => 0] + $row, $busy));
        $booked = 0;
        $bookingIndex = 0;
        foreach ($candidates as [$from, $through]) {
            $through = min($through, $endStamp);
            while (isset($bookings[$bookingIndex]) && $bookings[$bookingIndex][0] < $through) {
                [$bookingStart, $bookingEnd] = $bookings[$bookingIndex];
                $booked += max(0, min($through, $bookingEnd) - max($from, $bookingStart));
                if ($bookingEnd > $through) {
                    break;
                }
                ++$bookingIndex;
            }
        }

        $duration = static fn (array $intervals) => array_sum(array_map(
            static fn (array $interval) => max(0, min($endStamp, $interval[1]) - $interval[0]),
            $intervals,
        ));

        return ['total' => $duration($candidates), 'open' => $duration($open), 'booked' => $booked];
    }

    public static function validDate(mixed $date): bool
    {
        if (!\is_string($date)) {
            return false;
        }
        $value = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $value && $value->format('Y-m-d') === $date;
    }

    private static function dayRules(array $settings, string $date, \DateTimeZone $zone): array
    {
        $weekday = (int) (new \DateTimeImmutable($date, $zone))->format('N');
        $periods = array_filter($settings['hours'], static fn ($row) => (int) $row['day'] === $weekday);
        $overrides = [];
        $blocks = [];
        foreach ($settings['exceptions'] as $row) {
            if ($date < $row['dateFrom'] || $date > $row['dateTo']) {
                continue;
            }
            if ('closed' === $row['type']) {
                return [[], []];
            }
            if ('hours' === $row['type']) {
                $overrides[] = $row;
            } else {
                $blocks[] = ['start' => self::time($date, $row['start'], $zone), 'end' => self::time($date, $row['end'], $zone)];
            }
        }
        $openings = [];
        foreach ($overrides ?: $periods as $row) {
            $start = self::time($date, $row['start'], $zone);
            $end = self::time($date, $row['end'], $zone);
            if ($start && $end) {
                $openings[] = ['start' => $start, 'end' => $end];
            }
        }

        return [$openings, $blocks];
    }

    private static function validPeriod(array $row): bool
    {
        return \is_string($row['start'] ?? null) && \is_string($row['end'] ?? null)
            && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $row['start'])
            && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $row['end'])
            && $row['end'] > $row['start'];
    }

    private static function time(string $date, string $time, \DateTimeZone $zone): ?\DateTimeImmutable
    {
        $value = new \DateTimeImmutable($date.' '.$time, $zone);

        // PHP normalizes nonexistent local times during the spring DST transition.
        return $value->format('Y-m-d H:i') === $date.' '.$time ? $value : null;
    }

    /** Parse each busy row once and merge it into ordered, non-overlapping intervals. */
    private static function intervals(array $busy): array
    {
        $intervals = [];
        foreach ($busy as $row) {
            if (null === $row['start'] || null === $row['end']) {
                return [[\PHP_INT_MIN, \PHP_INT_MAX]];
            }
            $intervals[] = [self::timestamp($row['start']), self::timestamp($row['end']) + (int) ($row['buffer'] ?? 0) * 60];
        }

        return self::mergeIntervals($intervals);
    }

    private static function bookingTimes(array $busy): array
    {
        $times = [];
        $intervals = [];
        foreach ($busy as $row) {
            if (null === $row['start'] || null === $row['end']) {
                $intervals[] = [\PHP_INT_MIN, \PHP_INT_MAX];

                continue;
            }
            $start = self::timestamp($row['start']);
            $end = self::timestamp($row['end']);
            $times[$start][$end] = true;
            $intervals[] = [$start, $end];
        }

        return [$times, self::mergeIntervals($intervals)];
    }

    private static function timestamp(\DateTimeInterface|string $value): int
    {
        return ($value instanceof \DateTimeInterface ? $value : new \DateTimeImmutable($value, new \DateTimeZone('UTC')))->getTimestamp();
    }

    private static function mergeIntervals(array $intervals): array
    {
        usort($intervals, static fn ($a, $b) => $a[0] <=> $b[0]);
        $merged = [];
        foreach ($intervals as [$start, $end]) {
            $last = \count($merged) - 1;
            if ($last >= 0 && $start <= $merged[$last][1]) {
                $merged[$last][1] = max($merged[$last][1], $end);
            } else {
                $merged[] = [$start, $end];
            }
        }

        return $merged;
    }

    private static function overlaps(int $start, int $end, array $intervals): bool
    {
        // Find the first occupied interval ending after the requested start.
        $low = 0;
        $high = \count($intervals);
        while ($low < $high) {
            $middle = intdiv($low + $high, 2);
            if ($intervals[$middle][1] <= $start) {
                $low = $middle + 1;
            } else {
                $high = $middle;
            }
        }

        return isset($intervals[$low]) && $intervals[$low][0] < $end;
    }
}
