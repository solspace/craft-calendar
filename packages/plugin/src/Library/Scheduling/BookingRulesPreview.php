<?php

namespace Solspace\Calendar\Library\Scheduling;

use Solspace\Calendar\Models\SchedulingSettings;

class BookingRulesPreview
{
    private const OPEN = '09:00';
    private const CLOSE = '17:00';
    private const BOOKING_LIMIT = 4;
    private const OVERLAPPING_BOOKING_LIMIT = 8;
    private const OVERLAP_LANE_LIMIT = 3;
    private const OVERLAP_DELAYS = [0, 15, 0, 35, 0, 25, 45];

    public static function build(SchedulingSettings $rules, \DateTimeImmutable $now): array
    {
        $zone = new \DateTimeZone($rules->timezone);
        $localNow = $now->setTimezone($zone);
        $earliest = $localNow->setTimestamp($now->getTimestamp() + $rules->minimumNotice * 3600);
        $lastDay = $localNow->setTime(0, 0)->modify('+'.$rules->maximumAdvance.' days');
        $day = $earliest->setTime(0, 0);
        $nextDay = $day->modify('+1 day');
        if ($earliest > $day->modify(self::OPEN) && $nextDay <= $lastDay) {
            $day = $nextDay;
        }
        $settings = $rules->toArray();
        $settings['buffer'] = Availability::effectiveBuffer($settings);

        // The same example hours repeat daily. Try the following day if notice leaves no room today.
        $slots = [];
        for ($attempt = 0; $attempt < 2 && $day <= $lastDay; ++$attempt, $day = $day->modify('+1 day')) {
            $settings['hours'] = [['day' => (int) $day->format('N'), 'start' => self::OPEN, 'end' => self::CLOSE]];
            $slots = Availability::slots($settings, $day->format('Y-m-d'), now: $now, firstOnly: true);
            if ($slots) {
                break;
            }
        }

        $example = null;
        if ($slots) {
            $limit = $rules->allowOverlap ? self::OVERLAPPING_BOOKING_LIMIT : self::BOOKING_LIMIT;
            $bookings = self::sampleBookings($settings, $day, $slots[0], $now, $limit);
            $sampleCount = \count($bookings);
            if ($sampleCount >= 3) {
                // Keep the open stretch before the midpoint so the two groups have different sizes.
                $leaveOpenAfter = intdiv($sampleCount - 1, 2);
                $patterns = $rules->allowOverlap
                    ? [[$leaveOpenAfter, self::OVERLAP_DELAYS], [0, self::OVERLAP_DELAYS], [$leaveOpenAfter, []]]
                    : [[$leaveOpenAfter, []]];
                foreach ($patterns as [$openAfter, $delays]) {
                    $spread = self::sampleBookings($settings, $day, $slots[0], $now, $sampleCount, $openAfter, $delays);
                    if (\count($spread) === $sampleCount) {
                        $bookings = $spread;

                        break;
                    }
                }
            }

            if ($rules->allowOverlap) {
                $bookings = self::includeOverlap($bookings);
            }

            $example = [
                'opens' => $day->modify(self::OPEN)->format(\DATE_ATOM),
                'closes' => $day->modify(self::CLOSE)->format(\DATE_ATOM),
                'bookings' => $bookings,
                'suggestedSpacing' => self::suggestedSpacing($rules->getEffectiveIncrement(), $rules->duration + $settings['buffer']),
            ];
        }

        return [
            'earliest' => $earliest->format(\DATE_ATOM),
            'earliestDay' => match ($earliest->format('Y-m-d')) {
                $localNow->format('Y-m-d') => 'today',
                $localNow->modify('+1 day')->format('Y-m-d') => 'tomorrow',
                default => null,
            },
            'lastDay' => $lastDay->format(\DATE_ATOM),
            'example' => $example,
            'overlaps' => $rules->allowOverlap,
        ];
    }

