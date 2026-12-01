<?php

namespace Solspace\Calendar\Bundles\Mcp;

use craft\elements\User;
use craft\helpers\StringHelper;
use craft\mcp\attributes\RequiresAdmin;
use craft\mcp\attributes\RequiresPermission;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Helpers\PermissionHelper;
use Solspace\Calendar\Library\Scheduling\BookingNotifications;
use Solspace\Calendar\Models\BookingNotificationSettings;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\CalendarSiteSettingsModel;
use Solspace\Calendar\Models\SchedulingSettings;

final class CalendarTools
{
    private const HOURS_ITEM = [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['day', 'start', 'end'],
        'properties' => ['day' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 7], 'start' => ['type' => 'string'], 'end' => ['type' => 'string']],
    ];

    private const EXCEPTION_ITEM = [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['dateFrom', 'dateTo', 'type'],
        'properties' => [
            'dateFrom' => ['type' => 'string', 'format' => 'date'],
            'dateTo' => ['type' => 'string', 'format' => 'date'],
            'type' => ['enum' => ['closed', 'hours', 'block']],
            'start' => ['type' => 'string'],
            'end' => ['type' => 'string'],
        ],
    ];

    #[McpTool(name: 'calendar.sites.list', description: 'List editable Craft sites for Calendar operations.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function sites(): array
    {
        $user = Access::user();

        return ['sites' => array_values(array_map(static fn ($site) => [
            'handle' => $site->handle,
            'name' => $site->name,
            'language' => $site->language,
        ], Access::sites($user)))];
    }

    /** @param string $site Craft site handle from calendar.sites.list. */
    #[McpTool(name: 'calendar.calendars.list', description: 'List event calendars and scheduling resources available on a Craft site.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function calendars(string $site): array
    {
        $user = Access::user();
        $site = Access::site($user, $site);
        $plugin = Calendar::getInstance();
        $calendars = array_filter(
            $plugin->calendars->getAllCalendars(),
            static fn (CalendarModel $calendar): bool => Access::canViewCalendar($user, $site, $calendar),
        );

        return ['site' => $site->handle, 'calendars' => array_values(array_map(self::describe(...), $calendars))];
    }

    /** @param list<string> $additionalSites Other editable site handles to include. */
    #[McpTool(name: 'calendar.calendars.create', description: 'Create an event calendar or Calendar Pro scheduling resource with default settings on the chosen Craft sites. Requires calendar creation permission and an environment that allows Project Config changes.', annotations: new ToolAnnotations(destructiveHint: false))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function create(
        string $site,
        string $name,
        string $handle,
        #[Schema(enum: [CalendarModel::TYPE_EVENTS, CalendarModel::TYPE_BOOKING])]
        string $type = CalendarModel::TYPE_EVENTS,
        #[Schema(items: ['type' => 'string'])]
        array $additionalSites = [],
    ): array {
        $user = Access::user();
        self::requireConfigChanges();
        if (!PermissionHelper::userHasPermission($user, Calendar::PERMISSION_CREATE_CALENDARS)) {
            throw new ToolCallException('You do not have permission to create calendars.');
        }

        $plugin = Calendar::getInstance();
        $settings = $plugin->settings->getSettingsModel();
        if (!\in_array($type, [CalendarModel::TYPE_EVENTS, CalendarModel::TYPE_BOOKING], true)
            || !$settings->isCpFeatureEnabled(CalendarModel::TYPE_BOOKING === $type ? 'bookings' : 'events', $plugin->isPro())) {
            throw new ToolCallException('This calendar type is unavailable in this installation.');
        }

        $calendar = CalendarModel::create($settings->getBookingDefaults());
        $calendar->type = $type;
        $calendar->name = trim($name);
        $calendar->handle = trim($handle);
        $calendar->allowRepeatingEvents = CalendarModel::TYPE_EVENTS === $type && $plugin->isPro();
        $siteSettings = [];
        foreach (array_unique([$site, ...$additionalSites]) as $handle) {
            if (!\is_string($handle)) {
                throw new ToolCallException('Provide editable Craft site handles.');
            }
            $site = Access::site($user, $handle);
            $siteSettings[] = new CalendarSiteSettingsModel(['siteId' => $site->id, 'uid' => StringHelper::UUID()]);
        }
        $calendar->setSiteSettings($siteSettings);

        if (!$calendar->getIsScheduling()) {
            $layout = new FieldLayout(['type' => Event::class, 'uid' => StringHelper::UUID()]);
            $tab = new FieldLayoutTab(['name' => 'Content', 'uid' => StringHelper::UUID()]);
            $tab->setLayout($layout);
            $layout->setTabs([$tab]);
            $calendar->setFieldLayout($layout);
        }
        self::save($calendar);

        return ['calendar' => self::describe($calendar)];
    }

    #[McpTool(name: 'calendar.resources.get-rules', description: 'Inspect the scheduling resource’s timezone, booking rules, weekly hours, and dated exceptions.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function resourceRules(string $site, string $calendar): array
    {
        $user = Access::user();
        $site = Access::site($user, $site);
        $resource = Calendar::getInstance()->calendars->getCalendarByHandle($calendar);
        if (!$resource?->getIsScheduling() || !Calendar::getInstance()->isPro() || !$resource->getSiteSettingsForSite($site->id)
            || (!self::canManage($resource, $user) && !Access::canViewCalendar($user, $site, $resource))) {
            throw new ToolCallException('Scheduling resource is unavailable for this site and account.');
        }

        return ['calendar' => $resource->handle, 'rules' => self::describeRules($resource->getSchedulingSettings())];
    }

    /**
     * @param null|list<array{day:int,start:string,end:string}>                                     $hours      All weekly periods. Days run Monday 1 through Sunday 7. Times use HH:MM. An empty array closes all weekly periods.
     * @param null|list<array{dateFrom:string,dateTo:string,type:string,start?:string,end?:string}> $exceptions All date exceptions. Use inclusive YYYY-MM-DD dates and closed, hours, or block. Omit times for closed dates.
     */
    #[McpTool(name: 'calendar.resources.change-rules', description: 'Preview and update a scheduling resource’s weekly opening periods and dated exceptions. Each provided list replaces that entire list. Repeat the proposal with its confirmation token to save to Project Config.')]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function changeRules(
        string $site,
        string $calendar,
        #[Schema(maxItems: 100, items: self::HOURS_ITEM)]
        ?array $hours = null,
        #[Schema(maxItems: 100, items: self::EXCEPTION_ITEM)]
        ?array $exceptions = null,
        ?string $confirmationToken = null,
    ): array {
        $user = Access::user();
        $site = Access::site($user, $site);
        self::requireConfigChanges();
        if (null === $hours && null === $exceptions) {
            throw new ToolCallException('Provide weekly hours or dated exceptions to replace.');
        }

        $mutex = \Craft::$app->getMutex();
        $lock = 'calendar-mcp-rules-'.hash('sha256', strtolower($calendar));
        if (!$mutex->acquire($lock, 0)) {
            throw new ToolCallException('This scheduling resource is being updated. Try again.');
        }

        try {
            $resource = Calendar::getInstance()->calendars->getCalendarByHandle($calendar);
            if (!$resource?->getIsScheduling() || !Calendar::getInstance()->isPro() || !$resource->getSiteSettingsForSite($site->id) || !self::canManage($resource, $user)) {
                throw new ToolCallException('You do not have permission to manage this scheduling resource.');
            }
            Access::requireAllSites($user, $resource);
            $settings = $resource->getSchedulingSettings();
            $before = $settings->toArray();
            $settings->hours = self::ruleRows($hours, ['day', 'start', 'end']) ?? $settings->hours;
            $settings->exceptions = self::ruleRows($exceptions, ['dateFrom', 'dateTo', 'type', 'start', 'end']) ?? $settings->exceptions;
            if (!$settings->validate()) {
                throw new ToolCallException(implode(' ', $settings->getFirstErrors()));
            }
            $resource->scheduling = $settings->toArray();
            $preview = ['calendar' => $resource->handle, 'before' => array_diff_key($before, ['notificationEmail' => true]), 'after' => self::describeRules($settings)];

            return Review::run('resource-rules', [$resource->uid, $site->id, $before, $resource->scheduling], $preview, $confirmationToken, static function () use ($resource, $settings): array {
                self::save($resource);

                return ['calendar' => $resource->handle, 'rules' => self::describeRules($settings)];
            });
        } finally {
            $mutex->release($lock);
        }
    }

    #[McpTool(name: 'calendar.bookings.preview-notification', description: 'Render the saved booking notification for an audience and status using sample data. This does not send email.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    #[RequiresAdmin]
    public function previewNotification(
        #[Schema(enum: BookingNotificationSettings::AUDIENCES)]
        string $audience,
        #[Schema(enum: [Booking::REQUESTED, Booking::CONFIRMED, Booking::DECLINED, Booking::CANCELLED])]
        string $status = Booking::REQUESTED,
    ): array {
        $user = Access::user();
        self::requireConfigChanges();
        if (!$user->admin || !Calendar::getInstance()->isPro()) {
            throw new ToolCallException('Booking notification previews require an administrator and Calendar Pro.');
        }
        if (!\in_array($audience, BookingNotificationSettings::AUDIENCES, true) || !isset(Booking::statusOptions()[$status])) {
            throw new ToolCallException('Choose a valid notification audience and booking status.');
        }
        $settings = BookingNotificationSettings::fromProjectConfig();

        try {
            $message = BookingNotifications::render($settings->getTemplates()[$audience], BookingNotifications::sampleVariables($audience, $status));
        } catch (\Throwable) {
            throw new ToolCallException('Could not render the saved notification. Check its Twig template in the control panel.');
        }

        return ['audience' => $audience, 'status' => $status, 'subject' => $message['subject'], 'html' => $message['htmlBody']];
    }

    private static function describe(CalendarModel $calendar): array
    {
        return [
            'handle' => $calendar->handle,
            'name' => $calendar->name,
            'type' => $calendar->type,
            'hasTitleField' => $calendar->getIsScheduling() ? null : (bool) $calendar->hasTitleField,
            'allowsRepeatingEvents' => !$calendar->getIsScheduling() && Calendar::getInstance()->isPro() && $calendar->allowRepeatingEvents,
            'timezone' => $calendar->getIsScheduling() ? $calendar->getSchedulingSettings()->timezone : null,
        ];
    }

    private static function requireConfigChanges(): void
    {
        if (!\Craft::$app->getConfig()->getGeneral()->allowAdminChanges) {
            throw new ToolCallException('Administrative changes are disallowed in this environment.');
        }
    }

    private static function canManage(CalendarModel $calendar, User $user): bool
    {
        return PermissionHelper::userHasPermission($user, Calendar::PERMISSION_EDIT_CALENDARS)
            || PermissionHelper::userHasPermission($user, Calendar::PERMISSION_EDIT_CALENDARS_INDIVIDUAL.':'.$calendar->uid);
    }

    private static function ruleRows(?array $rows, array $keys): ?array
    {
        if (null === $rows) {
            return null;
        }
        if (!array_is_list($rows) || \count($rows) > 100) {
            throw new ToolCallException('Provide a list of up to 100 periods or exceptions.');
        }
        foreach ($rows as $row) {
            if (!\is_array($row) || array_diff(array_keys($row), $keys)) {
                throw new ToolCallException('A period or exception has unsupported fields.');
            }
            foreach ($row as $key => $value) {
                if ('day' === $key ? !\is_int($value) : !\is_string($value)) {
                    throw new ToolCallException('Use an integer weekday and string values for dates, times, and exception types.');
                }
            }
        }

        return $rows;
    }

    private static function describeRules(SchedulingSettings $settings): array
    {
        return array_diff_key($settings->toArray(), ['notificationEmail' => true]);
    }

    private static function save(CalendarModel $calendar): void
    {
        $service = Calendar::getInstance()->calendars;
        if (!$service->saveCalendar($calendar)) {
            throw new ToolCallException(implode(' ', $calendar->getFirstErrors()) ?: 'The calendar could not be saved.');
        }
        $service->clearCaches();
    }
}
