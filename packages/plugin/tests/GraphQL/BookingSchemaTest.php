<?php

namespace Solspace\Tests\Unit\Calendar\GraphQL;

use craft\elements\User;
use craft\models\GqlSchema;
use craft\models\Site;
use GraphQL\Error\UserError;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Bundles\GraphQL\BookingPermissions;
use Solspace\Calendar\Bundles\GraphQL\BookingSchema;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\CalendarSiteSettingsModel;
use Solspace\Calendar\Services\BookingsService;
use Solspace\Calendar\Services\CalendarsService;

/**
 * @internal
 *
 * @coversNothing
 */
class BookingSchemaTest extends TestCase
{
    public function testBookingScopesArePrivateAndSeparateReadsDetailsAndWrites(): void
    {
        $previousApp = \Craft::$app;
        $previousPlugin = Calendar::getInstance();
        $resource = new CalendarModel(['id' => 4, 'handle' => 'room', 'uid' => 'room-uid', 'type' => CalendarModel::TYPE_BOOKING]);
        $resource->setSiteSettings([new CalendarSiteSettingsModel(['siteId' => 1]), new CalendarSiteSettingsModel(['siteId' => 2])]);
        $calendars = $this->createMock(CalendarsService::class);
        $calendars->method('getAllCalendars')->willReturn([$resource]);
        $calendars->method('getCalendarByHandle')->with('room')->willReturn($resource);
        $plugin = (new \ReflectionClass(Calendar::class))->newInstanceWithoutConstructor();
        $plugin->edition = Calendar::EDITION_PRO;
        $plugin->setComponents(['calendars' => $calendars, 'bookings' => new BookingsService()]);
        $gql = new class {
            public GqlSchema $schema;

            public function getActiveSchema(): GqlSchema
            {
                return $this->schema;
            }
        };
        \Craft::$app = new class($gql) {
            public array $loadedModules = [];

            public function __construct(private object $gql) {}

            public function getGql(): object
            {
                return $this->gql;
            }

            public function getConfig(): object
            {
                return new class {
                    public function getGeneral(): object
                    {
                        return (object) ['gqlTypePrefix' => ''];
                    }
                };
            }

            public function getSites(): object
            {
                return new class {
                    public function getAllSites(bool $includeDisabled): array
                    {
                        return [new Site(['id' => 1, 'uid' => 'primary']), new Site(['id' => 2, 'uid' => 'secondary'])];
                    }
                };
            }
        };
        Calendar::setInstance($plugin);

        try {
            $read = ['sites.primary:read', 'Bookings.room-uid:read'];
            $gql->schema = new GqlSchema(['scope' => $read]);
            self::assertSame(['booking', 'bookings', 'bookingAvailability'], array_column(BookingSchema::queries(), 'name'));
            self::assertSame([], BookingSchema::mutations());
            self::assertFalse(BookingPermissions::details($resource, 1));

            $write = [...$read, 'Bookings.room-uid:save', 'BookingDetails.room-uid:read'];
            $gql->schema = new GqlSchema(['scope' => $write, 'isPublic' => true]);
            self::assertSame([], BookingSchema::queries());
            self::assertSame([], BookingSchema::mutations());

            $gql->schema = new GqlSchema(['scope' => $write]);
            self::assertTrue(BookingPermissions::details($resource, 1));

            try {
                BookingPermissions::resource('room', 1, 'save');
                self::fail('A change to a shared resource needs both sites.');
            } catch (UserError $error) {
                self::assertStringContainsString('every site', $error->getMessage());
            }

            $gql->schema = new GqlSchema(['scope' => [...$write, 'sites.secondary:read']]);
            self::assertTrue(BookingPermissions::details($resource, null));
            self::assertSame(['updateBooking'], array_column(BookingSchema::mutations(), 'name'));
            self::assertSame($resource, BookingPermissions::resource('room', 1, 'save'));

            $user = $this->getMockBuilder(User::class)->disableOriginalConstructor()->onlyMethods(['can'])->getMock();
            $user->method('can')->willReturn(false);
            $gql->schema->user = $user;
            self::assertSame([], BookingSchema::queries());
            self::assertSame([], BookingSchema::mutations());
        } finally {
            \Craft::$app = $previousApp;
            Calendar::setInstance($previousPlugin);
        }
    }
}
