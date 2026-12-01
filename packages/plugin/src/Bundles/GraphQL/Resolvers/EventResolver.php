<?php

namespace Solspace\Calendar\Bundles\GraphQL\Resolvers;

use craft\base\ElementInterface;
use craft\elements\ElementCollection;
use craft\gql\base\ElementResolver;
use Solspace\Calendar\Bundles\GraphQL\GqlPermissions;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Db\EventQuery;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\OccurrenceContent;

class EventResolver extends ElementResolver
{
    public static function prepareQuery(mixed $source, array $arguments, ?string $fieldName = null): mixed
    {
        if (!GqlPermissions::matchesRequestedSites($arguments)) {
            return Event::find()->id([]);
        }

        $arguments = self::applyCalendarPermissions($arguments);

        if ($source instanceof CalendarModel) {
            if (false === $arguments) {
                return Event::find()->id([]);
            }

            $arguments['calendarId'] = $source->id;
        } elseif (($source instanceof ElementInterface || $source instanceof OccurrenceContent) && null !== $fieldName) {
            // Reading the field hands out a copy of its query, so the arguments only apply to this read
            $value = $source->{$fieldName};
            if ($value instanceof EventQuery && false !== $arguments) {
                \Craft::configure($value, $arguments);
            }

            $value = self::applyCalendarPermissionsToValue($value);

            return $value instanceof EventQuery || $value instanceof ElementCollection
                ? $value
                : ElementCollection::make($value ?? []);
        } elseif (false === $arguments) {
            return Event::find()->id([]);
        }

        return Calendar::getInstance()->events->getEventQuery($arguments);
    }

    /**
     * Leaves out events from calendars the schema can't read.
     */
    public static function applyCalendarPermissionsToValue(mixed $value): mixed
    {
        $calendarUids = GqlPermissions::allowedEventCalendarUids();

        if ($value instanceof EventQuery) {
            if ([] === $calendarUids) {
                return $value->id([]);
            }

            if (\is_array($calendarUids)) {
                return $value->setCalendarUid($calendarUids);
            }

            return $value;
        }

        if ([] === $calendarUids) {
            return [];
        }

        if (\is_array($calendarUids)) {
            $allowed = static function ($event) use ($calendarUids): bool {
                if (!$event instanceof Event) {
                    return false;
                }

                return \in_array($event->getCalendar()->uid, $calendarUids, true);
            };

            if ($value instanceof ElementCollection) {
                return $value->filter($allowed)->values();
            }
            if (\is_array($value)) {
                return array_values(array_filter($value, $allowed));
            }
        }

        return $value;
    }

    private static function applyCalendarPermissions(array $arguments): array|false
    {
        $calendarUids = GqlPermissions::allowedEventCalendarUids();

        if ([] === $calendarUids) {
            return false;
        }

        if (\is_array($calendarUids)) {
            $arguments['calendarUid'] = $calendarUids;
        }

        return $arguments;
    }
}
