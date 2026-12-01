<?php

namespace Solspace\Tests\Unit\Calendar;

use craft\config\GeneralConfig;
use craft\models\Site;
use craft\web\Request;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\SettingsModel;
use Solspace\Calendar\Services\BookingsService;
use Solspace\Calendar\Services\CalendarsService;
use Solspace\Calendar\Services\OccurrencesService;
use Solspace\Calendar\Services\SettingsService;
use yii\db\Connection;

/** @coversNothing */
class CalendarNavBadgeTest extends TestCase
{
    public function testNativeBadgeCountsOnlyAccessibleItemsForTheSelectedMode(): void
    {
        $previousApp = \Craft::$app;
        $previousPlugin = Calendar::getInstance();
        $db = new Connection(['dsn' => 'sqlite::memory:']);
        $db->createCommand('CREATE TABLE elements (id INTEGER PRIMARY KEY, dateDeleted TEXT)')->execute();
        $db->createCommand('CREATE TABLE calendar_calendars (id INTEGER PRIMARY KEY, type TEXT)')->execute();
        $db->createCommand('CREATE TABLE calendar_bookings (id INTEGER PRIMARY KEY, calendarId INTEGER, bookingStatus TEXT)')->execute();
        $db->createCommand('CREATE TABLE calendar_booking_spam (id INTEGER PRIMARY KEY, calendarId INTEGER, dateCreated TEXT)')->execute();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        foreach ([[7, $now], [7, $now], [8, $now], [7, $now->modify('-31 days')]] as [$calendarId, $created]) {
            $db->createCommand()->insert('calendar_booking_spam', [
                'calendarId' => $calendarId,
                'dateCreated' => $created->format('Y-m-d H:i:s'),
            ])->execute();
        }
        foreach ([[7, 'booking'], [8, 'booking'], [9, 'events']] as [$id, $type]) {
            $db->createCommand()->insert('calendar_calendars', compact('id', 'type'))->execute();
        }
        foreach ([[1, 7, 'requested', null], [2, 8, 'requested', null], [3, 7, 'confirmed', null], [4, 7, 'declined', null], [5, 7, 'requested', '2026-10-12'], [6, 9, 'requested', null]] as [$id, $calendarId, $bookingStatus, $dateDeleted]) {
            $db->createCommand()->insert('elements', compact('id', 'dateDeleted'))->execute();
            $db->createCommand()->insert('calendar_bookings', compact('id', 'calendarId', 'bookingStatus'))->execute();
        }

        try {
            $cp = true;
            $request = $this->createMock(Request::class);
            $request->method('getIsCpRequest')->willReturnCallback(static function () use (&$cp): bool { return $cp; });
            $request->method('getIsConsoleRequest')->willReturn(false);
            $request->method('getQueryParam')->with('site')->willReturn('nederlands');
            \Craft::$app = new class($request, $db) {
                public string $language = 'en';
                public array $loadedModules = [];
                public int $dbReads = 0;
                public object $sites;

                public function __construct(public Request $request, private Connection $db)
                {
                    $this->sites = new class {
                        public array $editableSiteIds = [1, 2];

                        public function getCurrentSite(): Site
                        {
                            return new Site(['id' => 1, 'baseUrl' => 'https://example.test/']);
                        }

                        public function getSiteByHandle(string $handle): Site
                        {
                            return new Site(['id' => 2, 'handle' => $handle, 'baseUrl' => 'https://example.test/nl/']);
                        }

                        public function getEditableSiteIds(): array
                        {
                            return $this->editableSiteIds;
                        }
                    };
                }

                public function getRequest(): Request
                {
                    return $this->request;
                }

                public function getUser(): object
                {
                    return new class {
                        public function getIsAdmin(): bool
                        {
                            return true;
                        }
                    };
                }

                public function getDb(): Connection
                {
                    ++$this->dbReads;

                    return $this->db;
                }

                public function getVersion(): string
                {
                    return '5.8.0';
                }

                public function getIsInitialized(): bool
                {
                    return false;
                }

                public function getI18n(): object
                {
                    return new class {
                        public function translate($category, $message, $params, $language): string
                        {
                            return $message;
                        }
                    };
                }

                public function getSites(): object
                {
                    return $this->sites;
                }

                public function getTimeZone(): string
                {
                    return 'America/Winnipeg';
                }

                public function getConfig(): object
                {
                    return new class {
                        public function getLoadingConfigFile(): ?string
                        {
                            return null;
                        }

                        public function getGeneral(): GeneralConfig
                        {
                            return new GeneralConfig(['allowAdminChanges' => false, 'baseCpUrl' => 'https://example.test']);
                        }
                    };
                }
            };
            $settings = new SettingsModel();
            $settingsService = $this->createMock(SettingsService::class);
            $settingsService->method('getSettingsModel')->willReturn($settings);
            $allowed = [7 => new CalendarModel(['id' => 7, 'type' => 'booking'])];
            $bookings = $this->createMock(BookingsService::class);
            $bookings->method('getManageableCalendars')->willReturnCallback(static function () use (&$allowed): array { return $allowed; });
            $bookings->expects(self::never())->method('unavailableRequestIds');
            $plugin = (new \ReflectionClass(Calendar::class))->newInstanceWithoutConstructor();
            $plugin->edition = Calendar::EDITION_PRO;
            $plugin->setBasePath(__DIR__.'/../src');
            $plugin->id = 'calendar';
            $plugin->name = 'Calendar';
            $calendars = $this->createMock(CalendarsService::class);
            $calendars->expects(self::exactly(2))->method('getAllAllowedCalendarTitles')->with(2)->willReturn([9 => 'Events']);
            $occurrences = $this->createMock(OccurrencesService::class);
            $occurrences->expects(self::exactly(2))->method('countForDay')->with(2, [9], self::callback(
                static fn (\DateTimeImmutable $day): bool => 'America/Winnipeg' === $day->getTimezone()->getName() && '00:00:00' === $day->format('H:i:s')
            ))->willReturn(4);
            $plugin->setComponents([
                'settings' => $settingsService,
                'bookings' => $bookings,
                'calendars' => $calendars,
                'occurrences' => $occurrences,
            ]);
            Calendar::setInstance($plugin);

            self::assertArrayNotHasKey('badgeCount', $plugin->getCpNavItem());
            self::assertSame(0, \Craft::$app->dbReads);
            $settings->showBookingRequestBadge = true;
            $nav = $plugin->getCpNavItem();
            self::assertSame(1, $nav['badgeCount']);
            self::assertTrue($nav['linkAttributes']['data']['booking-request-nav-badge']);
            self::assertSame('calendar', $nav['url']);
            self::assertArrayHasKey('bookings', $nav['subnav']);
            self::assertGreaterThan(0, \Craft::$app->dbReads);

            foreach (['requests' => 1, 'spam' => 2, 'both' => 3] as $mode => $expected) {
                $settings->bookingNavBadge = $mode;
                self::assertSame($expected, $plugin->getCpNavItem()['badgeCount']);
            }
            self::assertSame(7, $plugin->getBookingNavBadgeCount([7], 5));

            $settings->cpFeatureMode = 'events';
            \Craft::$app->dbReads = 0;
            self::assertArrayNotHasKey('badgeCount', $plugin->getCpNavItem());
            self::assertSame(0, $plugin->getBookingNavBadgeCount([7], 5));
            self::assertSame(0, \Craft::$app->dbReads);
            $settings->cpFeatureMode = 'all';

            $settings->bookingNavBadge = 'none';
            \Craft::$app->dbReads = 0;
            self::assertArrayNotHasKey('badgeCount', $plugin->getCpNavItem());
            self::assertSame(0, \Craft::$app->dbReads);

            $settings->bookingNavBadge = 'both';

            $allowed = [];
            \Craft::$app->dbReads = 0;
            self::assertArrayNotHasKey('badgeCount', $plugin->getCpNavItem());
            self::assertSame(0, \Craft::$app->dbReads);
            $allowed = [7 => new CalendarModel(['id' => 7, 'type' => 'booking'])];
            $db->createCommand()->update('calendar_bookings', ['bookingStatus' => 'confirmed'], ['id' => 1])->execute();
            self::assertSame(2, $plugin->getCpNavItem()['badgeCount']);
            $settings->bookingNavBadge = 'requests';
            self::assertArrayNotHasKey('badgeCount', $plugin->getCpNavItem());
            $settings->bookingNavBadge = 'events-today';
            $nav = $plugin->getCpNavItem();
            self::assertSame(4, $nav['badgeCount']);
            self::assertArrayNotHasKey('booking-request-nav-badge', $nav['linkAttributes']['data'] ?? []);
            self::assertSame(0, $plugin->getBookingNavBadgeCount([7], 5));

            $settings->cpFeatureMode = 'events';
            self::assertSame(4, $plugin->getCpNavItem()['badgeCount']);
            \Craft::$app->sites->editableSiteIds = [1];
            self::assertArrayNotHasKey('badgeCount', $plugin->getCpNavItem());
            \Craft::$app->sites->editableSiteIds = [1, 2];
            $settings->cpFeatureMode = 'bookings';
            self::assertArrayNotHasKey('badgeCount', $plugin->getCpNavItem());

            $settings->cpFeatureMode = 'all';
            $cp = false;
            \Craft::$app->dbReads = 0;
            self::assertArrayNotHasKey('badgeCount', $plugin->getCpNavItem());
            self::assertSame(0, \Craft::$app->dbReads);
        } finally {
            \Craft::$app = $previousApp;
            Calendar::setInstance($previousPlugin);
            $db->close();
        }
    }
}
