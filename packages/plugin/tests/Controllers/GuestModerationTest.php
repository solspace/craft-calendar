<?php

namespace Solspace\Tests\Unit\Calendar\Controllers;

use craft\services\Sites;
use craft\web\Application;
use craft\web\Request;
use craft\web\User;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Controllers\EventsController;
use Solspace\Calendar\Controllers\LegacyEventsController;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\CalendarSiteSettingsModel;
use Solspace\Calendar\Services\CalendarsService;
use yii\base\Component;

/**
 * @internal
 *
 * @coversNothing
 */
class GuestModerationTest extends TestCase
{
    /** @dataProvider scenarios */
    public function testStatusFollowsTheCalendarDefaultOnlyForNewPublicSubmissions(
        string $controllerClass,
        ?int $eventId,
        bool $calendarPermission,
        bool $sitePermission,
        bool $enabledByDefault,
        bool $expectedGlobalStatus,
        bool $expectedSiteStatus,
    ): void {
        if (!class_exists(\Yii::class)) {
            require \dirname((new \ReflectionClass(Component::class))->getFileName()).'/../Yii.php';
        }
        if (!class_exists(\Craft::class)) {
            require \dirname((new \ReflectionClass(\craft\base\Component::class))->getFileName()).'/../Craft.php';
        }

        $originalApp = \Craft::$app;
        $app = $this->getMockBuilder(Application::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getRequest', 'getSites', 'getEdition'])
            ->getMock()
        ;
        $request = $this->createMock(Request::class);
        $request->method('getIsConsoleRequest')->willReturn(false);
        $request->method('getBodyParam')->willReturnMap([['enabledForSite', null, [2 => true]]]);
        $app->method('getRequest')->willReturn($request);
        $app->method('getEdition')->willReturn(\Craft::Pro);
        $user = $this->createMock(User::class);
        $user->method('checkPermission')->willReturn($calendarPermission);
        $app->set('user', $user);
        $sites = $this->createMock(Sites::class);
        $sites->method('getEditableSiteIds')->willReturn($sitePermission ? [2] : []);
        $app->method('getSites')->willReturn($sites);
        \Craft::$app = $app;

        try {
            $calendar = new CalendarModel(['uid' => 'fixture-calendar']);
            $calendar->setSiteSettings([new CalendarSiteSettingsModel(['siteId' => 2, 'enabledByDefault' => $enabledByDefault])]);
            $calendars = $this->createMock(CalendarsService::class);
            $calendars->method('isCalendarPublic')->with($calendar)->willReturn(true);

            $event = $this->getMockBuilder(Event::class)
                ->disableOriginalConstructor()
                ->onlyMethods(['getCalendar'])
                ->getMock()
            ;
            $event->method('getCalendar')->willReturn($calendar);
            $event->siteId = 2;
            $event->id = $eventId;
            $event->enabled = false;
            $event->setEnabledForSite(false);
            $controller = $this->getMockBuilder($controllerClass)
                ->disableOriginalConstructor()
                ->onlyMethods(['getCalendarService'])
                ->getMock()
            ;
            $controller->request = $request;
            $controller->method('getCalendarService')->willReturn($calendars);
            (new \ReflectionMethod(EventsController::class, 'applyEventStatus'))->invoke($controller, $event, 2);

            self::assertSame($expectedGlobalStatus, $event->enabled);
            self::assertSame($expectedSiteStatus, $event->getEnabledForSite());
        } finally {
            \Craft::$app = $originalApp;
        }
    }

    public static function scenarios(): array
    {
        return [
            'guest submission remains disabled in the current editor' => [EventsController::class, null, false, false, false, true, false],
            'guest submission uses the selected calendar default in the legacy editor' => [LegacyEventsController::class, null, false, false, true, true, true],
            'existing status is retained without site permission' => [EventsController::class, 17, true, false, true, false, false],
            'authorized editor can publish an existing event' => [LegacyEventsController::class, 17, true, true, false, true, true],
        ];
    }
}
