<?php

namespace Solspace\Tests\Unit\Calendar\Library\Scheduling;

use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Library\Scheduling\Availability;
use Solspace\Calendar\Models\SchedulingSettings;

/** @coversNothing */
class AvailabilityTest extends TestCase
{
    public function testPickerRulesUseResourceDatesAndPreserveStaffAdvanceAccess(): void
    {
        $settings = (new SchedulingSettings([
            'timezone' => 'America/Los_Angeles',
            'availableFrom' => '2026-10-11',
            'availableUntil' => '2026-10-31',
            'maximumAdvance' => 7,
            'minimumNotice' => 24,
            'hours' => [['day' => 1, 'start' => '08:00', 'end' => '17:00']],
            'exceptions' => [
                ['dateFrom' => '2026-10-12', 'dateTo' => '2026-10-13', 'type' => 'closed', 'label' => 'Private reason'],
                ['dateFrom' => '2026-10-17', 'dateTo' => '2026-10-17', 'type' => 'hours', 'start' => '08:00', 'end' => '12:00'],
            ],
        ]))->toArray();
        $now = new \DateTimeImmutable('2026-10-12T02:00:00Z');

        self::assertSame([
            'active' => true,
            'minDate' => '2026-10-12',
            'maxDate' => '2026-10-18',
            'openWeekdays' => [1],
            'closedDates' => [['2026-10-12', '2026-10-13']],
            'customHours' => [['2026-10-17', '2026-10-17']],
        ], Availability::pickerRules($settings, now: $now));
        $staff = Availability::pickerRules($settings, public: false, now: $now);
        self::assertSame('2026-10-11', $staff['minDate']);
        self::assertSame('2026-10-31', $staff['maxDate']);
        self::assertFalse(Availability::pickerRules(array_replace($settings, ['active' => false]), now: $now)['active']);
    }

    public function testActiveStateAndInclusiveSeasonApplyToStaffAndPublicSlots(): void
    {
        $settings = (new SchedulingSettings(['timezone' => 'America/Winnipeg', 'availableFrom' => '2026-10-12', 'availableUntil' => '2026-10-13']))->toArray();
        $now = new \DateTimeImmutable('2026-10-11T10:00:00Z');
        foreach ([true, false] as $public) {
            self::assertNotEmpty(Availability::slots($settings, '2026-10-12', [], $now, $public));
            self::assertNotEmpty(Availability::slots($settings, '2026-10-13', [], $now, $public));
            self::assertSame([], Availability::slots($settings, '2026-10-11', [], $now, $public));
            self::assertSame([], Availability::slots($settings, '2026-10-14', [], $now, $public));
            self::assertSame([], Availability::slots(array_replace($settings, ['active' => false]), '2026-10-12', [], $now, $public));
        }
        self::assertTrue((new SchedulingSettings())->active);
        foreach ([['availableFrom' => '0'], ['availableFrom' => '2026-02-30'], ['availableUntil' => 'invalid'], ['availableFrom' => '2026-10-13', 'availableUntil' => '2026-10-12']] as $invalid) {
            $model = new SchedulingSettings($invalid);
            self::assertFalse($model->validate());
            self::assertSame([], Availability::slots($model->toArray(), '2026-10-12', [], $now, false));
        }
    }

    public function testSeparateDurationAndIncrements(): void
    {
        $slots = $this->slots(['hours' => [['day' => 1, 'start' => '08:00', 'end' => '09:00']]]);
        self::assertSame(['08:00–08:30', '08:15–08:45', '08:30–09:00'], array_column($slots, 'label'));
    }

    public function testMatchingBookingDurationSpacesStartTimesAtTheCurrentDuration(): void
    {
        $settings = ['increment' => 0, 'hours' => [['day' => 1, 'start' => '08:00', 'end' => '09:00']]];
        self::assertSame(['08:00–08:30', '08:30–09:00'], array_column($this->slots($settings), 'label'));
        $settings['duration'] = 20;
        self::assertSame(['08:00–08:20', '08:20–08:40', '08:40–09:00'], array_column($this->slots($settings), 'label'));
    }

