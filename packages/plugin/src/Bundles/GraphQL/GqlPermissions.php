<?php

namespace Solspace\Calendar\Bundles\GraphQL;

use craft\helpers\Gql;

class GqlPermissions extends Gql
{
    public const CATEGORY_CALENDARS = 'Calendars';

    public static function canQueryCalendars(): bool
    {
        return self::canSchema(self::CATEGORY_CALENDARS.'.all');
    }

    public static function allowedCalendarUids(): array
    {
        return array_filter(
            self::schemaCalendarUids(),
            static function ($item) {
                return 'all' !== $item;
            }
        );
    }

    public static function canQueryAllCalendars(): bool
    {
        return \in_array('all', self::schemaCalendarUids(), true);
    }

    private static function schemaCalendarUids(): array
    {
        return self::extractAllowedEntitiesFromSchema('read')[self::CATEGORY_CALENDARS] ?? [];
    }
}
