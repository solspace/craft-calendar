<?php

namespace Solspace\Tests\Unit\Calendar\Controllers;

use Carbon\Carbon;
use craft\models\Site;
use craft\services\UserPermissions;
use craft\web\Application;
use craft\web\Request;
use craft\web\User;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Db\EventQuery;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Transformers\EventToCalendarViewDataTransformer;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Services\SettingsService;
use yii\base\Component;

/**
 * @internal
 *
 * @coversNothing
 */
class EventViewDataTest extends TestCase
{
    private mixed $originalApp;
    private Application $app;

    protected function setUp(): void
    {
        if (!class_exists(\Yii::class)) {
            require \dirname((new \ReflectionClass(Component::class))->getFileName()).'/../Yii.php';
        }
        if (!class_exists(\Craft::class)) {
            require \dirname((new \ReflectionClass(\craft\base\Component::class))->getFileName()).'/../Craft.php';
        }

        $this->originalApp = \Craft::$app;
        $this->app = $this->getMockBuilder(Application::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getRequest', 'getEdition', 'getUserPermissions'])
            ->getMock()
        ;
        $request = $this->createMock(Request::class);
        $request->method('getIsConsoleRequest')->willReturn(false);
        $this->app->method('getRequest')->willReturn($request);
        \Craft::$app = $this->app;
    }

    protected function tearDown(): void
    {
        \Craft::$app = $this->originalApp;
    }

    /** @dataProvider editions */
    public function testQueryStopsBeforeLoadingDataWithoutCalendarPermissions(int $edition): void
    {
        $user = $this->createMock(User::class);
        $user->method('getId')->willReturn(17);
        $this->app->set('user', $user);
        $this->app->method('getEdition')->willReturn($edition);
        $permissions = $this->createMock(UserPermissions::class);
        $permissions->method('getPermissionsByUserId')->willReturn([]);
        $this->app->method('getUserPermissions')->willReturn($permissions);

        $query = (new \ReflectionClass(EventQuery::class))->newInstanceWithoutConstructor();
        $query->setAllowedCalendarsOnly(true);

        self::assertFalse((new \ReflectionMethod(EventQuery::class, 'beforePrepare'))->invoke($query));
    }

    public static function editions(): array
    {
        return ['Solo' => [0], 'Pro' => [2]];
    }

    public function testPopupPayloadKeepsUiFieldsWithoutSerializingCustomData(): void
    {
        $plugin = (new \ReflectionClass(Calendar::class))->newInstanceWithoutConstructor();
        $settings = $this->createMock(SettingsService::class);
        $settings->method('isDragAndDropEnabled')->willReturn(true);
        $plugin->set('settings', $settings);
        $this->app->loadedModules[Calendar::class] = $plugin;

        $calendar = $this->getMockBuilder(CalendarModel::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getDarkerColor', 'getContrastColor'])
            ->getMock()
        ;
        $calendar->name = 'Sample Calendar';
        $calendar->color = '#123456';
        $calendar->icsHash = 'sample-ics-hash';
        $event = $this->createMock(Event::class);
        $event->id = 42;
        $event->enabled = true;
        $event->title = 'Sample event';
        $event->method('getCalendar')->willReturn($calendar);
        $event->method('getSite')->willReturn(new Site(['id' => 2, 'handle' => 'secondSite']));
        $event->method('getStartDate')->willReturn(new Carbon('2026-12-15 10:00:00', 'UTC'));
        $event->method('getEndDate')->willReturn(new Carbon('2026-12-15 11:00:00', 'UTC'));
        $event->method('isEditable')->willReturn(true);
        $event->method('isRepeating')->willReturn(true);
        $event->method('getReadableRepeatRule')->willReturn('Every week');
        $event->expects(self::never())->method('jsonSerialize');

        $data = (new EventToCalendarViewDataTransformer($event))->transform();
        self::assertSame([
            'id', 'url', 'title', 'start', 'end', 'allDay', 'multiDay', 'repeats', 'readableRepeatRule',
            'calendar', 'site', 'canEdit', 'startEditable', 'durationEditable', 'enabled',
            'backgroundColor', 'borderColor', 'textColor',
        ], array_keys($data));
        self::assertSame(['name' => 'Sample Calendar'], $data['calendar']);
        self::assertSame(['id' => 2, 'handle' => 'secondSite'], $data['site']);
        self::assertSame('Every week', $data['readableRepeatRule']);
        self::assertTrue($data['startEditable']);
    }
}