    public function testStaffPickerCanIncludeOccupiedSlotsWithoutBypassingBuffersOrExceptions(): void
    {
        $settings = (new SchedulingSettings([
            'timezone' => 'UTC', 'duration' => 30, 'increment' => 15, 'buffer' => 15,
            'hours' => [['day' => 1, 'start' => '08:00', 'end' => '11:15']],
            'exceptions' => [['dateFrom' => '2026-10-12', 'dateTo' => '2026-10-12', 'type' => 'block', 'start' => '10:00', 'end' => '10:30']],
        ]))->toArray();
        $busy = [['start' => '2026-10-12T09:00:00Z', 'end' => '2026-10-12T09:30:00Z', 'buffer' => 15]];
        $now = new \DateTimeImmutable('2026-10-01T00:00:00Z');
        $slots = Availability::slots($settings, '2026-10-12', $busy, $now, false, includeBooked: true);
        self::assertSame(['08:00–08:30', '08:15–08:45', '08:30–09:00', '08:45–09:15', '09:00–09:30', '09:15–09:45', '10:30–11:00'], array_column($slots, 'label'));
        self::assertSame([true, true, false, false, false, false, true], array_column($slots, 'available'));
        self::assertSame(['buffer', 'overlap', 'booked', 'overlap'], array_column($slots, 'unavailableReason'));
        $available = Availability::slots($settings, '2026-10-12', $busy, $now, false);
        self::assertSame(array_column(array_filter($slots, static fn ($slot) => $slot['available']), 'start'), array_column($available, 'start'));
        self::assertArrayNotHasKey('available', $available[0]);
        self::assertSame([], Availability::slots(array_replace($settings, ['active' => false]), '2026-10-12', $busy, $now, false, includeBooked: true));
        self::assertSame([], Availability::slots(array_replace($settings, ['availableUntil' => '2026-10-11']), '2026-10-12', $busy, $now, false, includeBooked: true));
    }

    public function testIncludingBookedSlotsNeverExposesThemPubliclyAndRespectsOverlapSettings(): void
    {
        $settings = (new SchedulingSettings(['timezone' => 'UTC', 'duration' => 30, 'increment' => 30, 'minimumNotice' => 0, 'hours' => [['day' => 1, 'start' => '08:00', 'end' => '09:00']]]))->toArray();
        $busy = [['start' => '2026-10-12T08:00:00Z', 'end' => '2026-10-12T09:00:00Z', 'buffer' => 0]];
        $now = new \DateTimeImmutable('2026-10-11T00:00:00Z');
        self::assertSame([], Availability::slots($settings, '2026-10-12', $busy, $now, true, includeBooked: true));
        self::assertSame([false, false], array_column(Availability::slots($settings, '2026-10-12', $busy, $now, false, includeBooked: true), 'available'));
        self::assertSame([true, true], array_column(Availability::slots(array_replace($settings, ['allowOverlap' => true]), '2026-10-12', $busy, $now, false, includeBooked: true), 'available'));
    }

    public function testBookingReasonsDistinguishTouchingBuffersFromOverlaps(): void
    {
        $settings = (new SchedulingSettings([
            'timezone' => 'UTC', 'duration' => 60, 'increment' => 30, 'buffer' => 15,
            'hours' => [['day' => 5, 'start' => '08:00', 'end' => '12:00'], ['day' => 5, 'start' => '14:00', 'end' => '18:00']],
        ]))->toArray();
        $busy = [
            ['start' => '2026-12-04 10:00:00', 'end' => '2026-12-04 11:00:00', 'buffer' => 15],
            ['start' => '2026-12-04 15:00:00', 'end' => '2026-12-04 16:00:00', 'buffer' => 15],
        ];
        $slots = Availability::slots($settings, '2026-12-04', $busy, public: false, includeBooked: true);
        $reasons = array_filter(array_column($slots, 'unavailableReason', 'label'));
        self::assertSame([
            '09:00–10:00' => 'buffer', '09:30–10:30' => 'overlap', '10:00–11:00' => 'booked', '10:30–11:30' => 'overlap',
            '14:00–15:00' => 'buffer', '14:30–15:30' => 'overlap', '15:00–16:00' => 'booked', '15:30–16:30' => 'overlap', '16:00–17:00' => 'buffer',
        ], $reasons);
    }

