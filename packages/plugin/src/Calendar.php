<?php

namespace Solspace\Calendar;

use Composer\ClassMapGenerator\ClassMapGenerator;
use craft\base\Model;
use craft\base\Plugin;
use craft\events\RegisterComponentTypesEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\events\RegisterUserPermissionsEvent;
use craft\helpers\Cp;
use craft\helpers\StringHelper;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use craft\services\Dashboard;
use craft\services\Elements;
use craft\services\Fields;
use craft\services\Gc;
use craft\services\Sites;
use craft\services\UserPermissions;
use craft\web\twig\variables\CraftVariable;
use craft\web\UrlManager;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Elements\Event as CalendarEvent;
use Solspace\Calendar\Elements\OccurrenceOverride;
use Solspace\Calendar\FieldTypes\CalendarFieldType;
use Solspace\Calendar\FieldTypes\EventFieldType;
use Solspace\Calendar\Library\Bundles\BundleInterface;
use Solspace\Calendar\Library\Helpers\SitesHelper;
use Solspace\Calendar\Library\Scheduling\BookingRetention;
use Solspace\Calendar\Library\Scheduling\BookingSpam;
use Solspace\Calendar\Library\Scheduling\RequestQueue;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\CalendarSiteSettingsModel;
use Solspace\Calendar\Models\SettingsModel;
use Solspace\Calendar\Records\OccurrenceOverrideRecord;
use Solspace\Calendar\Resources\Bundles\MainAssetBundle;
use Solspace\Calendar\Services\BookingsService;
use Solspace\Calendar\Services\CalendarSitesService;
use Solspace\Calendar\Services\CalendarsService;
use Solspace\Calendar\Services\ClientAssetsService;
use Solspace\Calendar\Services\DiagnosticsService;
use Solspace\Calendar\Services\EventsService;
use Solspace\Calendar\Services\ExceptionsService;
use Solspace\Calendar\Services\OccurrencesService;
use Solspace\Calendar\Services\SelectDatesService;
use Solspace\Calendar\Services\SeriesService;
use Solspace\Calendar\Services\SettingsService;
use Solspace\Calendar\Services\SolspaceAi\CalendarGenerationService;
use Solspace\Calendar\Services\SolspaceAi\EventGenerationService;
use Solspace\Calendar\Services\SolspaceAi\SolspaceAiService;
use Solspace\Calendar\Services\ViewDataService;
use Solspace\Calendar\Twig\Extensions\CalendarGlobalExtension;
use Solspace\Calendar\Twig\Extensions\CalendarTwigExtension;
use Solspace\Calendar\Variables\CalendarVariable;
use Solspace\Calendar\Widgets\AgendaWidget;
use Solspace\Calendar\Widgets\BookingAvailabilityWidget;
use Solspace\Calendar\Widgets\BookingOverviewWidget;
use Solspace\Calendar\Widgets\BookingRequestsWidget;
use Solspace\Calendar\Widgets\EventWidget;
use Solspace\Calendar\Widgets\MiniWidget;
use Solspace\Calendar\Widgets\RecentBookingActivityWidget;
use Solspace\Calendar\Widgets\TodaysBookingsWidget;
use Solspace\Calendar\Widgets\UpcomingBookingsWidget;
use Solspace\Calendar\Widgets\UpcomingEventsWidget;
use yii\base\Event;
use yii\web\ForbiddenHttpException;

/**
 * Class Calendar.
 *
 * @property CalendarsService                     $calendars
 * @property CalendarSitesService                 $calendarSites
 * @property ClientAssetsService                  $clientAssets
 * @property DiagnosticsService                   $diagnostics
 * @property EventsService                        $events
 * @property ExceptionsService                    $exceptions
 * @property OccurrencesService                   $occurrences
 * @property SelectDatesService                   $selectDates
 * @property SeriesService                        $series
 * @property SettingsService                      $settings
 * @property ViewDataService                      $viewData
 * @property SolspaceAi\SolspaceAiService         $solspaceAi
 * @property SolspaceAi\EventGenerationService    $eventGeneration
 * @property SolspaceAi\CalendarGenerationService $calendarGeneration
 * @property BookingsService                      $bookings
 */
class Calendar extends Plugin
{
    public const TRANSLATION_CATEGORY = 'calendar';

