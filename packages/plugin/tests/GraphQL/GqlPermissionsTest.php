<?php

namespace Solspace\Tests\Unit\Calendar\GraphQL;

use craft\models\GqlSchema;
use craft\models\Site;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Bundles\GraphQL\GqlPermissions;
use Solspace\Calendar\Bundles\GraphQL\Resolvers\CalendarResolver;
use Solspace\Calendar\FieldTypes\EventFieldType;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\CalendarSiteSettingsModel;
use Solspace\Calendar\Models\OccurrenceModel;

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

            public function getSites(): object
            {
                return new class {
                    public function getAllSites(bool $withDisabled): array
                    {
                        return [new Site(['id' => 1, 'uid' => 'primary']), new Site(['id' => 2, 'uid' => 'secondary'])];
                    }
                };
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
            $occurrence = new OccurrenceModel();
            $occurrence->calendar = new CalendarModel(['uid' => 'example']);
            self::assertNull(CalendarResolver::resolveParent($occurrence));

            $gql->schema = new GqlSchema(['scope' => ['Events.example:read', 'Calendars.other:read']]);
            self::assertNull(CalendarResolver::resolveParent($occurrence));
            $gql->schema = new GqlSchema(['scope' => ['Events.example:read', 'Calendars.example:read']]);
            self::assertSame($occurrence->calendar, CalendarResolver::resolveParent($occurrence));

            $gql->schema = new GqlSchema(['scope' => []]);
            self::assertNull($field->getEagerLoadingGqlConditions());

            $calendar = new CalendarModel();
            $calendar->setSiteSettings([new CalendarSiteSettingsModel(['siteId' => 1]), new CalendarSiteSettingsModel(['siteId' => 2])]);
            $gql->schema = new GqlSchema(['scope' => ['sites.primary:read']]);
            self::assertFalse(GqlPermissions::canWriteEventSites($calendar));
            $gql->schema = new GqlSchema(['scope' => ['sites.primary:read', 'sites.secondary:read']]);
            self::assertTrue(GqlPermissions::canWriteEventSites($calendar));
        } finally {
            \Craft::$app = $previousApp;
        }
    }
}