    public function testOpeningGapsUseOverriddenHoursAndMergeOverlappingPeriods(): void
    {
        $settings = (new SchedulingSettings([
            'timezone' => 'UTC',
            'hours' => [['day' => 5, 'start' => '08:00', 'end' => '18:00']],
            'exceptions' => [
                ['dateFrom' => '2026-12-04', 'dateTo' => '2026-12-04', 'type' => 'hours', 'start' => '14:00', 'end' => '18:00'],
                ['dateFrom' => '2026-12-04', 'dateTo' => '2026-12-04', 'type' => 'hours', 'start' => '08:00', 'end' => '11:00'],
                ['dateFrom' => '2026-12-04', 'dateTo' => '2026-12-04', 'type' => 'hours', 'start' => '10:00', 'end' => '12:00'],
            ],
        ]))->toArray();
        $gaps = Availability::openingGaps($settings, '2026-12-04');
        self::assertCount(1, $gaps);
        self::assertSame('2026-12-04T12:00:00+00:00', $gaps[0]['start']->format(\DATE_ATOM));
        self::assertSame('2026-12-04T14:00:00+00:00', $gaps[0]['end']->format(\DATE_ATOM));
        self::assertSame([], Availability::openingGaps($settings, '2026-12-11'));
    }

    public function testSplitHoursAndClosedWeekday(): void
    {
        $settings = ['hours' => [['day' => 1, 'start' => '08:00', 'end' => '09:00'], ['day' => 1, 'start' => '10:00', 'end' => '11:00']]];
        self::assertCount(6, $this->slots($settings));
        self::assertSame([], $this->slots($settings, [], '2026-10-13'));
        self::assertSame([], $this->slots(['hours' => []]));
    }

    public function testHolidayRangeOverridesCustomHoursAndWeeklyHours(): void
    {
        $exceptions = [
            ['dateFrom' => '2026-10-12', 'dateTo' => '2026-10-12', 'type' => 'hours', 'start' => '10:00', 'end' => '11:00'],
            ['dateFrom' => '2026-10-11', 'dateTo' => '2026-10-13', 'type' => 'closed'],
        ];
        self::assertSame([], $this->slots(['exceptions' => $exceptions]));
        array_pop($exceptions);
        self::assertSame(['10:00–10:30', '10:15–10:45', '10:30–11:00'], array_column($this->slots(['exceptions' => $exceptions]), 'label'));
    }

    public function testPartialDayExceptionAndBoundaryTouching(): void
    {
        $slots = $this->slots([
            'hours' => [['day' => 1, 'start' => '08:00', 'end' => '10:00']],
            'exceptions' => [['dateFrom' => '2026-10-12', 'dateTo' => '2026-10-12', 'type' => 'block', 'start' => '08:30', 'end' => '09:00']],
        ]);
        self::assertSame(['08:00–08:30', '09:00–09:30', '09:15–09:45', '09:30–10:00'], array_column($slots, 'label'));
    }

    public function testBuffersOnBothSidesOfBusyBooking(): void
    {
        $busy = [['start' => '2026-10-12T14:00:00Z', 'end' => '2026-10-12T14:30:00Z', 'buffer' => 15]];
        $slots = $this->slots(['buffer' => 15, 'hours' => [['day' => 1, 'start' => '08:00', 'end' => '10:30']]], $busy);
        self::assertSame(['08:00–08:30', '08:15–08:45', '09:45–10:15'], array_column($slots, 'label'));
    }

    public function testOverlapSuspendsTheGapAtOpeningAndExceptionBoundaries(): void
    {
        $settings = [
            'buffer' => 15,
            'hours' => [['day' => 1, 'start' => '08:00', 'end' => '10:00']],
            'exceptions' => [['dateFrom' => '2026-10-12', 'dateTo' => '2026-10-12', 'type' => 'block', 'start' => '08:30', 'end' => '09:00']],
        ];

        self::assertSame(['09:00–09:30', '09:15–09:45'], array_column($this->slots($settings), 'label'));
        self::assertSame(
            ['08:00–08:30', '09:00–09:30', '09:15–09:45', '09:30–10:00'],
            array_column($this->slots($settings + ['allowOverlap' => true]), 'label'),
        );
    }