    public const FIELD_LAYOUT_TYPE = 'Calendar_Event';

    public const VIEW_OVERVIEW = 'overview';
    public const VIEW_EVENTS = 'events';
    public const VIEW_CALENDARS = 'calendars';
    public const VIEW_BOOKINGS = 'bookings';
    public const VIEW_RESOURCES = 'resources';

    public const PERMISSION_CALENDARS_ACCESS = 'calendar-calendarsAccess';
    public const PERMISSION_CALENDARS_CREATE = 'calendar-calendarsCreate';
    public const PERMISSION_CALENDARS_DELETE = 'calendar-calendarsDelete';
    public const PERMISSION_CALENDARS_MANAGE = 'calendar-calendarsManage';
    public const PERMISSION_CALENDARS_MANAGE_INDIVIDUAL = 'calendar-calendarsManageIndividual';
    public const PERMISSION_EVENTS_ACCESS = 'calendar-eventsAccess';
    public const PERMISSION_EVENTS_READ = 'calendar-eventsRead';
    public const PERMISSION_EVENTS_READ_INDIVIDUAL = 'calendar-eventsReadIndividual';
    public const PERMISSION_EVENTS_MANAGE = 'calendar-eventsManage';
    public const PERMISSION_EVENTS_MANAGE_INDIVIDUAL = 'calendar-eventsManageIndividual';
    public const PERMISSION_CALENDARS = self::PERMISSION_CALENDARS_ACCESS;
    public const PERMISSION_CREATE_CALENDARS = self::PERMISSION_CALENDARS_CREATE;
    public const PERMISSION_EDIT_CALENDARS = self::PERMISSION_CALENDARS_MANAGE;
    public const PERMISSION_EDIT_CALENDARS_INDIVIDUAL = self::PERMISSION_CALENDARS_MANAGE_INDIVIDUAL;
    public const PERMISSION_DELETE_CALENDARS = self::PERMISSION_CALENDARS_DELETE;
    public const PERMISSION_EVENTS = self::PERMISSION_EVENTS_ACCESS;
    public const PERMISSION_EVENTS_FOR = self::PERMISSION_EVENTS_MANAGE_INDIVIDUAL;
    public const PERMISSION_EVENTS_FOR_ALL = self::PERMISSION_EVENTS_MANAGE;
    public const LEGACY_PERMISSION_CALENDARS = 'calendar-manageCalendars';
    public const LEGACY_PERMISSION_CREATE_CALENDARS = 'calendar-createCalendars';
    public const LEGACY_PERMISSION_EDIT_CALENDARS = 'calendar-editCalendars';
    public const LEGACY_PERMISSION_EDIT_CALENDARS_INDIVIDUAL = 'calendar-editCalendarsIndividual';
    public const LEGACY_PERMISSION_DELETE_CALENDARS = 'calendar-deleteCalendars';
    public const LEGACY_PERMISSION_EVENTS = 'calendar-manageEvents';
    public const LEGACY_PERMISSION_EVENTS_READ = 'calendar-readEvents';
    public const LEGACY_PERMISSION_EVENTS_READ_INDIVIDUAL = 'calendar-readEventsIndividual';
    public const LEGACY_PERMISSION_EVENTS_FOR = 'calendar-manageEventsFor';
    public const LEGACY_PERMISSION_EVENTS_FOR_ALL = 'calendar-manageEventsFor:all';
    public const PERMISSION_BOOKINGS = 'calendar-bookingsManage';
    public const PERMISSION_BOOKINGS_INDIVIDUAL = 'calendar-bookingsManageIndividual';
    public const PERMISSION_BOOKINGS_ACCESS = 'calendar-bookingsAccess';
    public const PERMISSION_BOOKING_DATA = 'calendar-bookingData';
    public const PERMISSION_BOOKINGS_VIEW = 'calendar-bookingsView';
    public const PERMISSION_BOOKINGS_BY_CALENDAR = 'calendar-bookingsByCalendar';
    public const BOOKING_PERMISSIONS = [
        'view' => self::PERMISSION_BOOKINGS_VIEW,
        'create' => 'calendar-bookingsCreate',
        'edit' => 'calendar-bookingsEdit',
        'reschedule' => 'calendar-bookingsReschedule',
        'status' => 'calendar-bookingsChangeStatus',
        'delete' => 'calendar-bookingsDelete',
        'restore' => 'calendar-bookingsRestore',
    ];
    public const BOOKING_PERMISSION_LABELS = [
        'view' => 'View Bookings', 'create' => 'Create Bookings', 'edit' => 'Edit Booking Details',
        'reschedule' => 'Reschedule Bookings', 'status' => 'Change Booking Status',
        'delete' => 'Delete Bookings', 'restore' => 'Restore Bookings',
    ];

