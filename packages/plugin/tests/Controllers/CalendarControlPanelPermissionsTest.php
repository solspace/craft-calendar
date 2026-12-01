<?php

namespace Solspace\Tests\Unit\Calendar\Controllers;

use craft\config\GeneralConfig;
use craft\elements\User;
use craft\enums\CmsEdition;
use craft\models\Site;
use craft\services\UserPermissions;
use craft\web\Request;
use craft\web\Response;
use craft\web\User as UserSession;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Bundles\ProjectConfig\CalendarProjectConfig;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Controllers\CalendarsController;
use Solspace\Calendar\Controllers\SettingsController;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Helpers\PermissionHelper;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\CalendarSiteSettingsModel;
use Solspace\Calendar\Models\SettingsModel;
use Solspace\Calendar\Services\BookingsService;
use Solspace\Calendar\Services\CalendarsService;
use Solspace\Calendar\Services\EventsService;
use Solspace\Calendar\Services\SettingsService;
use Solspace\Calendar\Transformers\FullCalTransformer;
use yii\db\Connection;
use yii\web\HttpException;

/** @coversNothing */
class CalendarControlPanelPermissionsTest extends TestCase
{
    private mixed $previousApp;
    private ?Calendar $previousPlugin;
    private Connection $db;
    private User $user;
    private CalendarModel $events;
    private CalendarModel $otherEvents;
    private CalendarModel $bookings;
    private CalendarsService $calendars;
    private SettingsModel $settings;
    private array $post = [];
    private bool $cp = true;