    public function testOverlapOptionDoesNotIgnoreClosures(): void
    {
        $busy = [['start' => '2026-10-12T13:00:00Z', 'end' => '2026-10-12T14:00:00Z', 'buffer' => 0]];
        self::assertCount(3, $this->slots(['allowOverlap' => true, 'hours' => [['day' => 1, 'start' => '08:00', 'end' => '09:00']]], $busy));
        self::assertSame([], $this->slots(['allowOverlap' => true, 'exceptions' => [['dateFrom' => '2026-10-12', 'dateTo' => '2026-10-12', 'type' => 'closed']]], $busy));
    }

    public function testMinimumNoticeAndBookingWindow(): void
    {
        $settings = (new SchedulingSettings(['timezone' => 'America/Winnipeg', 'minimumNotice' => 2, 'maximumAdvance' => 1]))->toArray();
        $now = new \DateTimeImmutable('2026-10-12T08:00:00-05:00');
        $slots = Availability::slots($settings, '2026-10-12', [], $now);
        self::assertSame('10:00–10:30', $slots[0]['label']);
        self::assertSame([], Availability::slots($settings, '2026-10-14', [], $now));
        self::assertSame([], Availability::slots($settings, '2026-10-11', [], $now));
    }

    public function testSpringDaylightSavingSkipsNonexistentLocalTimes(): void
    {
        // Use a historical transition: Winnipeg stopped changing clocks in late 2026.
        $slots = $this->slots(['hours' => [['day' => 7, 'start' => '01:00', 'end' => '04:00']], 'duration' => 30, 'increment' => 30], [], '2025-03-09');
        self::assertSame(['01:00–01:30', '01:30–03:00', '03:00–03:30', '03:30–04:00'], array_column($slots, 'label'));
        self::assertSame([], $this->slots(['hours' => [['day' => 7, 'start' => '02:00', 'end' => '04:00']]], [], '2025-03-09'));
    }

    public function testFallDaylightSavingSlotsCarryDistinctOffsets(): void
    {
        $slots = $this->slots(['hours' => [['day' => 7, 'start' => '00:30', 'end' => '03:00']], 'duration' => 30, 'increment' => 30], [], '2025-11-02');
        $timestamps = array_map(static fn ($slot) => (new \DateTimeImmutable($slot['start']))->getTimestamp(), $slots);
        self::assertCount(\count($slots), array_unique($timestamps));
        self::assertContains('2025-11-02T01:00:00-05:00', array_column($slots, 'start'));
        self::assertContains('2025-11-02T01:00:00-06:00', array_column($slots, 'start'));
    }

    public function testOverlappingOpeningPeriodsDoNotDuplicateSlots(): void
    {
        $slots = $this->slots(['hours' => [['day' => 1, 'start' => '08:00', 'end' => '09:00'], ['day' => 1, 'start' => '08:15', 'end' => '09:00']]]);
        self::assertCount(3, $slots);
    }

    public function testCapacityCountsUniqueTimeAndSeparatesReservationsFromBuffers(): void
    {
        $settings = (new SchedulingSettings([
            'timezone' => 'UTC',
            'hours' => [['day' => 1, 'start' => '08:00', 'end' => '12:00']],
            'duration' => 60,
            'increment' => 15,
            'buffer' => 15,
        ]))->toArray();
        $busy = [['start' => '2026-10-12 09:00:00', 'end' => '2026-10-12 10:00:00', 'buffer' => 15]];
        $from = new \DateTimeImmutable('2026-10-12T08:00:00Z');
        $through = new \DateTimeImmutable('2026-10-12T11:30:00Z');

        self::assertSame(
            ['total' => 210 * 60, 'open' => 75 * 60, 'booked' => 60 * 60],
            Availability::capacity($settings, $busy, $from, $through),
        );
        $settings['allowOverlap'] = true;
        self::assertSame(
            ['total' => 210 * 60, 'open' => 210 * 60, 'booked' => 0],
            Availability::capacity($settings, $busy, $from, $through),
        );
    }