    public const PERMISSION_SETTINGS = 'calendar-settings';
    public const PERMISSION_RESOURCES = 'calendar-resources';

    public const PERMISSIONS_HELP_LINK = 'https://docs.solspace.com/craft/calendar/v5/configuration/demo-templates/';

    public const EDITION_LITE = 'lite';
    public const EDITION_PRO = 'pro';

    public const CONFIG_PATH_ROOT = 'solspace.calendar';
    public const CONFIG_CALENDAR_PATH = 'solspace.calendar.calendars';
    public const CONFIG_CALENDAR_SITES_PATH = 'solspace.calendar.calendar-sites';

    public string $schemaVersion = '';

    public bool $hasCpSettings = true;

    /**
     * Includes CSS and JS files
     * Registers custom class auto-loader.
     */
    public function init(): void
    {
        parent::init();
        \Yii::setAlias('@calendar', __DIR__);

        $this->initControllers();
        $this->initServices();
        $this->initRoutes();
        $this->initTemplateVariables();
        $this->initWidgets();
        $this->initFieldTypes();
        $this->initElementTypes();
        $this->initEventListeners();
        $this->initPermissions();
        $this->initBundles();

        \Craft::$app->onInit($this->scheduleBookingRetention(...));

        if ($this->isPro() && $this->settings->getPluginName()) {
            $this->name = $this->settings->getPluginName();
        } else {
            $this->name = 'Calendar';
        }

        if (\Craft::$app->request->getIsCpRequest()) {
            $translations = include __DIR__.'/translations/en/calendar.php';
            $translations = array_keys($translations);

            \Craft::$app->view->registerTranslations(self::TRANSLATION_CATEGORY, $translations);
        }

        if (\Craft::$app->request->getIsSiteRequest()) {
            $extension = new CalendarTwigExtension();
            \Craft::$app->view->registerTwigExtension($extension);
        }

        if (
            \Craft::$app->request->isCpRequest
            && !\Craft::$app->request->isActionRequest
            && 'calendar' === \Craft::$app->request->getSegment(1)
        ) {
            \Craft::$app->view->registerAssetBundle(MainAssetBundle::class);
        }

        Event::on(Gc::class, Gc::EVENT_RUN, static function (): void {
            (new BookingSpam())->prune();
        });

        if (method_exists(Gc::class, 'deleteOrphanedFieldLayouts')) {
            Event::on(Gc::class, Gc::EVENT_RUN, static function (Event $event) {
                /** @var Gc $gc */
                $gc = $event->sender;
                $gc->deleteOrphanedFieldLayouts(
                    CalendarEvent::class,
                    '{{%calendar_calendars}}',
                );
                $gc->deletePartialElements(
                    OccurrenceOverride::class,
                    OccurrenceOverrideRecord::TABLE,
                    'id',
                );
            });
        }
    }

    public static function editions(): array
    {
        return [
            self::EDITION_LITE,
            self::EDITION_PRO,
        ];
    }

    public static function t(string $message, array $params = [], ?string $language = null): string
    {
        return \Craft::t(self::TRANSLATION_CATEGORY, $message, $params, $language);
    }

    public function isPro(): bool
    {
        return self::EDITION_PRO === $this->edition;
    }

    public function isLite(): bool
    {
        return !$this->isPro();
    }

    public function requirePro(): void
    {
        if (!$this->isPro()) {
            throw new ForbiddenHttpException(self::t('Requires Calendar Pro'));
        }
    }

    public function afterSaveSettings(): void
    {
        parent::afterSaveSettings();
        $this->scheduleBookingRetention();
    }

