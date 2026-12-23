<?php

namespace Solspace\Calendar\Controllers;

use craft\helpers\UrlHelper;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Helpers\PermissionHelper;
use Solspace\Calendar\Library\Scheduling\BookingData;
use Solspace\Calendar\Library\Scheduling\TimeInput;
use Solspace\Calendar\Models\SchedulingSettings;
use Solspace\Calendar\Models\SettingsModel;
use Solspace\Calendar\Resources\Bundles\SolspaceAiAssetBundle;
use Solspace\Calendar\Services\SolspaceAi\SolspaceAiService;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

class SettingsController extends BaseController
{
    private bool $isCraft5 = true;

    /**
     * Make sure this controller requires a logged in member.
     */
    public function init(): void
    {
        parent::init();

        if (!\Craft::$app->request->getIsConsoleRequest()) {
            $this->requireLogin();
        }

        $this->isCraft5 = version_compare(\Craft::$app->getVersion(), '5.0.0', '>=');
    }

    /**
     * Redirects to the default selected view.
     */
    public function actionDefaultView(): Response
    {
        $settings = $this->getSettingsService()->getSettingsModel();
        $isPro = Calendar::getInstance()->isPro();
        $defaultView = $settings->getCpDefaultView($isPro);
        $allowAdminChanges = \Craft::$app->getConfig()->getGeneral()->allowAdminChanges;

        // Preserve the CP's selected site (if any) across the redirect.
        $siteParams = [];
        if ($site = \Craft::$app->request->getQueryParam('site')) {
            $siteParams['site'] = $site;
        }

        if (Calendar::VIEW_BOOKINGS === $defaultView && Calendar::getInstance()->bookings->getManageableCalendars()) {
            return $this->redirect(UrlHelper::cpUrl($settings->getBookingDefaultPath(), $siteParams));
        }

        if (Calendar::VIEW_EVENTS === $defaultView && PermissionHelper::canAccessEvents()) {
            return $this->redirect(UrlHelper::cpUrl('calendar/events', $siteParams));
        }

        if (Calendar::VIEW_CALENDARS === $defaultView && $allowAdminChanges && PermissionHelper::canAccessCalendars()) {
            return $this->redirect(UrlHelper::cpUrl('calendar/calendars', $siteParams));
        }

        if ($settings->isCpFeatureEnabled('events', $isPro) && PermissionHelper::canAccessEvents()) {
            return $this->redirect(UrlHelper::cpUrl('calendar/overview', $siteParams));
        }

        if (Calendar::VIEW_BOOKINGS !== $defaultView && Calendar::getInstance()->bookings->getManageableCalendars()) {
            return $this->redirect(UrlHelper::cpUrl($settings->getBookingDefaultPath(), $siteParams));
        }

        if ($allowAdminChanges && PermissionHelper::canAccessCalendars()) {
            return $this->redirect(UrlHelper::cpUrl('calendar/calendars', $siteParams));
        }
        if (PermissionHelper::checkPermission(Calendar::PERMISSION_SETTINGS)) {
            return $this->redirect(UrlHelper::cpUrl($allowAdminChanges ? 'calendar/settings/general' : 'calendar/settings/diagnostics', $siteParams));
        }

        return $this->redirect(UrlHelper::cpUrl('dashboard', $siteParams));
    }

    /**
     * Renders the General settings page template.
     */
    public function actionGeneral(): Response
    {
        return $this->provideTemplate('general', ['label' => 'General Settings']);
    }

    public function actionOverview(): Response
    {
        return $this->provideTemplate('overview', ['label' => 'Event Views']);
    }

    /**
     * Renders the Events settings page template.
     */
    public function actionEvents(): Response
    {
        return $this->provideTemplate('events', ['label' => 'Event Settings']);
    }

    /**
     * Renders the ICS settings page template.
     */
    public function actionIcs(): Response
    {
        return $this->provideTemplate('ics');
    }

    /**
     * Renders the Field Layout settings page template.
     */
    public function actionFieldLayout(): Response
    {
        return $this->provideTemplate('field_layout');
    }

    public function actionBookings(): Response
    {
        Calendar::getInstance()->requirePro();

        return $this->provideTemplate('bookings', ['label' => 'Booking Settings']);
    }

