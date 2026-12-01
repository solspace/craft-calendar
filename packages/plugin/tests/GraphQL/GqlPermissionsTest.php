<?php

namespace Solspace\Tests\Unit\Calendar\GraphQL;

use craft\models\GqlSchema;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Bundles\GraphQL\GqlPermissions;
use Solspace\Calendar\Bundles\GraphQL\Resolvers\CalendarResolver;
use Solspace\Calendar\FieldTypes\EventFieldType;

/**
 * @internal
 *
 * @coversNothing
 */
class GqlPermissionsTest extends TestCase
{
    public function testCalendarPermissionsUseTheCurrentSchemaAndKeepTheRequestedUids(): void
    {
        $previousApp = \Craft::$app;
        $gql = new class {
            public GqlSchema $schema;

            public function getActiveSchema(): GqlSchema
            {
                return $this->schema;
            }
        };
        \Craft::$app = new class($gql) {
            public function __construct(private object $gql) {}

            public function getGql(): object
            {
                return $this->gql;
            }
        };

        try {
            $field = new EventFieldType();
            $gql->schema = new GqlSchema(['scope' => ['Calendars.all:read']]);
            self::assertNull(GqlPermissions::allowedCalendarUids());
            self::assertSame([], $field->getEagerLoadingGqlConditions());

            $gql->schema = new GqlSchema(['scope' => ['Calendars.example:read']]);
            self::assertSame(['example'], GqlPermissions::allowedEventCalendarUids());
            self::assertSame(['uid' => ['example']], CalendarResolver::applyCalendarPermissions(['uid' => ['example', 'other']]));
            self::assertSame(['uid' => []], CalendarResolver::applyCalendarPermissions(['uid' => ['other']]));

            $gql->schema = new GqlSchema(['scope' => ['Events.example:read']]);
            self::assertFalse(CalendarResolver::applyCalendarPermissions([]));
            self::assertSame(['example'], GqlPermissions::allowedEventCalendarUids());
            self::assertSame(['calendarUid' => ['example']], $field->getEagerLoadingGqlConditions());

            $gql->schema = new GqlSchema(['scope' => []]);
            self::assertNull($field->getEagerLoadingGqlConditions());
        } finally {
            \Craft::$app = $previousApp;
        }
    }
}