    public function beforeInstall(): void
    {
        parent::beforeInstall();

        $projectConfig = \Craft::$app->getProjectConfig();
        $composerPluginInfo = \Craft::$app->getPlugins()->getComposerPluginInfo('calendar');
        $schemaVersion = $projectConfig->get('plugins.calendar.extra.schemaVersion') ?? $composerPluginInfo['schemaVersion'];

        $this->schemaVersion ??= $schemaVersion;
    }

    /**
     * On install - insert a default calendar.
     */
    public function afterInstall(): void
    {
        $installed = null !== \Craft::$app->projectConfig->get('plugins.calendar', true);
        $configExists = null !== \Craft::$app->projectConfig->get('solspace.calendar', true);

        if ($installed || $configExists) {
            return;
        }

        $calendarsService = self::getInstance()->calendars;
        $siteIds = \Craft::$app->sites->getAllSiteIds();

        $defaultCalendar = CalendarModel::create();
        $defaultCalendar->name = 'Default';
        $defaultCalendar->handle = 'default';
        $defaultCalendar->description = 'The default calendar';
        $defaultCalendar->hasTitleField = true;
        $defaultCalendar->titleLabel = 'Title';
        $defaultCalendar->setFieldLayout($this->createDefaultCalendarFieldLayout());

        $siteSettings = [];
        foreach ($siteIds as $siteId) {
            $siteSetting = new CalendarSiteSettingsModel();
            $siteSetting->uid = StringHelper::UUID();
            $siteSetting->calendarId = $defaultCalendar->id;
            $siteSetting->siteId = $siteId;
            $siteSetting->enabledByDefault = true;

            $siteSettings[] = $siteSetting;
        }

        $defaultCalendar->setSiteSettings($siteSettings);

        $calendarsService->saveCalendar($defaultCalendar, false);
    }

    /**
     * @return Calendar|Plugin
     */
    public static function getInstance(): ?self
    {
        return parent::getInstance();
    }

    public static function controlPanelIcon(): string
    {
        $plugin = self::getInstance();
        if ($plugin?->isPro()) {
            $icon = $plugin->getSettings()->controlPanelIcon;
            if (preg_match(SettingsModel::CP_ICON_PATTERN, $icon) && Cp::iconSvg($icon)) {
                return $icon;
            }
        }

        return __DIR__.'/icon-mask.svg';
    }

    public function getCpNavItem(): ?array
    {
        $navItem = parent::getCpNavItem();
        $navItem['icon'] = self::controlPanelIcon();
        $navItem['subnav'] = include __DIR__.'/subnav.php';
        $settings = $this->settings->getSettingsModel();
        if (!\Craft::$app->getRequest()->getIsCpRequest()) {
            return $navItem;
        }

        $mode = $settings->getBookingNavBadge();
        $count = 0;
        if ('events-today' === $mode && $settings->isCpFeatureEnabled('events', $this->isPro())) {
            $siteId = SitesHelper::getCurrentCpSite()?->id;
            if ($siteId && \in_array($siteId, \Craft::$app->getSites()->getEditableSiteIds(), true)) {
                $calendarIds = array_keys($this->calendars->getAllAllowedCalendarTitles($siteId));
                if ($calendarIds) {
                    $today = new \DateTimeImmutable('today', new \DateTimeZone(\Craft::$app->getTimeZone()));
                    $count = $this->occurrences->countForDay($siteId, $calendarIds, $today);
                }
            }
        } elseif (\in_array($mode, ['requests', 'spam', 'both'], true) && $settings->isCpFeatureEnabled('bookings', $this->isPro())) {
            $calendarIds = array_keys($this->bookings->getManageableCalendars());
            $navItem['linkAttributes']['data']['booking-request-nav-badge'] = true;
            $count = $this->getBookingNavBadgeCount($calendarIds);
        }
        if ($count > 0) {
            $navItem['badgeCount'] = $count;
        }

        return $navItem;
    }

    public function getBookingNavBadgeCount(array $calendarIds, ?int $requestCount = null): int
    {
        $settings = $this->settings->getSettingsModel();
        if (!$calendarIds || !$settings->isCpFeatureEnabled('bookings', $this->isPro())) {
            return 0;
        }
        $mode = $settings->getBookingNavBadge();
        $pending = \in_array($mode, ['requests', 'both'], true)
            ? ($requestCount ?? (new RequestQueue($this->bookings))->count($calendarIds))
            : 0;
        $spam = \in_array($mode, ['spam', 'both'], true) ? (new BookingSpam())->count($calendarIds) : 0;

        return $pending + $spam;
    }

