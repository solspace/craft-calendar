<?php

namespace Solspace\Tests\Unit\Calendar\Library\Scheduling;

use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Controllers\BookingsController;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\CalendarSiteSettingsModel;
use Solspace\Calendar\Services\BookingsService;
use Solspace\Calendar\Services\CalendarsService;
use Solspace\Calendar\Widgets\BookingAvailabilityWidget;
use Solspace\Calendar\Widgets\BookingOverviewWidget;
use Solspace\Calendar\Widgets\BookingRequestsWidget;
use Solspace\Calendar\Widgets\RecentBookingActivityWidget;
use Solspace\Calendar\Widgets\TodaysBookingsWidget;
use Solspace\Calendar\Widgets\UpcomingBookingsWidget;
use yii\base\Action;
use yii\web\ForbiddenHttpException;

/** @coversNothing */
class PublicCalendarsTest extends TestCase
{
    public function testPublicResourcesRespectActiveStateSeasonGuestSettingAndCurrentSite(): void
    {
        $previousApp = \Craft::$app;
        $previousPlugin = Calendar::getInstance();

        try {
            \Craft::$app = new class {
                public array $loadedModules = [];
                public object $sites;
                public string $language = 'en';

                public function getI18n(): object
                {
                    return new class {
                        public function translate($category, $message, $params, $language): string
                        {
                            return $message;
                        }
                    };
                }

                public function __construct()
                {
                    $this->sites = new class {
                        public function getCurrentSite(): object
                        {
                            return (object) ['id' => 2];
                        }
                    };
                }
            };
            $today = new \DateTimeImmutable('now', new \DateTimeZone('America/Winnipeg'));
            $resources = [];
            foreach ([
                1 => [CalendarModel::TYPE_EVENTS, true, []],
                2 => [CalendarModel::TYPE_BOOKING, true, ['active' => false]],
                3 => [CalendarModel::TYPE_BOOKING, true, ['availableUntil' => $today->modify('-1 day')->format('Y-m-d')]],
                4 => [CalendarModel::TYPE_BOOKING, true, ['allowGuests' => false]],
                5 => [CalendarModel::TYPE_BOOKING, false, []],
                6 => [CalendarModel::TYPE_BOOKING, true, ['availableFrom' => $today->modify('+3 days')->format('Y-m-d')]],
                7 => [CalendarModel::TYPE_BOOKING, true, ['availableUntil' => $today->format('Y-m-d')]],
                8 => [CalendarModel::TYPE_BOOKING, true, ['availableFrom' => 'invalid']],
            ] as $id => [$type, $supportsSite, $rules]) {
                $calendar = $this->getMockBuilder(CalendarModel::class)->onlyMethods(['getSiteSettingsForSite'])->getMock();
                $calendar->id = $id;
                $calendar->type = $type;
                $calendar->scheduling = array_replace(['timezone' => 'America/Winnipeg', 'allowGuests' => true], $rules);
                $calendar->method('getSiteSettingsForSite')->with(2)->willReturn($supportsSite ? new CalendarSiteSettingsModel() : null);
                $resources[$id] = $calendar;
            }
            $calendars = $this->createMock(CalendarsService::class);
            $calendars->method('getAllCalendars')->willReturn($resources);
            $plugin = (new \ReflectionClass(Calendar::class))->newInstanceWithoutConstructor();
            $plugin->edition = Calendar::EDITION_PRO;
            $plugin->setComponents(['calendars' => $calendars]);
            $plugin->setSettings(['guestAccess' => [1]]);
            Calendar::setInstance($plugin);
            self::assertSame([6, 7], array_keys((new BookingsService())->getPublicCalendars()));
            $plugin->edition = Calendar::EDITION_LITE;
            self::assertSame([], (new BookingsService())->getPublicCalendars());
            self::assertSame([], (new BookingsService())->getManageableCalendars());

            foreach ([
                BookingRequestsWidget::class,
                TodaysBookingsWidget::class,
                UpcomingBookingsWidget::class,
                BookingAvailabilityWidget::class,
                RecentBookingActivityWidget::class,
                BookingOverviewWidget::class,
            ] as $type) {
                $widget = new $type();
                self::assertFalse($type::isSelectable());
                self::assertNull($widget->getBodyHtml());
                self::assertNull($widget->getSettingsHtml());
            }

            $controller = (new \ReflectionClass(BookingsController::class))->newInstanceWithoutConstructor();
            foreach (['slots', 'request', 'index'] as $actionId) {
                try {
                    $controller->beforeAction(new Action($actionId, $controller));
                    self::fail('Bookings actions require Calendar Pro.');
                } catch (ForbiddenHttpException $exception) {
                    self::assertSame(403, $exception->statusCode);
                }
            }
        } finally {
            \Craft::$app = $previousApp;
            Calendar::setInstance($previousPlugin);
        }
    }
}