    public function actionPreviewBookingRetention(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $this->requireAdmin();
        Calendar::getInstance()->requirePro();

        $days = filter_var($this->request->getBodyParam('days'), \FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => BookingData::MAX_RETENTION_DAYS],
        ]);
        if (false === $days) {
            throw new BadRequestHttpException(Calendar::t('Enter a valid retention period in days.'));
        }

        $now = new \DateTimeImmutable();
        $previewedAt = filter_var($this->request->getBodyParam('previewedAt'), \FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => $now->getTimestamp()],
        ]) ?: $now->getTimestamp();
        $cutoff = BookingData::retentionCutoff($days, $now->setTimestamp($previewedAt));
        $pageSize = 25;
        $total = BookingData::previewCount($cutoff);
        $page = (int) filter_var($this->request->getBodyParam('page'), \FILTER_VALIDATE_INT);
        $page = min(max(1, $page), max(1, (int) ceil($total / $pageSize)));
        $offset = ($page - 1) * $pageSize;
        $rows = BookingData::previewPage($cutoff, $offset, $pageSize, includeDetails: true);
        $viewableCalendars = Calendar::getInstance()->bookings->getManageableCalendars();

        \Craft::$app->getResponse()->setNoCacheHeaders();

        return $this->asJson([
            'previewedAt' => $previewedAt,
            'html' => $this->getView()->renderTemplate('calendar/settings/_booking-retention-results', [
                'rows' => $rows,
                'viewableCalendars' => $viewableCalendars,
                'cutoff' => $cutoff->format('Y-m-d H:i:s'),
                'total' => $total,
                'offset' => $offset,
                'page' => $page,
            ]),
        ]);
    }

    /**
     * Renders the Booking Defaults settings page template.
     */
    public function actionBookingDefaults(): Response
    {
        Calendar::getInstance()->requirePro();

        $settings = $this->getSettingsService()->getSettingsModel();
        $scheduling = $settings->getBookingDefaults();
        $hours = $scheduling->getHoursForDisplay();
        $zone = new \DateTimeZone(\Craft::$app->getTimeZone());
        foreach ($hours as &$row) {
            if (!\is_array($row)) {
                continue;
            }
            foreach (['start', 'end'] as $key) {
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
        foreach (SettingsModel::BOOKING_DEFAULT_ATTRIBUTES as $attribute) {
            $scheduling->addErrors([$attribute => $settings->getErrors('bookingDefaults.'.$attribute)]);
        }

        return $this->provideTemplate('booking_defaults', [
            'label' => 'Booking Defaults',
            'scheduling' => $scheduling,
            'schedulingHours' => $hours,
        ]);
    }

    public function actionSpamProtection(): Response
    {
        return $this->provideTemplate('spam_protection', ['label' => 'Spam Protection']);
    }

    public function actionGuestAccess(): Response
    {
        $settings = $this->getSettingsService()->getSettingsModel();

        $guestAccess = $settings->guestAccess;
        $calendars = $this->getCalendarService()->getAllCalendars();

        $calendarOptions = [];
        foreach ($calendars as $calendar) {
            if (!$calendar->getIsScheduling()) {
                $calendarOptions[$calendar->id] = $calendar->name;
            }
        }

        return $this->provideTemplate(
            'guest_access',
            [
                'label' => 'Guest Access',
                'guestAccess' => $guestAccess,
                'calendars' => $calendarOptions,
            ]
        );
    }

    /**
     * Renders the SolspaceAI integration settings page.
     */
    public function actionSolspaceai(): Response
    {
        $plugin = Calendar::getInstance();
        $settings = $this->getSettingsService()->getSettingsModel();
        $solspaceAi = $plugin->solspaceAi;
        $connected = $plugin->isPro() && $solspaceAi->isConnected();

        if ($plugin->isPro()) {
            \Craft::$app->getView()->registerAssetBundle(SolspaceAiAssetBundle::class);
        }

        return $this->provideTemplate(
            'solspaceai',
            [
                'label' => 'SolspaceAI',
                'connected' => $connected,
                'contactEmail' => $settings->solspaceAiContactEmail ?: $solspaceAi->getDefaultContactEmail(),
                'siteUrl' => $settings->solspaceAiSiteUrl ?: $solspaceAi->getDefaultSiteUrl(),
            ]
        );
    }

    /**
     * Saves SolspaceAI integration settings; Authorize / Reconnect triggers connect.
     */
    public function actionSaveSolspaceai(): Response
    {
        Calendar::getInstance()->requirePro();
        PermissionHelper::requirePermission(Calendar::PERMISSION_SETTINGS);

        $this->requirePostRequest();

        $request = \Craft::$app->getRequest();
        $plugin = Calendar::getInstance();
        $existing = $plugin->getSettings();

        $toggle = (string) $request->getBodyParam('solspaceAiToggle', '');
        if ('enable' === $toggle) {
            $enabled = true;
        } elseif ('disable' === $toggle) {
            $enabled = false;
        } else {
            $enabled = (bool) $request->getBodyParam('solspaceAiEnabled');
        }

        $contactEmail = trim((string) $request->getBodyParam('solspaceAiContactEmail'));
        $siteUrl = trim((string) $request->getBodyParam('solspaceAiSiteUrl'));
        $authorize = (bool) $request->getBodyParam('solspaceAiAuthorize');
        $forceReconnect = (bool) $request->getBodyParam('solspaceAiForceReconnect');

        $settings = $existing->toArray();
        $settings['solspaceAiEnabled'] = $enabled;
        $settings['solspaceAiContactEmail'] = $contactEmail;
        $settings['solspaceAiSiteUrl'] = $siteUrl;
        $settings['solspaceAiApiBaseUrl'] = SolspaceAiService::DEFAULT_API_BASE_URL;

        if (!$enabled) {
            $settings['solspaceAiApiKey'] = '';
        } elseif ('' === trim((string) ($existing->solspaceAiApiKey ?? ''))) {
            $settings['solspaceAiApiKey'] = '';
        } else {
            $settings['solspaceAiApiKey'] = $existing->solspaceAiApiKey;
        }

        \Craft::$app->plugins->savePluginSettings($plugin, $settings);

        if (!$enabled) {
            \Craft::$app->session->setNotice(Calendar::t('SolspaceAI settings saved.'));

            return $this->redirect('calendar/settings/solspaceai');
        }

        if ($authorize || $forceReconnect) {
            $connect = Calendar::getInstance()->solspaceAi->connect($forceReconnect);
            if (!$connect['success']) {
                \Craft::$app->session->setError($connect['message']);

                return $this->redirect('calendar/settings/solspaceai');
            }

            \Craft::$app->session->setNotice(
                $forceReconnect && !$authorize
                    ? Calendar::t('Connection settings updated and SolspaceAI reconnected.')
                    : $connect['message']
            );

            return $this->redirect('calendar/settings/solspaceai');
        }

        \Craft::$app->session->setNotice(Calendar::t('Connection settings updated.'));

        return $this->redirect('calendar/settings/solspaceai');
    }

    /**
     * Handles layout saving and ICS field special treatment if necessery.
     */
    public function actionSaveSettings(): ?Response
    {
        $this->requireCpRequest();
        if (!\Craft::$app->getConfig()->getGeneral()->allowAdminChanges) {
            throw new ForbiddenHttpException(Calendar::t('Administrative changes are disallowed in this environment.'));
        }
        PermissionHelper::requirePermission(Calendar::PERMISSION_SETTINGS);

        $this->requirePostRequest();
        $postData = \Craft::$app->request->post('settings', []);
        if (!\is_array($postData)) {
            throw new BadRequestHttpException();
        }
        $postData = array_intersect_key($postData, array_flip([
            'allDay', 'authoredEventEditOnly', 'bookingCaptchaErrorMessage', 'bookingDefaults',
            'bookingCancellationReasons', 'bookingCancellationReasonsEnabled', 'bookingDeclineReasons',
            'bookingDeclineReasonsEnabled', 'bookingNavBadge', 'bookingPageLabel', 'bookingResourceLabelPlural',
            'bookingResourceLabelSingular', 'bookingRetentionDays', 'captchaProtectBookings', 'captchaProtectEvents',
            'captchaProvider', 'captchaQuarantineBookings', 'captchaSecretKey', 'captchaSiteKey', 'controlPanelIcon',
            'cpFeatures', 'defaultBookingScheduleLayout', 'defaultBookingView', 'defaultCalendarView', 'defaultView',
            'enabledCalendarViews', 'eventDuration', 'firstDayOfWeek', 'guestAccess', 'isDragAndDropEnabled',
            'overlapThreshold', 'pluginName', 'quickCreateEnabled', 'recaptchaAllowedHostnames', 'recaptchaApiKey',
            'recaptchaMinimumScore', 'recaptchaProjectId', 'recaptchaVerificationMode', 'showCancelledEvents',
            'showDisabledEvents', 'showOverlapWarnings', 'timeFormat', 'timeInterval',
        ]));

        if (isset($_POST['allowGuestAccess']) && !$_POST['allowGuestAccess']) {
            $postData['guestAccess'] = null;
        }

        if (isset($postData['guestAccess']) && !$postData['guestAccess']) {
            $postData['guestAccess'] = null;
        }

        if (
            'recaptcha' === ($postData['captchaProvider'] ?? null)
            && 'recaptcha-v3' === \Craft::$app->request->post('calendarRecaptchaType')
        ) {
            $postData['captchaProvider'] = 'recaptcha-v3';
        }

        if (isset($postData['captchaProvider'], $postData['captchaSiteKey'], $postData['captchaSecretKey'])) {
            // Retire legacy raw keys once the shared settings have been explicitly saved.
            $postData['bookingCaptchaProvider'] = 'none';
            $postData['bookingCaptchaSiteKey'] = $postData['bookingCaptchaSecretKey'] = '';
        }

        $plugin = Calendar::getInstance();
        if (\array_key_exists('bookingRetentionDays', $postData) && !\is_string($postData['bookingRetentionDays']) && !\is_int($postData['bookingRetentionDays'])) {
            throw new BadRequestHttpException();
        }
        if (isset($postData['bookingDefaults'])) {
            $defaults = (array) $postData['bookingDefaults'];
            if (!empty($defaults['allowOverlap']) && !\array_key_exists('buffer', $defaults)) {
                $defaults['buffer'] = $plugin->getSettings()->getBookingDefaults()->buffer;
            }
            $postData['bookingDefaults'] = $this->normalizeBookingDefaults($defaults);
        }

        foreach (['bookingDeclineReasons', 'bookingCancellationReasons'] as $setting) {
            if (!\array_key_exists($setting, $postData)) {
                continue;
            }
            $rows = $postData[$setting];
            if ('' !== $rows && !\is_array($rows)) {
                throw new BadRequestHttpException();
            }
            $postData[$setting] = '' === $rows ? [] : array_values($rows);
        }

        if ($plugin->isLite()) {
            unset($postData['cpFeatures'], $postData['cpFeatureMode'], $postData['controlPanelIcon']);
        }
        if (\array_key_exists('controlPanelIcon', $postData) && !\is_string($postData['controlPanelIcon'])) {
            throw new BadRequestHttpException(Calendar::t('Choose a valid control panel icon.'));
        }

        $plugin->setSettings($postData);

        $allSettings = $plugin->getSettings()->toArray();

        if (!\Craft::$app->plugins->savePluginSettings($plugin, $allSettings)) {
            return $this->asFailure(
                Calendar::t('Couldn’t save settings.'),
                routeParams: ['settings' => $plugin->getSettings()],
            );
        }
        \Craft::$app->session->setNotice(Calendar::t('Settings saved successfully.'));

        return $this->redirectToPostedUrl();
    }

    private function normalizeBookingDefaults(array $data): array
    {
        $defaults = array_intersect_key($data, array_flip(SettingsModel::BOOKING_DEFAULT_ATTRIBUTES));
        foreach (['duration', 'increment', 'buffer', 'minimumNotice', 'maximumAdvance'] as $key) {
            if (\array_key_exists($key, $defaults)) {
                $number = filter_var($defaults[$key], \FILTER_VALIDATE_INT);
                if (false === $number) {
                    throw new BadRequestHttpException(Calendar::t('Booking rules must use whole numbers.'));
                }
                $defaults[$key] = $number;
            }
        }
        foreach (['allowOverlap', 'requireApproval'] as $key) {
            $defaults[$key] = !empty($defaults[$key]);
        }
        $defaults['notificationEmail'] = SchedulingSettings::normalizeNotificationEmail($defaults['notificationEmail'] ?? '');
        // An empty editable table posts an empty string; retain it as all days closed.
        $defaults['hours'] = array_values((array) (($defaults['hours'] ?? []) ?: []));
        foreach ($defaults['hours'] as &$row) {
            if (!\is_array($row)) {
                continue;
            }
            foreach (['start', 'end'] as $key) {
                if (isset($row[$key]) && \is_array($row[$key])) {
                    try {
                        $row[$key] = TimeInput::normalize($row[$key]);
                    } catch (\Throwable) {
                        $row[$key] = '';
                    }
                }
            }
        }
        unset($row);

        return $defaults;
    }

    /**
     * Determines which template has to be rendered based on $template
     * Adds a Calendar_SettingsModel to template variables.
     */
    private function provideTemplate(string $template, array $variables = []): Response
    {
        PermissionHelper::requirePermission(Calendar::PERMISSION_SETTINGS);

        if (
            version_compare(\Craft::$app->getVersion(), '3.1', '>=')
            && !\Craft::$app->getConfig()->getGeneral()->allowAdminChanges
        ) {
            throw new ForbiddenHttpException(Calendar::t('Administrative changes are disallowed in this environment.'));
        }

        $label = !empty($variables['label']) ? $variables['label'] : ucwords($template);

        $crumbs = [
            [
                'label' => Calendar::t(Calendar::getInstance()->name),
                'url' => UrlHelper::cpUrl('calendar'),
            ],
            [
                'label' => Calendar::t('Settings'),
                'url' => UrlHelper::cpUrl('calendar/settings'),
            ],
            [
                'label' => Calendar::t($label),
                'url' => UrlHelper::cpUrl('calendar/settings/'.$template),
                'current' => true,
            ],
        ];

        return $this->renderTemplate(
            'calendar/settings/_'.$template,
            array_merge(
                [
                    'isCraft5' => $this->isCraft5,
                    'crumbs' => $crumbs,
                    'settings' => $this->getSettingsService()->getSettingsModel(),
                ],
                $variables
            )
        );
    }
}