    public function setSettings(array $settings): void
    {
        parent::setSettings(SettingsModel::migrateDefaultView($settings));
    }

    protected function afterUninstall(): void
    {
        \Craft::$app->projectConfig->remove(self::CONFIG_PATH_ROOT);
        \Craft::$app->fields->deleteLayoutsByType(CalendarEvent::class);
        \Craft::$app->fields->deleteLayoutsByType(Booking::class);
    }

    protected function createSettingsModel(): ?Model
    {
        return new SettingsModel();
    }

    protected function settingsHtml(): ?string
    {
        return \Craft::$app->getView()->renderTemplate(
            'calendar/settings',
            [
                'settings' => $this->getSettings(),
            ]
        );
    }

    private function scheduleBookingRetention(): void
    {
        if ($this->isPro() && $this->getSettings()->getBookingRetentionDays() > 0) {
            BookingRetention::ensureScheduled();
        }
    }

    private function createDefaultCalendarFieldLayout(): FieldLayout
    {
        $layout = new FieldLayout();
        $layout->uid = StringHelper::UUID();
        $layout->type = CalendarEvent::class;

        $tab = new FieldLayoutTab();
        $tab->name = 'Content';
        $tab->uid = StringHelper::UUID();
        $tab->sortOrder = 1;
        $tab->setLayout($layout);
        $tab->setElements([]);

        $layout->setTabs([$tab]);

        return $layout;
    }

    private function initControllers(): void
    {
        if (!\Craft::$app->request->isConsoleRequest) {
            $this->controllerNamespace = 'Solspace\Calendar\Controllers';
        } else {
            $this->controllerNamespace = 'Solspace\Calendar\Console\Controllers';
        }
    }

    private function initServices(): void
    {
        $this->setComponents(
            [
                'calendars' => CalendarsService::class,
                'bookings' => BookingsService::class,
                'calendarSites' => CalendarSitesService::class,
                'clientAssets' => ClientAssetsService::class,
                'diagnostics' => DiagnosticsService::class,
                'events' => EventsService::class,
                'exceptions' => ExceptionsService::class,
                'occurrences' => OccurrencesService::class,
                'selectDates' => SelectDatesService::class,
                'series' => SeriesService::class,
                'settings' => SettingsService::class,
                'viewData' => ViewDataService::class,
                'solspaceAi' => SolspaceAiService::class,
                'eventGeneration' => EventGenerationService::class,
                'calendarGeneration' => CalendarGenerationService::class,
            ]
        );
    }

    private function initRoutes(): void
    {
        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            function (RegisterUrlRulesEvent $event) {
                $routes = include __DIR__.'/routes.php';
                $event->rules = array_merge($event->rules, $routes);
            }
        );

