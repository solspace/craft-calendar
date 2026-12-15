<?php

namespace Solspace\Calendar\Bundles\GraphQL\Resolvers;

use craft\elements\Entry;
use craft\gql\base\Resolver;
use GraphQL\Type\Definition\ResolveInfo;
use Solspace\Calendar\Bundles\GraphQL\GqlPermissions;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Models\CalendarModel;

class CalendarResolver extends Resolver
{
    public static function resolve(mixed $source, array $arguments, mixed $context, ResolveInfo $resolveInfo): array
    {
        // If this field is being resolved on an Entry, use the entry's actual field value.
        if ($source instanceof Entry) {
            $value = $source->getFieldValue($resolveInfo->fieldName);

            if (empty($value)) {
                return [];
            }

            $calendars = Calendar::getInstance()->calendars;
            $allowedCalendarUids = self::getAllowedCalendarUids();

            return array_values(array_filter(
                array_map(static function ($item) use ($calendars) {
                    if ($item instanceof CalendarModel) {
                        return $item;
                    }

                    $id = \is_array($item) && isset($item['id']) ? (int) $item['id'] : (int) $item;

                    return $id ? $calendars->getCalendarById($id) : null;
                }, (array) $value),
                static fn ($calendar) => $calendar instanceof CalendarModel
                    && self::isCalendarAllowed($calendar, $allowedCalendarUids)
            ));
        }

        $arguments = self::getArguments($arguments);
        if (null === $arguments) {
            return [];
        }

        return Calendar::getInstance()->calendars->getResolvedCalendars($arguments);
    }

    public static function resolveOne($source, array $arguments, $context, ResolveInfo $resolveInfo)
    {
        // If this field is being resolved on an Entry, use the entry's actual field value.
        if ($source instanceof Entry) {
            $value = $source->getFieldValue($resolveInfo->fieldName);
            $calendar = null;

            // Normalize a few possible shapes to a single CalendarModel (or null)
            if ($value instanceof CalendarModel) {
                $calendar = $value;
            } elseif (\is_array($value) && !empty($value)) {
                $first = reset($value);

                if ($first instanceof CalendarModel) {
                    $calendar = $first;
                } else {
                    // If stored as ids, load the first one
                    $id = \is_array($first) && isset($first['id']) ? (int) $first['id'] : (int) $first;

                    $calendar = Calendar::getInstance()->calendars->getCalendarById($id);
                }
            }

            return $calendar && self::isCalendarAllowed($calendar, self::getAllowedCalendarUids())
                ? $calendar
                : null;
        }

        $arguments['limit'] = 1;

        $calendars = self::resolve($source, $arguments, $context, $resolveInfo);

        return reset($calendars) ?: null;
    }

    private static function getArguments(array $arguments): ?array
    {
        $calendarUids = self::getAllowedCalendarUids();
        if (null === $calendarUids) {
            return $arguments;
        }

        if (isset($arguments['uid'])) {
            $calendarUids = array_intersect($calendarUids, $arguments['uid']);
        }

        if ([] === $calendarUids) {
            return null;
        }

        $arguments['uid'] = array_values($calendarUids);

        return $arguments;
    }

    private static function getAllowedCalendarUids(): ?array
    {
        return GqlPermissions::canQueryAllCalendars() ? null : GqlPermissions::allowedCalendarUids();
    }

    private static function isCalendarAllowed(CalendarModel $calendar, ?array $allowedCalendarUids): bool
    {
        return null === $allowedCalendarUids || \in_array($calendar->uid, $allowedCalendarUids, true);
    }
}