    public function testCapacityUsesElapsedTimeInTheResourceZoneAndSkipsClosures(): void
    {
        $settings = (new SchedulingSettings([
            'timezone' => 'America/Winnipeg',
            'hours' => [['day' => 7, 'start' => '00:00', 'end' => '03:00']],
            'duration' => 60,
            'increment' => 15,
        ]))->toArray();
        $from = new \DateTimeImmutable('2025-11-02T05:00:00Z');
        $through = new \DateTimeImmutable('2025-11-03T06:00:00Z');

        self::assertSame(['total' => 4 * 3600, 'open' => 4 * 3600, 'booked' => 0], Availability::capacity($settings, [], $from, $through));
        $settings['exceptions'] = [['type' => 'closed', 'dateFrom' => '2025-11-02', 'dateTo' => '2025-11-02']];
        self::assertSame(['total' => 0, 'open' => 0, 'booked' => 0], Availability::capacity($settings, [], $from, $through));
    }

    public function testRejectsMalformedDatesAndConfiguration(): void
    {
        self::assertSame([], $this->slots([], [], '2026-02-30'));
        self::assertNotEmpty(Availability::configurationErrors(['hours' => [['day' => 8, 'start' => '08:00', 'end' => '09:00']]]));
        self::assertNotEmpty(Availability::configurationErrors(['hours' => [['day' => 1, 'start' => '09:00', 'end' => '08:00']]]));
        self::assertNotEmpty(Availability::configurationErrors(['exceptions' => [['type' => 'hours', 'dateFrom' => 'bad', 'dateTo' => 'bad']]]));
    }

    public function testStoredUtcBookingsRespectLocalTimezone(): void
    {
        $busy = [['start' => '2026-10-12 13:00:00', 'end' => '2026-10-12 13:30:00', 'buffer' => 0]];
        $slots = $this->slots(['hours' => [['day' => 1, 'start' => '08:00', 'end' => '09:00']]], $busy);
        self::assertSame(['08:30–09:00'], array_column($slots, 'label'));
    }

    public function testMergedIntervalsMatchIndependentOverlapChecksAndFirstSlotSearch(): void
    {
        $settings = (new SchedulingSettings(['timezone' => 'UTC', 'duration' => 17, 'increment' => 7, 'buffer' => 3]))->toArray();
        $day = new \DateTimeImmutable('2026-10-12T00:00:00Z');
        for ($variation = 0; $variation < 20; ++$variation) {
            $busy = [];
            for ($i = 0; $i < 6; ++$i) {
                $start = 480 + ($i * 113 + $variation * 29) % 700;
                $busy[] = ['start' => $day->modify('+'.$start.' minutes'), 'end' => $day->modify('+'.($start + 20 + $i * 3).' minutes'), 'buffer' => $i];
            }
            $expected = [];
            for ($minute = 480; $minute + 20 <= 1260; $minute += 7) {
                $start = $day->getTimestamp() + $minute * 60;
                $end = $start + 20 * 60;
                $overlaps = false;
                foreach ($busy as $row) {
                    $overlaps = $overlaps || ($start < $row['end']->getTimestamp() + $row['buffer'] * 60 && $end > $row['start']->getTimestamp());
                }
                if (!$overlaps) {
                    $expected[] = $start;
                }
            }
            $slots = Availability::slots($settings, '2026-10-12', array_reverse($busy), $day, false);
            self::assertSame($expected, array_map(static fn ($slot) => (new \DateTimeImmutable($slot['start']))->getTimestamp(), $slots));
            self::assertSame(\array_slice($slots, 0, 1), Availability::slots($settings, '2026-10-12', $busy, $day, false, true));
        }
        self::assertSame([], Availability::slots($settings, '2026-10-12', [['start' => null, 'end' => null]], $day, false));
    }

    private function slots(array $overrides = [], array $busy = [], string $date = '2026-10-12'): array
    {
        $settings = (new SchedulingSettings(array_merge(['timezone' => 'America/Winnipeg'], $overrides)))->toArray();

        return Availability::slots($settings, $date, $busy, new \DateTimeImmutable('2026-10-01T00:00:00Z'), false);
    }
}