        \Craft::$app->view->registerTwigExtension(new CalendarGlobalExtension());
    }

    private function initTemplateVariables(): void
    {
        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            static function (Event $event) {
                $event->sender->set('calendar', CalendarVariable::class);
            }
        );
    }

    private function initWidgets(): void
    {
        if ($this->isPro()) {
            Event::on(
                Dashboard::class,
                Dashboard::EVENT_REGISTER_WIDGET_TYPES,
                static function (RegisterComponentTypesEvent $event) {
                    $event->types[] = AgendaWidget::class;
                    $event->types[] = EventWidget::class;
                    $event->types[] = MiniWidget::class;
                    $event->types[] = UpcomingEventsWidget::class;
                    $event->types[] = BookingRequestsWidget::class;
                    $event->types[] = TodaysBookingsWidget::class;
                    $event->types[] = UpcomingBookingsWidget::class;
                    $event->types[] = BookingAvailabilityWidget::class;
                    $event->types[] = RecentBookingActivityWidget::class;
                    $event->types[] = BookingOverviewWidget::class;
                }
            );
        }
    }

    private function initFieldTypes(): void
    {
        Event::on(
            Fields::class,
            Fields::EVENT_REGISTER_FIELD_TYPES,
            static function (RegisterComponentTypesEvent $event) {
                $event->types[] = EventFieldType::class;
                $event->types[] = CalendarFieldType::class;
            }
        );
    }

    private function initElementTypes(): void
    {
        Event::on(
            Elements::class,
            Elements::EVENT_REGISTER_ELEMENT_TYPES,
            static function (RegisterComponentTypesEvent $event) {
                $event->types[] = CalendarEvent::class;
                $event->types[] = Booking::class;
                $event->types[] = OccurrenceOverride::class;
            }
        );
    }

    private function initEventListeners(): void
    {
        Event::on(Sites::class, Sites::EVENT_AFTER_SAVE_SITE, [$this->events, 'addSiteHandler']);
        Event::on(Sites::class, Sites::EVENT_AFTER_SAVE_SITE, [$this->calendars, 'addSiteHandler']);
        Event::on(Elements::class, Elements::EVENT_BEFORE_DELETE_ELEMENT, [$this->events, 'transferUserEvents']);
    }

    private function initPermissions(): void
    {
        if (\Craft::Solo !== \Craft::$app->getEdition()) {
            Event::on(
                UserPermissions::class,
                UserPermissions::EVENT_REGISTER_PERMISSIONS,
                function (RegisterUserPermissionsEvent $event) {
                    $calendars = $this->calendars->getAllCalendars();

                    $calendarPermissions = [];
                    $bookingPermissions = [];
                    $granularBookings = [];
                    $bookingActions = [];
                    foreach (self::BOOKING_PERMISSIONS as $action => $permission) {
                        if ('view' !== $action) {
                            $bookingActions[$permission] = ['label' => self::t(self::BOOKING_PERMISSION_LABELS[$action])];
                        }
                    }
                    $readEventsPermissions = [];
                    $editEventsPermissions = [];
                    foreach ($calendars as $calendar) {
                        $suffix = ':'.$calendar->uid;
                        if ($calendar->getIsScheduling()) {
                            $bookingPermissions[self::PERMISSION_BOOKINGS_INDIVIDUAL.$suffix] = ['label' => $calendar->name];
                            $actions = [];
                            foreach ($bookingActions as $permission => $definition) {
                                $actions[$permission.$suffix] = $definition;
                            }
                            $granularBookings[self::PERMISSION_BOOKINGS_VIEW.$suffix] = ['label' => $calendar->name, 'nested' => $actions];
                        }

                        $calendarPermissions[self::PERMISSION_EDIT_CALENDARS_INDIVIDUAL.$suffix] = [
                            'label' => self::t('"{name}" calendar', ['name' => $calendar->name]),
                        ];
                        if ($calendar->getIsScheduling()) {
                            continue;
                        }
                        $readEventsPermissions[self::PERMISSION_EVENTS_READ_INDIVIDUAL.$suffix] = [
                            'label' => self::t('"{name}" calendar', ['name' => $calendar->name]),
                        ];
                        $editEventsPermissions[self::PERMISSION_EVENTS_FOR.$suffix] = [
                            'label' => self::t('"{name}" calendar', ['name' => $calendar->name]),
                        ];
                    }

                    $permissions = [
                        self::PERMISSION_BOOKINGS => ['label' => self::t('Manage All Bookings'), 'info' => self::t('Grants every booking action in all booking calendars, overriding calendar-specific and individual action permissions. Uncheck this to limit access.')],
                        self::PERMISSION_BOOKINGS_INDIVIDUAL => ['label' => self::t('Manage Bookings by Calendar'), 'info' => self::t('Grants every booking action in the selected calendars. Manage All Bookings overrides these selections. Uncheck these calendar grants to use individual action permissions.'), 'nested' => $bookingPermissions],
                        self::PERMISSION_BOOKINGS_ACCESS => ['label' => self::t('Access Bookings'), 'nested' => [
                            self::PERMISSION_BOOKINGS_VIEW => ['label' => self::t('View All Bookings'), 'info' => self::t('Grants view access to all booking calendars. Actions selected here apply to every calendar the user can view. To limit view access, leave this unchecked and use Booking Permissions by Calendar.'), 'nested' => $bookingActions],
                            self::PERMISSION_BOOKINGS_BY_CALENDAR => ['label' => self::t('Booking Permissions by Calendar'), 'info' => self::t('Grants view access and selected actions for specific calendars. These permissions add to global grants; they cannot restrict View All Bookings or actions granted there.'), 'nested' => $granularBookings],
                        ]],
                        self::PERMISSION_BOOKING_DATA => ['label' => self::t('Manage Booking Privacy Requests')],
                        self::PERMISSION_CALENDARS => [
                            'label' => self::t('Access Calendars'),
                            'info' => self::t('View the calendar configuration list. Choose the actions below to grant changes.'),
                            'nested' => [
                                self::PERMISSION_CREATE_CALENDARS => [
                                    'label' => self::t('Create New Calendars'),
                                    'info' => self::t('Duplicating a calendar also requires permission to manage that calendar.'),
                                ],
                                self::PERMISSION_DELETE_CALENDARS => [
                                    'label' => self::t('Delete Calendars'),
                                    'info' => self::t('Deleting a calendar also requires permission to manage that calendar.'),
                                ],
                                self::PERMISSION_EDIT_CALENDARS => [
                                    'label' => self::t('Manage All Calendars'),
                                    'info' => self::t('Edit every calendar and manage its ICS sharing. Leave this unchecked to limit management to selected calendars.'),
                                ],
                                self::PERMISSION_EDIT_CALENDARS_INDIVIDUAL => [
                                    'label' => self::t('Manage Calendars Individually'),
                                    'info' => self::t('Edit settings and manage ICS sharing for the selected calendars.'),
                                    'nested' => $calendarPermissions,
                                ],
                            ],
                        ],
                        self::PERMISSION_EVENTS => [
                            'label' => self::t('Access Events'),
                            'nested' => [
                                self::PERMISSION_EVENTS_READ => [
                                    'label' => self::t('Read All Events'),
                                    'info' => self::t("If you'd like to give users access to read events in all calendars, check off this checkbox. It will also override any selections in the 'Read Events by Calendar' settings. 'Manage' permissions will also override any 'Read' permissions."),
                                ],
                                self::PERMISSION_EVENTS_READ_INDIVIDUAL => [
                                    'label' => self::t('Read Events by Calendar'),
                                    'info' => self::t("If you'd like to give users access to read events in only some calendars, check off the ones here. These selections will be overridden by the 'Read All Events' checkbox. 'Manage' permissions will also override any 'Read' permissions."),
                                    'nested' => $readEventsPermissions,
                                ],
                                self::PERMISSION_EVENTS_FOR_ALL => [
                                    'label' => self::t('Manage All Events'),
                                    'info' => self::t("If you'd like to give users access to manage events in all calendars, check off this checkbox. It will also override any selections in the 'Manage Events by Calendar' settings. 'Manage' permissions will also override any 'Read' permissions."),
                                ],
                                self::PERMISSION_EVENTS_FOR => [
                                    'label' => self::t('Manage Events by Calendar'),
                                    'info' => self::t("If you'd like to give users access to manage events in only some calendars, check off the ones here. These selections will be overridden by the 'Manage All Events' checkbox. 'Manage' permissions will also override any 'Read' permissions."),
                                    'nested' => $editEventsPermissions,
                                ],
                            ],
                        ],
                        self::PERMISSION_SETTINGS => ['label' => self::t('Access Settings')],
                    ];

                    if ($this->isLite()) {
                        unset($permissions[self::PERMISSION_BOOKINGS], $permissions[self::PERMISSION_BOOKINGS_INDIVIDUAL], $permissions[self::PERMISSION_BOOKINGS_ACCESS], $permissions[self::PERMISSION_BOOKING_DATA]);
                    }

                    $event->permissions[] = [
                        'heading' => $this->name,
                        'permissions' => $permissions,
                    ];
                }
            );
        }
    }

    private function initBundles(): void
    {
        static $initialized;

        if (null === $initialized) {
            $classMap = ClassMapGenerator::createMap(__DIR__.'/Bundles');
            foreach ($classMap as $class => $path) {
                $reflectionClass = new \ReflectionClass($class);
                if (
                    $reflectionClass->implementsInterface(BundleInterface::class)
                    && !$reflectionClass->isAbstract()
                    && !$reflectionClass->isInterface()
                ) {
                    $reflectionClass->newInstance();
                }
            }

            $initialized = true;
        }
    }
}
