<?php

namespace Solspace\Tests\Calendar\Migrations;

use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\RRule\RRuleParser;
use Solspace\Calendar\migrations\m261201_010000_UpgradeV5Events;

/**
 * @coversNothing
 */
class UpgradeV5EventsTest extends TestCase
{
    public function testTimedSeriesKeepsItsFinalDateAndExceptions(): void
    {
        $schedule = $this->convert(
            ['freq' => 'DAILY', 'until' => '2026-12-04 00:00:00'],
            ['2026-12-10 00:00:00'],
            ['2026-12-02 00:00:00'],
        );

        self::assertSame(Event::REPEAT_DAILY, $schedule['repeatType']);
        self::assertSame(Event::REPEAT_END_ON_DATE, $schedule['repeatEndType']);
        self::assertSame([
            '2026-12-01 14:00:00',
            '2026-12-03 14:00:00',
            '2026-12-04 14:00:00',
        ], $this->dates($schedule['rrule']));
    }

    public function testAWeeklyRuleKeepsTheOriginalEventOutsideThePattern(): void
    {
        $schedule = $this->convert(['freq' => 'WEEKLY', 'byDay' => 'FR', 'count' => 2]);

        self::assertSame(Event::REPEAT_CUSTOM, $schedule['repeatType']);
        self::assertSame(Event::REPEAT_END_AFTER, $schedule['repeatEndType']);
        self::assertSame([
            '2026-12-01 14:00:00',
            '2026-12-04 14:00:00',
            '2026-12-11 14:00:00',
        ], $this->dates($schedule['rrule']));
    }

    public function testSelectDatesKeepTheirDatesAndIgnoreDuplicates(): void
    {
        $schedule = $this->convert(
            ['freq' => 'SELECT_DATES', 'allDay' => true, 'startDate' => '2026-12-01 00:00:00'],
            ['2026-12-01 00:00:00', '2026-12-09 00:00:00', '2026-12-09 00:00:00'],
        );

        self::assertSame(Event::REPEAT_NEVER, $schedule['repeatType']);
        self::assertSame([
            '2026-12-01 00:00:00',
            '2026-12-09 00:00:00',
        ], $this->dates($schedule['rrule']));
    }

    public function testMonthlyAndLeapDayRulesKeepTheirCalendarDates(): void
    {
        $monthly = $this->convert([
            'freq' => 'MONTHLY',
            'byDay' => '-1FR',
            'count' => 3,
            'startDate' => '2027-01-29 10:30:00',
        ]);
        $yearly = $this->convert([
            'freq' => 'YEARLY',
            'byMonth' => '2',
            'byMonthDay' => '29',
            'count' => 3,
            'startDate' => '2028-02-29 10:30:00',
        ]);

        self::assertSame([
            '2027-01-29 10:30:00',
            '2027-02-26 10:30:00',
            '2027-03-26 10:30:00',
        ], $this->dates($monthly['rrule']));
        self::assertSame([
            '2028-02-29 10:30:00',
            '2032-02-29 10:30:00',
            '2036-02-29 10:30:00',
        ], $this->dates($yearly['rrule']));
    }

    public function testTimedRecurrenceKeepsWallTimeAcrossASpringForwardTransition(): void
    {
        $timezone = date_default_timezone_get();
        date_default_timezone_set('America/Winnipeg');

        try {
            $schedule = $this->convert([
                'freq' => 'DAILY',
                'count' => 3,
                'startDate' => '2027-03-13 02:30:00',
            ]);

            self::assertSame([
                '2027-03-13 02:30:00',
                '2027-03-14 02:30:00',
                '2027-03-15 02:30:00',
            ], $this->dates($schedule['rrule']));
        } finally {
            date_default_timezone_set($timezone);
        }
    }

    public function testNonRepeatingEventsIgnoreStaleLegacyDates(): void
    {
        $schedule = $this->convert([], ['2026-12-09 00:00:00'], ['2026-12-01 00:00:00']);

        self::assertNull($schedule['rrule']);
        self::assertSame(Event::REPEAT_NEVER, $schedule['repeatType']);
    }

    private function convert(array $values, array $selectedDates = [], array $exceptions = []): array
    {
        $migration = (new \ReflectionClass(m261201_010000_UpgradeV5Events::class))->newInstanceWithoutConstructor();

        return (new \ReflectionMethod($migration, 'convertSchedule'))->invoke($migration, $values + [
            'freq' => null,
            'allDay' => false,
            'startDate' => '2026-12-01 14:00:00',
            'interval' => 1,
            'byDay' => null,
            'byMonthDay' => null,
            'byMonth' => null,
            'byYearDay' => null,
            'count' => null,
            'until' => null,
        ], $selectedDates, $exceptions);
    }

    private function dates(string $rule): array
    {
        return array_map(
            static fn (\DateTimeInterface $date): string => $date->format('Y-m-d H:i:s'),
            iterator_to_array(RRuleParser::parse($rule), false),
        );
    }
}
