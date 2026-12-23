<?php

namespace Solspace\Calendar\Bundles\GraphQL\Interfaces;

use craft\gql\types\DateTime;
use GraphQL\Type\Definition\Type;
use Solspace\Calendar\Bundles\GraphQL\Resolvers\CalendarResolver;
use Solspace\Calendar\Bundles\GraphQL\Types\EventType;
use Solspace\Calendar\Bundles\GraphQL\Types\Generators\EventGenerator;
use Solspace\Calendar\Calendar;

class EventInterface extends AbstractInterface
{
    public const RRULE_DESCRIPTION = "The event's RFC 5545 recurrence rule. Include a DTSTART line and one or more recurrence lines. Example: `DTSTART:20260714T090000Z\nRRULE:FREQ=WEEKLY;INTERVAL=1;COUNT=6`. All-day example: `DTSTART;VALUE=DATE:20260714\nRRULE:FREQ=DAILY;COUNT=3`. You can also include `RDATE` and `EXDATE` lines.";

    public static function getName(): string
    {
        return 'CalendarEventInterface';
    }

    public static function getTypeClass(): string
    {
        return EventType::class;
    }

    public static function getGeneratorClass(): string
    {
        return EventGenerator::class;
    }

    public static function getDescription(): string
    {
        return 'Calendar Event GraphQL Interface';
    }

    public static function getFieldDefinitions(): array
    {
        return \Craft::$app->getGql()->prepareFieldDefinitions(
            array_merge(
                parent::getFieldDefinitions(),
                self::getConditionalFields(),
                [
                    'id' => [
                        'name' => 'id',
                        'type' => Type::int(),
                        'description' => "The event's ID",
                    ],
                    'uid' => [
                        'name' => 'uid',
                        'type' => Type::string(),
                        'description' => "The event's UUID",
                    ],
                    'draftId' => [
                        'name' => 'draftId',
                        'type' => Type::int(),
                        'description' => 'The draft ID from the drafts table.',
                    ],
                    'typeHandle' => [
                        'name' => 'typeHandle',
                        'type' => Type::string(),
                        'description' => 'The handle of the entry type that contains the event.',
                    ],
                    'postDate' => [
                        'name' => 'postDate',
                        'type' => Type::string(),
                        'description' => "The event's Post Date",
                    ],
                    'expiryDate' => [
                        'name' => 'expiryDate',
                        'type' => DateTime::getType(),
                        'description' => 'When the event expires. Null if it does not expire.',
                    ],
                    'siteId' => [
                        'name' => 'siteId',
                        'type' => Type::int(),
                        'description' => "The event's Calendar Site ID",
                    ],
                    'calendarId' => [
                        'name' => 'calendarId',
                        'type' => Type::int(),
                        'description' => "The event's Calendar ID",
                        'resolve' => static fn ($event) => CalendarResolver::resolveParent($event)?->id,
                    ],
                    'calendar' => [
                        'name' => 'calendar',
                        'type' => CalendarInterface::getType(),
                        'description' => "The event's Calendar",
                        'resolve' => CalendarResolver::resolveParent(...),
                    ],
                    'seriesId' => [
                        'name' => 'seriesId',
                        'type' => Type::int(),
                        'description' => 'Shared by the events that changing an event from one occurrence onward split it into. Null for an event that was never split.',
                    ],
                    'eventSeries' => [
                        'name' => 'eventSeries',
                        'type' => Type::listOf(self::getType()),
                        'description' => "Every event in the event's series, in order of their start. An event that was never split is a series of one.",
                    ],
                    'title' => [
                        'name' => 'title',
                        'type' => Type::string(),
                        'description' => "The event's title",
                    ],
                    'authorId' => [
                        'name' => 'authorId',
                        'type' => Type::int(),
                        'description' => "The event's author ID",
                    ],
                    'startDate' => [
                        'name' => 'startDate',
                        'type' => DateTime::getType(),
                        'description' => "The event's start date",
                    ],
                    'startDateLocalized' => [
                        'name' => 'startDateLocalized',
                        'type' => DateTime::getType(),
                        'description' => "The event's start date localized",
                    ],
                    'initialStartDate' => [
                        'name' => 'initialStartDate',
                        'type' => DateTime::getType(),
                        'description' => "The event's initial start date",
                    ],
                    'endDate' => [
                        'name' => 'endDate',
                        'type' => DateTime::getType(),
                        'description' => "The event's start date",
                    ],
                    'endDateLocalized' => [
                        'name' => 'endDateLocalized',
                        'type' => DateTime::getType(),
                        'description' => "The event's end date localized",
                    ],
                    'initialEndDate' => [
                        'name' => 'initialEndDate',
                        'type' => DateTime::getType(),
                        'description' => "The event's initial end date",
                    ],
                    'slug' => [
                        'name' => 'slug',
                        'type' => Type::string(),
                        'description' => 'The slug of the event',
                    ],
                    'duration' => [
                        'name' => 'duration',
                        'type' => DurationInterface::getType(),
                        'description' => 'The duration of the event',
                    ],
                    'url' => [
                        'name' => 'url',
                        'type' => Type::string(),
                        'description' => 'The url of the event',
                    ],
                    'uri' => [
                        'name' => 'uri',
                        'type' => Type::string(),
                        'description' => 'The uri of the event',
                    ],
                    'allDay' => [
                        'name' => 'allDay',
                        'type' => Type::boolean(),
                        'description' => 'Is event an all day event',
                    ],
                    'multiDay' => [
                        'name' => 'multiDay',
                        'type' => Type::boolean(),
                        'description' => 'Is event a multi-day event',
                    ],
                    'rrule' => [
                        'name' => 'rrule',
                        'type' => Type::string(),
                        'description' => self::RRULE_DESCRIPTION,
                    ],
                    'freq' => [
                        'name' => 'freq',
                        'type' => Type::string(),
                        'description' => 'Repeat frequency',
                    ],
                    'interval' => [
                        'name' => 'interval',
                        'type' => Type::int(),
                        'description' => 'Repeat interval',
                    ],
                    'count' => [
                        'name' => 'count',
                        'type' => Type::int(),
                        'description' => 'Repeat count',
                    ],
                    'until' => [
                        'name' => 'until',
                        'type' => DateTime::getType(),
                        'description' => 'Repeat until date',
                    ],
                    'untilLocalized' => [
                        'name' => 'untilLocalized',
                        'type' => DateTime::getType(),
                        'description' => 'Repeat until date localized',
                    ],
                    'byMonth' => [
                        'name' => 'byMonth',
                        'type' => Type::string(),
                        'description' => 'Repeat by months',
                    ],
                    'byYearDay' => [
                        'name' => 'byYearDay',
                        'type' => Type::string(),
                        'description' => 'Repeat by year days',
                    ],
                    'byMonthDay' => [
                        'name' => 'byMonthDay',
                        'type' => Type::string(),
                        'description' => 'Repeat by month days',
                    ],
                    'byDay' => [
                        'name' => 'byDay',
                        'type' => Type::string(),
                        'description' => 'Repeat by days',
                    ],
                ]
            ),
            self::getName()
        );
    }

    protected static function getConditionalFields(): array
    {
        foreach (Calendar::getInstance()->calendars->getAllCalendars() as $calendar) {
            if ($calendar->getFieldLayout()?->getFieldByHandle('series')) {
                return [];
            }
        }

        return [
            'series' => [
                'name' => 'series',
                'type' => Type::listOf(self::getType()),
                'description' => "The events in this event's series.",
                'deprecationReason' => 'Use eventSeries, which is also available on calendars with a custom series field.',
            ],
        ];
    }
}