    private static function includeOverlap(array $bookings): array
    {
        foreach (\array_slice($bookings, 1) as $index => $booking) {
            if (new \DateTimeImmutable($booking['start']) < new \DateTimeImmutable($bookings[$index]['end'])) {
                return $bookings;
            }
        }

        // Two guests can book the same offered slot, even if adjacent slots don't overlap.
        return [$bookings[0], ...\array_slice($bookings, 0, self::OVERLAPPING_BOOKING_LIMIT - 1)];
    }

    private static function sampleBookings(array $settings, \DateTimeImmutable $day, array $slot, \DateTimeImmutable $now, int $limit, int $leaveOpenAfter = 0, array $delays = []): array
    {
        $date = $day->format('Y-m-d');
        $buffer = (int) $settings['buffer'];
        $busy = [];
        $bookings = [];
        $occupiedEnds = [];
        $firstOfferedStart = null;
        for ($index = 1; $index <= $limit; ++$index) {
            $busy[] = $slot + ['buffer' => $buffer];
            $end = (new \DateTimeImmutable($slot['end']))->setTimezone($day->getTimezone());
            $occupiedUntil = $end->setTimestamp($end->getTimestamp() + $buffer * 60);
            $occupiedEnds[] = $occupiedUntil;
            $bookings[] = [
                'start' => $slot['start'],
                'end' => $slot['end'],
                'gapEnd' => $buffer ? $occupiedUntil->format(\DATE_ATOM) : null,
                'firstOfferedStart' => $firstOfferedStart,
            ];

            if ($index === $limit) {
                break;
            }

            $firstOfferedStart = null;
            $notBefore = (new \DateTimeImmutable($slot['start']))->modify('+1 second');
            if ($settings['allowOverlap'] && $index >= self::OVERLAP_LANE_LIMIT) {
                // Equal lengths and gaps keep the occupied ends in start order.
                $notBefore = max($notBefore, $occupiedEnds[$index - self::OVERLAP_LANE_LIMIT]);
            }
            $next = Availability::slots($settings, $date, $busy, $now, firstOnly: true, notBefore: $notBefore);
            if (!$next) {
                break;
            }

            if ($index === $leaveOpenAfter) {
                // Leave a full valid slot open, including room for its configured gap.
                $firstOfferedStart = $next[0]['start'];
                $open = Availability::slots($settings, $date, $busy, $now, firstOnly: true, notBefore: $occupiedUntil);
                if (!$open) {
                    break;
                }
                $openEnd = new \DateTimeImmutable($open[0]['end']);
                $resume = $openEnd->setTimestamp($openEnd->getTimestamp() + $buffer * 60);
                $next = Availability::slots($settings, $date, $busy, $now, firstOnly: true, notBefore: $resume);
                if (!$next) {
                    break;
                }
            } elseif ($delay = $delays[$index - 1] ?? 0) {
                // Skip some valid starts to vary the density without changing the scheduling grid.
                $earlierStart = new \DateTimeImmutable($next[0]['start']);
                $resume = $earlierStart->modify('+'.$delay.' minutes');
                $next = Availability::slots($settings, $date, $busy, $now, firstOnly: true, notBefore: $resume);
                if (!$next) {
                    break;
                }

                if (new \DateTimeImmutable($next[0]['start']) > $occupiedUntil) {
                    $firstOfferedStart = $earlierStart->format(\DATE_ATOM);
                }
            }

            $slot = $next[0];
        }

        return $bookings;
    }

    private static function suggestedSpacing(int $spacing, int $occupiedMinutes): ?int
    {
        $remainder = $occupiedMinutes % $spacing;
        if (0 === $remainder) {
            return null;
        }

        // Use the largest interval that divides both the current spacing and the occupied time.
        while (0 !== $remainder) {
            [$spacing, $remainder] = [$remainder, $spacing % $remainder];
        }

        return $spacing;
    }
}
