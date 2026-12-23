<?php

namespace Solspace\Calendar\Controllers;

use craft\db\Query;
use craft\fieldlayoutelements\TitleField;
use craft\helpers\Cp;
use craft\helpers\DateTimeHelper;
use craft\helpers\Queue;
use craft\helpers\StringHelper as CraftStringHelper;
use craft\helpers\UrlHelper;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use craft\queue\jobs\UpdateElementSlugsAndUris;
use craft\records\Field;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Library\Helpers\PermissionHelper;
use Solspace\Calendar\Library\Helpers\SitesHelper;
use Solspace\Calendar\Library\Helpers\StringHelper as FreeformStringHelper;
use Solspace\Calendar\Library\Scheduling\Availability;
use Solspace\Calendar\Library\Scheduling\TimeInput;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\CalendarSiteSettingsModel;
use Solspace\Calendar\Models\SchedulingSettings;
use Solspace\Calendar\Records\CalendarRecord;
use Solspace\Calendar\Resources\Bundles\CalendarIndexBundle;
use yii\base\InvalidConfigException;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class CalendarsController extends BaseController
{
    private bool $isCraft5 = true;

    /**
     * @throws ForbiddenHttpException
     */
    public function init(): void
    {
        if (!PermissionHelper::canAccessCalendars()) {
            PermissionHelper::requirePermission(Calendar::PERMISSION_CALENDARS);
        }

        if (
            version_compare(\Craft::$app->getVersion(), '3.1', '>=')
            && !\Craft::$app->getConfig()->getGeneral()->allowAdminChanges
        ) {
            throw new ForbiddenHttpException(Calendar::t('Administrative changes are disallowed in this environment.'));
        }

        $this->isCraft5 = version_compare(\Craft::$app->getVersion(), '5.0.0', '>=');

        parent::init();
    }

    public function actionCalendarsIndex(): Response
    {
        \Craft::$app->view->registerAssetBundle(CalendarIndexBundle::class);

        $plugin = Calendar::getInstance();
        $calendarType = \Craft::$app->request->getQueryParam('type', 'all');
        if (!\in_array($calendarType, ['all', CalendarModel::TYPE_EVENTS, CalendarModel::TYPE_BOOKING], true)) {
            $calendarType = 'all';
        }
        $calendars = $this->getCalendarService()->getAllCalendars();
        if ($plugin->isLite()) {
            $calendars = array_filter($calendars, static fn (CalendarModel $calendar) => !$calendar->getIsScheduling());
            $calendarType = 'all';
        }
        if ('all' !== $calendarType) {
            $calendars = array_filter($calendars, static fn (CalendarModel $calendar) => $calendar->type === $calendarType);
        }
        $sort = \Craft::$app->request->getQueryParam('sort', 'name-asc');
        if (!\is_string($sort) || !preg_match('/^(name|type|handle|description|sharing)-(asc|desc)$/D', $sort)) {
            $sort = 'name-asc';
        }
        $calendars = $this->sortCalendars($calendars, $sort);
        $manageableCalendars = array_filter($calendars, PermissionHelper::canManageCalendar(...));

        $crumbs = [
            [
                'label' => Calendar::t($plugin->name),
                'url' => UrlHelper::cpUrl('calendar'),
            ],
            [
                'label' => Calendar::t('Calendars'),
                'url' => UrlHelper::cpUrl('calendar/calendars'),
                'current' => true,
            ],
        ];

        return $this->renderTemplate(
            'calendar/calendars',
            [
                'isCraft5' => $this->isCraft5,
                'crumbs' => $crumbs,
                'calendars' => $calendars,
                'manageableCalendars' => $manageableCalendars,
                'canCreateCalendars' => PermissionHelper::checkPermission(Calendar::PERMISSION_CREATE_CALENDARS),
                'canDeleteCalendars' => PermissionHelper::checkPermission(Calendar::PERMISSION_DELETE_CALENDARS),
                'calendarType' => $calendarType,
                'sort' => $sort,
                'isSolspaceAiConnected' => $plugin->isPro() && $plugin->solspaceAi->isConnected(),
            ]
        );
    }

    /**
     * @throws ForbiddenHttpException
     */
    public function actionCreateCalendar(): Response
    {
        PermissionHelper::requirePermission(Calendar::PERMISSION_CREATE_CALENDARS);

        $settings = $this->getSettingsService()->getSettingsModel();
        $calendar = CalendarModel::create($settings->getBookingDefaults());
        if (!$settings->isCpFeatureEnabled('events', Calendar::getInstance()->isPro())) {
            $calendar->type = CalendarModel::TYPE_BOOKING;
        }

        $layout = new FieldLayout();
        $layout->type = Event::class;
        $calendar->setFieldLayout($layout);

        return $this->renderEditTemplate($calendar, Calendar::t('Create a new calendar'));
    }

    /**
     * @throws HttpException
     */
    public function actionEditCalendar(string $handle): Response
    {
        $calendar = $this->getCalendarService()->getCalendarByHandle($handle);
        if (!$calendar) {
            throw new HttpException(
                404,
                Calendar::t('Calendar with a handle "{handle}" could not be found', ['handle' => $handle])
            );
        }

        PermissionHelper::requireCalendarEditPermissions($calendar);
        if ($calendar->getIsScheduling()) {
            Calendar::getInstance()->requirePro();
        }

        return $this->renderEditTemplate($calendar, $calendar->name);
    }

    public function actionDuplicate(): Response
    {
        $this->requirePostRequest();

        $id = \Craft::$app->request->post('id');
        $calendar = $this->getCalendarService()->getCalendarById($id);

        if (!$calendar) {
            return $this->asFailure(Calendar::t('Could not find calendar'));
        }

        PermissionHelper::requirePermission(Calendar::PERMISSION_CREATE_CALENDARS);
        PermissionHelper::requireCalendarEditPermissions($calendar);
        if (!PermissionHelper::canWriteEventSites($calendar)) {
            throw new ForbiddenHttpException();
        }
        if ($calendar->getIsScheduling()) {
            Calendar::getInstance()->requirePro();
        }

        $data = $calendar->toArray();
        unset($data['id'], $data['uid'], $data['icsHash']);

        $clone = new CalendarModel($data);

        $oldLayout = $calendar->getFieldLayout();
        if ($oldLayout) {
            $layoutData = $oldLayout->toArray();
            unset($layoutData['id'], $layoutData['uid']);

            $newLayout = new FieldLayout($layoutData);
            $newLayout->uid = CraftStringHelper::UUID();

            $newLayoutTabs = [];

            $oldLayoutTabs = $oldLayout->getTabs();

            foreach ($oldLayoutTabs as $oldLayoutTab) {
                $newElements = [];
                foreach ($oldLayoutTab->getElements() as $oldElement) {
                    unset($oldElement['uid']);

                    $oldElement->uid = CraftStringHelper::UUID();
                    $newElements[] = $oldElement;
                }

                $newLayoutTab = new FieldLayoutTab();
                $newLayoutTab->uid = CraftStringHelper::UUID();
                $newLayoutTab->name = $oldLayoutTab->name;
                $newLayoutTab->sortOrder = $oldLayoutTab->sortOrder;
                $newLayoutTab->setLayout($newLayout);
                $newLayoutTab->setElements($newElements);

                $newLayoutTabs[] = $newLayoutTab;
            }

            $newLayout->setTabs($newLayoutTabs);

            $clone->setFieldLayout($newLayout);
        }

        $clonedSiteSettings = [];
        foreach ($calendar->getSiteSettings() as $siteSetting) {
            $clonedSiteSetting = new CalendarSiteSettingsModel($siteSetting->toArray());
            $clonedSiteSetting->uid = CraftStringHelper::UUID();

            $clonedSiteSettings[] = $clonedSiteSetting;
        }
        $clone->setSiteSettings($clonedSiteSettings);

        $handles = (new Query())
            ->select('handle')
            ->from(CalendarRecord::TABLE)
            ->column()
        ;

        $iterator = 0;
        foreach ($handles as $handle) {
            if (preg_match('/^(.*)(\d+)$/', $handle, $matches)) {
                $iterator = max($iterator, (int) $matches[2]);
            }
        }

        ++$iterator;

        $clone->name = preg_replace('/^(.*) \d+$/', '$1', $clone->name).' '.$iterator;
        $clone->handle = preg_replace('/^(.*)\d+$/', '$1', $clone->handle).$iterator;

        if ($this->getCalendarService()->saveCalendar($clone)) {
            return $this->asJson(['success' => true]);
        }

        return $this->asFailure(FreeformStringHelper::implodeRecursively('. ', $clone->getErrorSummary(true)));
    }

    /**
     * Saves a calendar.
     *
     * @throws \Throwable
     * @throws BadRequestHttpException
     * @throws ForbiddenHttpException
     */
    public function actionSaveCalendar(): Response
    {
        $this->requirePostRequest();
        $request = \Craft::$app->request;

        $postedCalendarId = $request->post('calendarId');
        if (null !== $postedCalendarId && '' !== $postedCalendarId) {
            $postedCalendarId = filter_var($postedCalendarId, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (false === $postedCalendarId) {
                throw new BadRequestHttpException(Calendar::t('Calendar ID is invalid'));
            }
            $calendar = $this->getCalendarService()->getCalendarById($postedCalendarId);
            if (!$calendar) {
                throw new NotFoundHttpException(Calendar::t('Calendar with ID "{id}" could not be found', ['id' => $postedCalendarId]));
            }
            PermissionHelper::requireCalendarEditPermissions($calendar);
            if ($calendar->getIsScheduling()) {
                Calendar::getInstance()->requirePro();
            }
        } else {
            PermissionHelper::requirePermission(Calendar::PERMISSION_CREATE_CALENDARS);
            $calendar = CalendarModel::create($this->getSettingsService()->getSettingsModel()->getBookingDefaults());
            $calendar->uid = CraftStringHelper::UUID();
        }

        $canConfigureTemplates = PermissionHelper::isAdmin();
        $type = (string) $request->getBodyParam('type', $calendar->type);
        if (CalendarModel::TYPE_BOOKING === $type) {
            Calendar::getInstance()->requirePro();
        }
        $calendar->name = $request->post('name');
        $calendar->type = $type;
        if ($calendar->getIsScheduling()) {
            $data = (array) $request->getBodyParam('scheduling', []);
            $settings = $calendar->getSchedulingSettings();
            $settings->timezone = (string) ($data['timezone'] ?? $settings->timezone);
            foreach (['duration', 'increment', 'buffer', 'minimumNotice', 'maximumAdvance', 'cancellationNotice', 'reschedulingNotice'] as $key) {
                $number = filter_var($data[$key] ?? $settings->{$key}, \FILTER_VALIDATE_INT);
                if (false === $number) {
                    throw new BadRequestHttpException(Calendar::t('Booking rules must use whole numbers.'));
                }
                $settings->{$key} = $number;
            }
            foreach (['allowOverlap', 'allowGuests', 'requireApproval', 'allowCustomerCancellation', 'allowCustomerRescheduling'] as $key) {
                $settings->{$key} = \array_key_exists($key, $data) ? !empty($data[$key]) : $settings->{$key};
            }
            $settings->bookingManagementPath = trim((string) ($data['bookingManagementPath'] ?? $settings->bookingManagementPath));
            $settings->active = \array_key_exists('active', $data) ? !empty($data['active']) : $calendar->getSchedulingSettings()->active;
            foreach (['availableFrom', 'availableUntil'] as $key) {
                $value = $data[$key] ?? null;
                if (\is_array($value)) {
                    if (empty($value['date'])) {
                        $value = null;
                    } else {
                        try {
                            $value = DateTimeHelper::toDateTime($value, true)?->format('Y-m-d') ?? 'invalid';
                        } catch (\Throwable) {
                            $value = 'invalid';
                        }
                    }
                }
                $settings->{$key} = null === $value || '' === $value ? null : (\is_string($value) ? trim($value) : 'invalid');
            }
            $settings->notificationEmail = SchedulingSettings::normalizeNotificationEmail($data['notificationEmail'] ?? $settings->notificationEmail);
            $settings->hours = array_values((array) (($data['hours'] ?? $settings->hours) ?: []));
            $settings->exceptions = array_values((array) (($data['exceptions'] ?? $settings->exceptions) ?: []));
            foreach (['hours', 'exceptions'] as $group) {
                foreach ($settings->{$group} as &$row) {
                    if (!\is_array($row)) {
                        continue;
                    }
                    foreach (['start' => 'H:i', 'end' => 'H:i', 'dateFrom' => 'Y-m-d', 'dateTo' => 'Y-m-d'] as $key => $format) {
                        if (isset($row[$key]) && \is_array($row[$key])) {
                            try {
                                if ('H:i' === $format) {
                                    $row[$key] = TimeInput::normalize($row[$key]);
                                } else {
                                    $parsed = DateTimeHelper::toDateTime($row[$key], true);
                                    $row[$key] = $parsed ? $parsed->format($format) : '';
                                }
                            } catch (\Throwable) {
                                $row[$key] = '';
                            }
                        }
                    }
                }
                unset($row);
            }

            $calendar->scheduling = $settings->toArray();
        }
        $calendar->handle = $request->post('handle');
        $calendar->description = $request->post('description');
        $calendar->color = $request->post('color');
        $calendar->color = preg_replace('/^([a-z0-9]{6})$/i', '#$1', $calendar->color);
        $calendar->descriptionFieldHandle = $request->post('descriptionFieldHandle');
        $calendar->locationFieldHandle = $request->post('locationFieldHandle');
        $calendar->titleLabel = $request->post('titleLabel', $calendar->titleLabel);
        if ($calendar->getIsScheduling() && !$calendar->titleLabel) {
            $calendar->titleLabel = 'Title';
        }
        if ($canConfigureTemplates) {
            $calendar->titleFormat = $request->post('titleFormat');
            $calendar->hasTitleField = (bool) $request->post('hasTitleField');
            $calendar->titleTranslationMethod = $request->post('titleTranslationMethod');
            $calendar->titleTranslationKeyFormat = $request->post('titleTranslationKeyFormat');
        }
        if ($calendar->getIsScheduling()) {
            $calendar->hasTitleField = true;
        }
        $calendar->icsTimezone = $request->post('icsTimezone');
        $calendar->allowRepeatingEvents = !$calendar->getIsScheduling() && (bool) $request->post('allowRepeatingEvents');

        $fieldLayout = $calendar->getFieldLayout();
        if ($canConfigureTemplates) {
            $replacement = \Craft::$app->getFields()->assembleLayoutFromPost();
            $replacement->id = $fieldLayout?->id;
            $replacement->uid = $fieldLayout?->uid ?? CraftStringHelper::UUID();
            $replacement->type = Event::class;
            $calendar->setFieldLayout($replacement);
            $fieldLayout = $replacement;
        } elseif (!$calendar->id && !$calendar->getIsScheduling()) {
            $fieldLayout = new FieldLayout(['type' => Event::class, 'uid' => CraftStringHelper::UUID()]);
            $tab = new FieldLayoutTab(['name' => Calendar::t('Content'), 'uid' => CraftStringHelper::UUID()]);
            $tab->setLayout($fieldLayout);
            $tab->setElements([new TitleField(['uid' => CraftStringHelper::UUID()])]);
            $fieldLayout->setTabs([$tab]);
            $calendar->setFieldLayout($fieldLayout);
        }

        if ($fieldLayout) {
            $fieldHandles = [];

            /** @var Field $field */
            foreach ($fieldLayout->getCustomFields() as $field) {
                $fieldHandles[] = $field->handle;
            }

            $descriptionFieldHandle = $calendar->descriptionFieldHandle;
            $locationFieldHandle = $calendar->locationFieldHandle;

            if ($descriptionFieldHandle && !\in_array($descriptionFieldHandle, $fieldHandles, true)) {
                $calendar->descriptionFieldHandle = null;
            }

            if ($locationFieldHandle && !\in_array($locationFieldHandle, $fieldHandles, true)) {
                $calendar->locationFieldHandle = null;
            }
        }

        // Set site settings
        $previousSiteSettings = $this->getCalendarSitesService()->getSiteSettingsForCalendar($calendar);
        $newSiteSettings = [];
        $hasUriFormatChanges = false;
        foreach (\Craft::$app->getSites()->getAllSites($canConfigureTemplates ? null : true) as $site) {
            $existingSettings = $previousSiteSettings[$site->id] ?? null;
            $postedSettings = $request->getBodyParam('sites.'.$site->handle);
            if (!$canConfigureTemplates && \Craft::$app->getIsMultiSite()
                && (null === $postedSettings || !\Craft::$app->getUser()->checkPermission('editSite:'.$site->uid))
            ) {
                if ($existingSettings) {
                    $newSiteSettings[] = $existingSettings;
                }

                continue;
            }
            $postedSettings ??= [];

            // Skip disabled sites if this is a multi-site install
            if (empty($postedSettings['enabled']) && \Craft::$app->getIsMultiSite()) {
                continue;
            }

            if ($existingSettings) {
                $siteSettings = $existingSettings;
            } else {
                $siteSettings = new CalendarSiteSettingsModel();
                $siteSettings->uid = CraftStringHelper::UUID();
                $siteSettings->calendarId = $calendar->id;
                $siteSettings->siteId = $site->id;
            }
            if ($canConfigureTemplates) {
                $uriFormat = ($postedSettings['uriFormat'] ?? '') ?: null;
                $hasUriFormatChanges = $hasUriFormatChanges || $uriFormat !== $siteSettings->uriFormat;
                $siteSettings->hasUrls = null !== $uriFormat;
                $siteSettings->uriFormat = $uriFormat;
                $siteSettings->template = $siteSettings->hasUrls ? ($postedSettings['template'] ?? null) : null;
            }
            $siteSettings->enabledByDefault = (bool) ($postedSettings['enabledByDefault'] ?? false);

            $newSiteSettings[] = $siteSettings;
        }

        $calendar->setSiteSettings($newSiteSettings);

        // Save it
        if ($this->getCalendarService()->saveCalendar($calendar)) {
            if ($hasUriFormatChanges) {
                $events = Calendar::getInstance()->events->getEventQuery([
                    'calendarId' => $calendar->id,
                ])->all();

                foreach ($events as $event) {
                    Queue::push(new UpdateElementSlugsAndUris([
                        'elementId' => $event->id,
                        'elementType' => $event::class,
                        'updateDescendants' => false,
                    ]));
                }
            }

            \Craft::$app->session->setNotice(Calendar::t('Calendar saved.'));

            return $this->redirectToPostedUrl($calendar);
        }

        \Craft::$app->session->setError(Calendar::t('Couldn’t save calendar.'));

        return $this->renderEditTemplate($calendar, $calendar->name);
    }

    /**
     * Enables the ICS hash for a given calendar
     * Returns the subscription URL via ajax response.
     *
     * @throws \Throwable
     * @throws BadRequestHttpException
     * @throws ForbiddenHttpException
     */
    public function actionEnableIcsSharing(): Response
    {
        $this->requireCpRequest();
        Calendar::getInstance()->requirePro();

        $this->requirePostRequest();

        $calendarId = \Craft::$app->request->post('calendar_id');

        $calendar = $this->getCalendarService()->getCalendarById($calendarId);

        if (!$calendar) {
            return $this->asFailure(Calendar::t('No calendar exists with the ID "{id}"', ['id' => $calendarId]));
        }

        PermissionHelper::requireCalendarEditPermissions($calendar);

        if ($calendar->getIsScheduling()) {
            return $this->asFailure(Calendar::t('ICS feeds are available for Events calendars.'));
        }

        $newShare = null === $calendar->icsHash;
        if ($newShare) {
            $calendar->regenerateIcsHash();
        }

        $feedUrl = $calendar->getIcsUrl();
        if (null === $feedUrl) {
            throw new ForbiddenHttpException();
        }
        if ($newShare && !$this->getCalendarService()->saveCalendar($calendar)) {
            return $this->asFailure(Calendar::t('Couldn’t update the ICS feed.'));
        }

        return $this->asJson(['feedUrl' => $feedUrl]);
    }

    /**
     * Disables the ICS hash for a given calendar
     * Returns the "success: true" via ajax response.
     *
     * @throws \Throwable
     * @throws BadRequestHttpException
     * @throws ForbiddenHttpException
     */
    public function actionDisableIcsSharing(): Response
    {
        $this->requireCpRequest();
        Calendar::getInstance()->requirePro();

        $this->requirePostRequest();

        $calendarId = \Craft::$app->request->post('calendar_id');

        $calendar = $this->getCalendarService()->getCalendarById($calendarId);

        if (!$calendar) {
            return $this->asFailure(Calendar::t('No calendar exists with the ID "{id}"', ['id' => $calendarId]));
        }

        PermissionHelper::requireCalendarEditPermissions($calendar);

        if (null !== $calendar->icsHash) {
            $calendar->icsHash = null;
            if (!$this->getCalendarService()->saveCalendar($calendar)) {
                return $this->asFailure(Calendar::t('Couldn’t update the ICS feed.'));
            }
        }

        return $this->asJson(['success' => true]);
    }

    /**
     * @throws \Throwable
     * @throws BadRequestHttpException
     * @throws ForbiddenHttpException
     */
    public function actionDelete(): Response
    {
        $this->requirePostRequest();

        $calendarId = \Craft::$app->request->post('id');
        $calendar = $this->getCalendarService()->getCalendarById($calendarId);

        if (!$calendar) {
            return $this->asJson(['success' => false]);
        }

        PermissionHelper::requirePermission(Calendar::PERMISSION_DELETE_CALENDARS);
        PermissionHelper::requireCalendarEditPermissions($calendar);
        if (!PermissionHelper::canWriteEventSites($calendar)) {
            throw new ForbiddenHttpException();
        }
        if ($calendar->getIsScheduling()) {
            Calendar::getInstance()->requirePro();
        }

        if ($this->getCalendarService()->deleteCalendarById($calendarId)) {
            return $this->asJson(['success' => true]);
        }

        return $this->asJson(['success' => false]);
    }

    private function sortCalendars(array $calendars, string $sort): array
    {
        [$field, $direction] = explode('-', $sort);
        $types = CalendarModel::typeOptions();
        $value = static fn (CalendarModel $calendar) => match ($field) {
            'type' => $types[$calendar->type],
            'sharing' => !$calendar->getIsScheduling() && $calendar->icsHash ? '1' : '0',
            default => (string) $calendar->{$field},
        };
        uasort($calendars, static function (CalendarModel $first, CalendarModel $second) use ($value, $direction) {
            $comparison = strnatcasecmp($value($first), $value($second));
            if ($comparison) {
                return 'desc' === $direction ? -$comparison : $comparison;
            }

            return strnatcasecmp($first->name, $second->name) ?: $first->id <=> $second->id;
        });

        return $calendars;
    }

    /**
     * @throws InvalidConfigException
     */
    private function renderEditTemplate(CalendarModel $calendar, string $title): Response
    {
        $calendarTypeLocked = $calendar->id && $this->getCalendarService()->hasCalendarContent($calendar->id);
        if ($calendarTypeLocked) {
            // A rejected type change must still display the persisted type and its settings.
            $calendar->type = (string) (new Query())->select('type')->from(CalendarRecord::TABLE)->where(['id' => $calendar->id])->scalar();
        }

        $fieldLayout = $calendar->getFieldLayout();

        if (!$fieldLayout) {
            $fieldLayout = new FieldLayout();
            $calendar->setFieldLayout($fieldLayout);
        }

        if (!$fieldLayout->type || !class_exists($fieldLayout->type)) {
            $fieldLayout->type = Event::class;
        }

        $customFields = \Craft::$app->fields->getAllFields();
        $customFieldData = [];

        /** @var Field $field */
        foreach ($customFields as $field) {
            $customFieldData[$field->id] = [
                'handle' => $field->handle,
                'name' => $field->name,
            ];
        }

        $site = SitesHelper::getCurrentCpSite();
        $sites = SitesHelper::getEditableSites();

        $crumbs = [];

        if ($this->isCraft5 && $site && \Craft::$app->getIsMultiSite()) {
            $crumbs[] = [
                'id' => 'site-crumb',
                'icon' => Cp::earthIcon(),
                'label' => \Craft::t('site', $site->name),
                'menu' => [
                    'label' => \Craft::t('site', 'Select site'),
                    'items' => Cp::siteMenuItems($sites, $site),
                ],
            ];
        }

        $crumbs[] = [
            'label' => Calendar::t(Calendar::getInstance()->name),
            'url' => UrlHelper::cpUrl('calendar'),
        ];

        $crumbs[] = [
            'label' => Calendar::t('Calendars'),
            'url' => UrlHelper::cpUrl('calendar/calendars'),
        ];

        if ($calendar->name === $title) {
            $crumbs[] = [
                'label' => Calendar::t($calendar->name),
                'url' => UrlHelper::cpUrl('calendar/calendars/'.$calendar->handle),
                'current' => true,
            ];
        } else {
            $crumbs[] = [
                'label' => Calendar::t('Create a new calendar'),
                'url' => UrlHelper::cpUrl('calendar/calendars/new'),
                'current' => true,
            ];
        }

        $scheduling = $calendar->getSchedulingSettings();
        $schedulingDates = [];
        foreach (['availableFrom', 'availableUntil'] as $key) {
            $schedulingDates[$key] = Availability::validDate($scheduling->{$key}) ? new \DateTimeImmutable($scheduling->{$key}, new \DateTimeZone($scheduling->timezone)) : null;
        }
        $hours = $scheduling->getHoursForDisplay();
        $exceptions = $scheduling->exceptions;
        $zone = new \DateTimeZone(\Craft::$app->getTimeZone());
        foreach ([&$hours, &$exceptions] as &$rows) {
            foreach ($rows as &$row) {
                if (!\is_array($row)) {
                    continue;
                }
                foreach (['start', 'end', 'dateFrom', 'dateTo'] as $key) {
                    if (!empty($row[$key]) && \is_string($row[$key])) {
                        try {
                            $row[$key] = new \DateTimeImmutable($row[$key], $zone);
                        } catch (\Throwable) {
                            $row[$key] = null;
                        }
                    }
                }
            }
            unset($row);
        }
        unset($rows);

        return $this->renderTemplate(
            'calendar/calendars/_edit',
            [
                'isCraft5' => $this->isCraft5,
                'crumbs' => $crumbs,
                'title' => $title,
                'calendar' => $calendar,
                'canCreateCalendars' => PermissionHelper::checkPermission(Calendar::PERMISSION_CREATE_CALENDARS),
                'canConfigureTemplates' => PermissionHelper::isAdmin(),
                'calendarTypeLocked' => $calendarTypeLocked,
                'scheduling' => $scheduling,
                'schedulingDates' => $schedulingDates,
                'schedulingHours' => $hours,
                'schedulingExceptions' => $exceptions,
                'continueEditingUrl' => 'calendar/calendars/{handle}',
                'customFields' => $customFieldData,
                'timezoneOptions' => DateHelper::getTimezoneOptions(),
                'typeName' => Event::displayName(),
                'lowerTypeName' => Event::lowerDisplayName(),
            ]
        );
    }
}
