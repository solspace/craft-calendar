<?php

namespace Solspace\Calendar\migrations;

use Carbon\Carbon;
use craft\db\Migration;
use craft\db\Query;
use craft\db\Table;
use Solspace\Calendar\Bundles\Occurrences\OccurrenceMaterializer;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Library\RRule\RRuleParser;
use yii\db\Expression;

class m261201_010000_UpgradeV5Events extends Migration
{
    private const BATCH_SIZE = 100;
    private const RULE_PARTS = [
        'byDay' => 'BYDAY',
        'byMonthDay' => 'BYMONTHDAY',
        'byMonth' => 'BYMONTH',
        'byYearDay' => 'BYYEARDAY',
    ];

    public function safeUp(): bool
    {
        $timezone = \Craft::$app->getTimeZone();
        $materializer = new OccurrenceMaterializer();
        $lastId = 0;

        while ($events = $this->getEventsAfter($lastId)) {
            $ids = array_column($events, 'id');
            $selectedDates = $this->getDates('{{%calendar_select_dates}}', $ids);
            $exceptions = $this->getDates('{{%calendar_exceptions}}', $ids);

            foreach ($events as $event) {
                $lastId = (int) $event['id'];

                try {
                    $schedule = $this->convertSchedule($event, $selectedDates[$lastId] ?? [], $exceptions[$lastId] ?? []);
                } catch (\InvalidArgumentException $exception) {
                    throw new \RuntimeException("Could not migrate the recurrence for Calendar event {$lastId}: ".$exception->getMessage(), 0, $exception);
                }

                $this->db->createCommand()->update(Event::TABLE, $schedule + ['timezone' => $timezone], ['id' => $lastId])->execute();

                // Drafts, revisions, and trashed events need their schedule when applied or restored.
                // Only active canonical events have rows in the occurrence index.
                if ($event['materialize'] && null !== $event['calendarId']) {
                    $materializer->regenerate(new Event($schedule + [
                        'id' => $lastId,
                        'calendarId' => (int) $event['calendarId'],
                        'startDate' => $event['startDate'],
                        'endDate' => $event['endDate'],
                        'allDay' => (bool) $event['allDay'],
                        'timezone' => $timezone,
                    ]));
                }
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        return false;
    }

    private function getEventsAfter(int $id): array
    {
        return (new Query())
            ->select([
                'event.id', 'event.calendarId', 'event.startDate', 'event.endDate', 'event.allDay',
                'event.freq', 'event.interval', 'event.count', 'event.until',
                'event.byDay', 'event.byMonthDay', 'event.byMonth', 'event.byYearDay',
                'materialize' => new Expression(
                    'CASE WHEN [[element.dateDeleted]] IS NULL'
                    .' AND [[element.draftId]] IS NULL AND [[element.revisionId]] IS NULL'
                    .' AND ([[element.canonicalId]] IS NULL OR [[element.canonicalId]] = [[element.id]])'
                    .' THEN 1 ELSE 0 END',
                ),
            ])
            ->from(['event' => Event::TABLE])
            ->innerJoin(['element' => Table::ELEMENTS], '[[element.id]] = [[event.id]]')
            ->where(['>', 'event.id', $id])
            ->orderBy(['event.id' => \SORT_ASC])
            ->limit(self::BATCH_SIZE)
            ->all($this->db)
        ;
    }

    private function getDates(string $table, array $eventIds): array
    {
        $dates = [];
        $rows = (new Query())
            ->select(['eventId', 'date'])
            ->from($table)
            ->where(['eventId' => $eventIds])
            ->orderBy(['date' => \SORT_ASC])
            ->all($this->db)
        ;
        foreach ($rows as $row) {
            $dates[$row['eventId']][] = $row['date'];
        }

        return $dates;
    }

    private function convertSchedule(array $event, array $selectedDates, array $exceptions): array
    {
        $schedule = ['rrule' => null, 'repeatType' => Event::REPEAT_NEVER, 'repeatEndType' => Event::REPEAT_END_NEVER];
        // These columns drove Calendar 5's calendar views. Its exported RRULE could be stale.
        $frequency = $event['freq'];
        $allDay = (bool) $event['allDay'];
        $start = DateHelper::parseFloatingCarbon($event['startDate']);
        $format = $allDay ? 'Ymd' : 'Ymd\THis';
        $startValue = $start->format($format);
        $lines = ['DTSTART:'.$startValue];
        $dateType = $allDay ? ';VALUE=DATE:' : ':';

        // Calendar 5 only consulted selected dates in SELECT_DATES mode. Rows could remain
        // in the legacy table after the editor changed the event to a different repeat mode.
        if ('SELECT_DATES' === $frequency) {
            $dates = array_unique([$startValue, ...$this->formatDates($selectedDates, $start, $format)]);
            if (\count($dates) > 1) {
                $lines[] = 'RDATE'.$dateType.implode(',', $dates);
                $schedule['rrule'] = implode("\n", $lines);
            }

            return $schedule;
        }

        if (!\in_array($frequency, [Event::REPEAT_DAILY, Event::REPEAT_WEEKLY, Event::REPEAT_MONTHLY, Event::REPEAT_YEARLY], true)) {
            return $schedule;
        }

        $interval = max(1, (int) $event['interval']);
        $parts = ['FREQ='.$frequency, 'INTERVAL='.$interval];
        $schedule['repeatType'] = $frequency;
        foreach (self::RULE_PARTS as $column => $part) {
            if (null !== $event[$column] && '' !== trim($event[$column])) {
                $parts[] = $part.'='.strtoupper(trim($event[$column]));
                $schedule['repeatType'] = Event::REPEAT_CUSTOM;
            }
        }

        if ((int) $event['count'] > 0) {
            $parts[] = 'COUNT='.(int) $event['count'];
            $schedule['repeatEndType'] = Event::REPEAT_END_AFTER;
        } elseif ($event['until']) {
            // v5 matched recurring calendar dates at midnight before attaching the event's time.
            $until = DateHelper::parseFloatingCarbon($event['until'])->endOfDay();
            $parts[] = 'UNTIL='.$until->format($format);
            $schedule['repeatEndType'] = Event::REPEAT_END_ON_DATE;
        }

        $lines[] = 'RRULE:'.implode(';', $parts);
        if (!RRuleParser::parse(implode("\n", $lines))->occursAt($allDay ? $start->copy()->startOfDay() : $start)) {
            // In v5 the original event also appeared when its start fell outside the repeat pattern.
            $lines[] = 'RDATE'.$dateType.$startValue;
        }
        if ($exceptions) {
            $lines[] = 'EXDATE'.$dateType.implode(',', $this->formatDates($exceptions, $start, $format));
        }
        $schedule['rrule'] = implode("\n", $lines);

        return $schedule;
    }

    private function formatDates(array $dates, Carbon $start, string $format): array
    {
        return array_unique(array_map(
            static fn (string $date): string => DateHelper::parseFloatingCarbon($date)
                ->setTime($start->hour, $start->minute, $start->second)
                ->format($format),
            $dates,
        ));
    }
}