    protected function setUp(): void
    {
        $this->previousApp = \Craft::$app;
        $this->previousPlugin = Calendar::getInstance();
        $this->db = new Connection(['dsn' => 'sqlite::memory:']);
        foreach ([
            'CREATE TABLE userpermissions (id INTEGER PRIMARY KEY, name TEXT)',
            'CREATE TABLE userpermissions_users (permissionId INTEGER, userId INTEGER)',
            'CREATE TABLE userpermissions_usergroups (permissionId INTEGER, groupId INTEGER)',
            'CREATE TABLE usergroups_users (groupId INTEGER, userId INTEGER)',
            'INSERT INTO usergroups_users VALUES (42, 7)',
        ] as $sql) {
            $this->db->createCommand($sql)->execute();
        }
        $this->user = (new \ReflectionClass(User::class))->newInstanceWithoutConstructor();
        $this->user->id = 7;
        $this->user->admin = false;
        $session = $this->createMock(UserSession::class);
        $session->method('getIdentity')->willReturn($this->user);
        $session->method('getId')->willReturn(7);
        $session->method('getIsAdmin')->willReturnCallback(fn () => $this->user->admin);
        $session->method('checkPermission')->willReturnCallback(fn ($name) => $this->user->can($name));

        $request = $this->createMock(Request::class);
        $request->method('getIsConsoleRequest')->willReturn(false);
        $request->method('getIsCpRequest')->willReturnCallback(fn () => $this->cp);
        $request->method('post')->willReturnCallback(fn ($name) => $this->post[$name] ?? null);
        \Craft::$app = new class($request, $session, $this->db) {
            public bool $multisite = false;
            public CmsEdition $edition = CmsEdition::Pro;
            public string $language = 'en-US';
            public UserPermissions $userPermissions;
            public GeneralConfig $general;

            public function __construct(public Request $request, private UserSession $user, private Connection $db)
            {
                $this->userPermissions = new UserPermissions();
                $this->general = new GeneralConfig(['baseCpUrl' => 'https://example.test', 'cpTrigger' => 'admin', 'omitScriptNameInUrls' => true, 'allowAdminChanges' => true]);
            }

            public function getEdition(): int
            {
                return $this->edition->value;
            }

            public function getIsMultiSite(): bool
            {
                return $this->multisite;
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

            public function getDb(): Connection
            {
                return $this->db;
            }

            public function getRequest(): Request
            {
                return $this->request;
            }

            public function getVersion(): string
            {
                return '5.9.18';
            }

            public function getIsInitialized(): bool
            {
                return false;
            }

            public function getConfig(): object
            {
                return new class($this->general) {
                    public function __construct(private GeneralConfig $general) {}

                    public function getGeneral(): GeneralConfig
                    {
                        return $this->general;
                    }

                    public function getLoadingConfigFile(): ?string
                    {
                        return null;
                    }
                };
            }

            public function getUser(): UserSession
            {
                return $this->user;
            }

            public function getUserPermissions(): UserPermissions
            {
                return $this->userPermissions;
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
        };
        $this->events = new CalendarModel(['id' => 1, 'uid' => 'events', 'handle' => 'events']);
        $this->otherEvents = new CalendarModel(['id' => 2, 'uid' => 'other', 'handle' => 'other', 'icsHash' => 'shared']);
        $this->bookings = new CalendarModel(['id' => 3, 'uid' => 'bookings', 'type' => CalendarModel::TYPE_BOOKING]);
        $this->calendars = $this->getMockBuilder(CalendarsService::class)->onlyMethods(['getAllCalendars'])->getMock();
        $this->calendars->method('getAllCalendars')->willReturn([1 => $this->events, 2 => $this->otherEvents, 3 => $this->bookings]);
        $settings = $this->getMockBuilder(SettingsService::class)->onlyMethods(['getSettingsModel'])->getMock();
        $this->settings = new SettingsModel();
        $this->settings->guestAccess = [2];
        $this->settings->authoredEventEditOnly = true;
        $settings->method('getSettingsModel')->willReturn($this->settings);
        $plugin = (new \ReflectionClass(Calendar::class))->newInstanceWithoutConstructor();
        $plugin->edition = Calendar::EDITION_PRO;
        $plugin->setComponents(['calendars' => $this->calendars, 'settings' => $settings, 'bookings' => new BookingsService()]);
        Calendar::setInstance($plugin);
    }

    protected function tearDown(): void
    {
        \Craft::$app = $this->previousApp;
        Calendar::setInstance($this->previousPlugin);
        $this->db->close();
    }

    public function testGroupAndDirectGrantsCombineAcrossIndependentScopes(): void
    {
        self::assertFalse(PermissionHelper::canAccessCalendars());
        self::assertFalse(PermissionHelper::canAccessEvents());
        self::assertSame([], $this->calendars->getAllAllowedCalendars());

        $this->grant(Calendar::PERMISSION_CALENDARS_MANAGE_INDIVIDUAL.':bookings', fromGroup: true);
        self::assertTrue(PermissionHelper::canAccessCalendars());
        self::assertTrue(PermissionHelper::canManageCalendar($this->bookings));
        self::assertFalse(PermissionHelper::canManageCalendar($this->events));
        self::assertFalse(PermissionHelper::canAccessEvents());

        $this->grant(Calendar::PERMISSION_EVENTS_MANAGE_INDIVIDUAL.':events', fromGroup: true);
        $this->grant(Calendar::PERMISSION_EVENTS_READ_INDIVIDUAL.':other', fromGroup: false);
        self::assertTrue(PermissionHelper::canAccessEvents());
        self::assertSame([1, 2], array_keys($this->calendars->getAllAllowedCalendars()));
        self::assertSame([1], array_keys($this->calendars->getEventEditorCalendars()));
        self::assertFalse(PermissionHelper::canManageCalendar($this->events));

        $event = (new \ReflectionClass(Event::class))->newInstanceWithoutConstructor();
        $event->calendarId = 1;
        $event->authorId = 7;
        $editingAttributes = new \ReflectionMethod(FullCalTransformer::class, 'getEditingAttributes');
        $transformer = new FullCalTransformer();
        self::assertTrue($event->canSave($this->user));
        self::assertTrue($event->canCreateDrafts($this->user));
        self::assertSame(['canEdit' => true], $editingAttributes->invoke($transformer, $event));
        $event->authorId = 8;
        self::assertTrue($event->canView($this->user));
        self::assertFalse($event->canSave($this->user));
        self::assertFalse($event->canCreateDrafts($this->user));
        self::assertFalse($event->canDelete($this->user));
        $event->authorId = 7;
        $event->calendarId = 2;
        self::assertTrue($event->canView($this->user));
        self::assertFalse($event->canCreateDrafts($this->user));
        self::assertSame(['canEdit' => false, 'editable' => false], $editingAttributes->invoke($transformer, $event));
    }

    public function testGlobalGrantsAndAdministratorsGetTheirExpectedCalendarScope(): void
    {
        $this->grant(Calendar::PERMISSION_CALENDARS_MANAGE, fromGroup: false);
        $this->grant(Calendar::PERMISSION_EVENTS_READ, fromGroup: true);
        self::assertTrue(PermissionHelper::canManageCalendar($this->events));
        self::assertTrue(PermissionHelper::canManageCalendar($this->bookings));
        self::assertSame([1, 2], array_keys($this->calendars->getAllAllowedCalendars()));
        self::assertSame([], $this->calendars->getEventEditorCalendars());

        $this->user->admin = true;
        self::assertTrue(PermissionHelper::checkPermission(Calendar::PERMISSION_CALENDARS_CREATE));
        self::assertTrue(PermissionHelper::checkPermission(Calendar::PERMISSION_CALENDARS_DELETE));
        self::assertSame([1, 2], array_keys($this->calendars->getEventEditorCalendars()));
    }

    public function testPublicEventSubmissionGrantRemainsLimitedToSiteRequests(): void
    {
        $service = new EventsService();
        $this->grant(Calendar::PERMISSION_EVENTS_READ, fromGroup: true);
        self::assertFalse($service->canCreateEvent($this->otherEvents));

        $this->grant(Calendar::PERMISSION_EVENTS_MANAGE_INDIVIDUAL.':events', fromGroup: false);
        self::assertTrue($service->canCreateEvent($this->events));
        self::assertFalse($service->canCreateEvent($this->otherEvents));

        $this->cp = false;
        self::assertTrue($service->canCreateEvent($this->otherEvents));
    }

    public function testBookingStaffLandOnBookingsWhenCalendarConfigurationIsLocked(): void
    {
        $this->settings->defaultView = Calendar::VIEW_CALENDARS;
        \Craft::$app->general->allowAdminChanges = false;
        $this->grant(Calendar::PERMISSION_CALENDARS_ACCESS, fromGroup: false);
        $this->grant(Calendar::PERMISSION_BOOKINGS_VIEW.':bookings', fromGroup: true);

        $subnav = include __DIR__.'/../../src/subnav.php';
        self::assertSame(['bookings'], array_keys($subnav));

        $controller = $this->getMockBuilder(SettingsController::class)->disableOriginalConstructor()
            ->onlyMethods(['redirect'])->getMock()
        ;
        $response = $this->createMock(Response::class);
        $controller->expects(self::once())->method('redirect')
            ->with('https://example.test/admin/'.$this->settings->getBookingDefaultPath())
            ->willReturn($response)
        ;
        self::assertSame($response, $controller->actionDefaultView());
    }

    /** @dataProvider deniedCalendarActions */
    public function testServerChecksCalendarActions(string $action, array $post, array $grants, int $status): void
    {
        $this->post = $post;
        foreach ($grants as $grant) {
            $this->grant($grant, fromGroup: true);
        }
        $controller = $this->getMockBuilder(CalendarsController::class)->disableOriginalConstructor()
            ->onlyMethods(['requirePostRequest', 'requireCpRequest'])->getMock()
        ;

        $this->expectException(HttpException::class);

        try {
            $controller->{$action}();
        } catch (HttpException $exception) {
            self::assertSame($status, $exception->statusCode);

            throw $exception;
        }
    }

    public static function deniedCalendarActions(): array
    {
        $editFirst = Calendar::PERMISSION_CALENDARS_MANAGE_INDIVIDUAL.':events';
        $create = Calendar::PERMISSION_CALENDARS_CREATE;
        $delete = Calendar::PERMISSION_CALENDARS_DELETE;

        return [
            'new calendar page requires create grant' => ['actionCreateCalendar', [], [$editFirst], 403],
            'create requires create grant' => ['actionSaveCalendar', [], [$editFirst], 403],
            'edit requires matching calendar' => ['actionSaveCalendar', ['calendarId' => 2], [$editFirst, $create], 403],
            'missing edit target cannot become a new calendar' => ['actionSaveCalendar', ['calendarId' => 99], [Calendar::PERMISSION_CALENDARS_MANAGE], 404],
            'duplicate requires create grant' => ['actionDuplicate', ['id' => 1], [$editFirst], 403],
            'duplicate requires matching calendar' => ['actionDuplicate', ['id' => 2], [$create, $editFirst], 403],
            'delete requires delete grant' => ['actionDelete', ['id' => 1], [$editFirst], 403],
            'delete requires matching calendar' => ['actionDelete', ['id' => 2], [$delete, $editFirst], 403],
            'enable feed requires matching calendar' => ['actionEnableIcsSharing', ['calendar_id' => 2], [$editFirst], 403],
            'disable feed requires matching calendar' => ['actionDisableIcsSharing', ['calendar_id' => 2], [$editFirst], 403],
        ];
    }

    public function testSharedWritesIncludeExistingDraftAndCanonicalSites(): void
    {
        \Craft::$app->multisite = true;
        $this->grant('editSite:primary', fromGroup: true);
        $this->events->setSiteSettings([new CalendarSiteSettingsModel(['siteId' => 1])]);
        $this->db->createCommand('CREATE TABLE elements_sites (elementId INTEGER, siteId INTEGER)')->execute();
        $event = (new \ReflectionClass(Event::class))->newInstanceWithoutConstructor();
        $event->id = 20;
        $event->siteId = 1;
        $event->setCanonicalId(10);

        self::assertTrue(PermissionHelper::canWriteEventSites($this->events, $event));
        $this->db->createCommand()->insert('elements_sites', ['elementId' => 10, 'siteId' => 2])->execute();
        self::assertFalse(PermissionHelper::canWriteEventSites($this->events, $event));
        $this->grant('editSite:secondary', fromGroup: true);
        self::assertTrue(PermissionHelper::canWriteEventSites($this->events, $event));
    }

    public function testProjectConfigOnlyUsesEventLayoutsOutsideOtherCalendars(): void
    {
        $this->db->createCommand('CREATE TABLE fieldlayouts (id INTEGER, type TEXT)')->execute();
        $this->db->createCommand('CREATE TABLE calendar_calendars (id INTEGER, fieldLayoutId INTEGER)')->execute();
        $this->db->createCommand()->batchInsert('fieldlayouts', ['id', 'type'], [[1, Event::class], [2, User::class]])->execute();
        $this->db->createCommand()->insert('calendar_calendars', ['id' => 7, 'fieldLayoutId' => 1])->execute();
        $config = (new \ReflectionClass(CalendarProjectConfig::class))->newInstanceWithoutConstructor();
        $canUseLayout = new \ReflectionMethod($config, 'canUseFieldLayout');
        self::assertTrue($canUseLayout->invoke($config, 1, 7));
        self::assertFalse($canUseLayout->invoke($config, 1, 8));
        self::assertFalse($canUseLayout->invoke($config, 1, null));
        self::assertFalse($canUseLayout->invoke($config, 2, 7));
    }

    private function grant(string $permission, bool $fromGroup): void
    {
        $this->db->createCommand()->insert('userpermissions', ['name' => strtolower($permission)])->execute();
        $id = $this->db->getLastInsertID();
        if ($fromGroup) {
            $this->db->createCommand()->insert('userpermissions_usergroups', ['permissionId' => $id, 'groupId' => 42])->execute();
        } else {
            $this->db->createCommand()->insert('userpermissions_users', ['permissionId' => $id, 'userId' => 7])->execute();
        }
        \Craft::$app->getUserPermissions()->reset();
    }
}
