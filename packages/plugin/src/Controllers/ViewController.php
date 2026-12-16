<?php

namespace Solspace\Calendar\Controllers;

use Carbon\Carbon;
use craft\i18n\Locale;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Library\Transformers\EventToCalendarViewDataTransformer;
use Solspace\Calendar\Resources\Bundles\CalendarViewBundle;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

class ViewController extends BaseController
{
    /**
     * Returns calendar view data based on date ranges for a given month.
     */
    public function actionMonthData(): Response
    {
        $this->requirePostRequest();

        $rangeStart = \Craft::$app->request->post('rangeStart');
        $rangeEnd = \Craft::$app->request->post('rangeEnd');
        $calendars = \Craft::$app->request->post('calendars');
        $siteId = \Craft::$app->request->post('siteId');
        $extraCriteria = \Craft::$app->request->post('criteria', []);

        if (!\is_array($extraCriteria)) {
            throw new BadRequestHttpException('Event criteria must be an array.');
        }

        $criteria = [
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
        ];

        // Accept display filters from the calendar filters hook without exposing query configuration.
        foreach (['title', 'search', 'allDay'] as $filter) {
            $value = $extraCriteria[$filter] ?? null;
            if (\is_scalar($value)) {
                $criteria[$filter] = $value;
            }
        }

        if ($calendars) {
            // calendars may be form array or comma-separated values
            if (\is_array($calendars)) {
                $criteria['calendarId'] = $calendars;
            } elseif ('*' !== $calendars) {
                $criteria['calendarId'] = explode(',', $calendars);
            }
        } elseif (null !== $calendars) {
            $criteria['calendarId'] = -1;
        }

        if (\Craft::$app->getIsMultiSite()) {
            $criteria['siteId'] = $this->getAuthorizedSiteId($siteId);
        }

        $eventQuery = $this->getEventsService()->getEventQuery($criteria);
        $eventQuery->setAllowedCalendarsOnly(true);

        // Check settings if disabled events should be shown
        if ($this->getSettingsService()->showDisabledEvents()) {
            $eventQuery->status([Event::STATUS_ENABLED, Event::STATUS_DISABLED]);
        }

        return $this->asJson(array_map(
            static fn (Event $event) => (new EventToCalendarViewDataTransformer($event))->transformForControlPanel(),
            $eventQuery->all(),
        ));
    }

    public function actionTargetTime(
        ?string $view = null,
        ?string $year = null,
        ?string $month = null,
        ?string $day = null
    ): Response {
        $view ??= Calendar::VIEW_MONTH;
        $calendarView = $view;

        if (Calendar::VIEW_WEEK === $calendarView) {
            $calendarView = 'agendaWeek';
        } elseif (Calendar::VIEW_DAY === $calendarView) {
            $calendarView = 'agendaDay';
        }

        $enabledSiteIds = Calendar::getInstance()->calendarSites->getAllEnabledSiteIds();

        $currentSiteId = \Craft::$app->sites->currentSite->id;
        $selectedSiteId = null;

        $user = \Craft::$app->getUser()->getIdentity();

        $siteMap = [];
        if (\Craft::$app->getIsMultiSite()) {
            foreach (\Craft::$app->sites->getAllSites() as $site) {
                if (!$user->can('editSite:'.$site->uid)) {
                    continue;
                }

                if (!\in_array($site->id, $enabledSiteIds)) {
                    continue;
                }

                if ($site->id === $currentSiteId) {
                    $selectedSiteId = $currentSiteId;
                }

                $siteMap[$site->id] = $site->name;
            }
        }

        if (null === $selectedSiteId) {
            if (empty($siteMap)) {
                $selectedSiteId = $currentSiteId;
            } else {
                $siteIds = array_keys($siteMap);
                $selectedSiteId = reset($siteIds);
            }
        }

        if (null !== $year) {
            $currentDay = Carbon::createFromDate($year, $month, $day, DateHelper::UTC);
        } else {
            $currentDay = new Carbon(DateHelper::UTC);
        }

        $dateFormat = Calendar::getInstance()->formats->getDateFormat(null, Locale::FORMAT_PHP);
        $timeFormat = Calendar::getInstance()->formats->getTimeFormat(null, Locale::FORMAT_PHP);

        $language = \Craft::$app->sites->currentSite->language;
        $language = str_replace('_', '-', strtolower($language));
        $localeModulePath = __DIR__.'/../Resources/js/lib/fullcalendar/locale/'.$language.'.js';
        if (!file_exists($localeModulePath)) {
            $language = 'en';
        }

        $calendarOptions = $this->getCalendarService()->getAllAllowedCalendarTitles();

        \Craft::$app->view->registerAssetBundle(CalendarViewBundle::class);

        return $this->renderTemplate(
            'calendar/view/calendar',
            [
                'currentDay' => $currentDay,
                'currentView' => $view,
                'calendarView' => $calendarView,
                'calendarLanguage' => $language,
                'calendarOptions' => $calendarOptions,
                'isDragAndDropEnabled' => $this->getSettingsService()->isDragAndDropEnabled(),
                'isQuickCreateEnabled' => $this->getSettingsService()->isQuickCreateEnabled(),
                'currentSiteId' => $currentSiteId,
                'siteMap' => $siteMap,
                'selectedSiteId' => $selectedSiteId,
                'isMultiSite' => (bool) \Craft::$app->getIsMultiSite(),
                'dateFormat' => $dateFormat,
                'timeFormat' => $timeFormat,
                'weekStartDay' => $this->getSettingsService()->getFirstDayOfWeek(),
            ]
        );
    }

    public function actionMiniCal(): Response
    {
        $targetDate = \Craft::$app->request->post('date');
        $calendars = \Craft::$app->request->post('calendars');

        return $this->renderTemplate(
            'calendar/_widgets/month/mini-cal',
            [
                'targetDate' => $targetDate,
                'calendars' => $calendars,
            ]
        );
    }

    public function actionDismissDemoAlert(): Response
    {
        $this->requirePostRequest();
        $this->requireAdmin();
        $this->requireAdminChangesAllowed();

        $demoDismissed = $this->getSettingsService()->dismissDemoBanner();
        if ($demoDismissed) {
            return $this->asJson('success');
        }

        return $this->asFailure('Could not save plugin settings. Plugin not enabled.');
    }

    private function getAuthorizedSiteId(mixed $siteId): int
    {
        if (null === $siteId || '' === $siteId) {
            $siteId = \Craft::$app->sites->currentSite->id;
        }

        if (!\is_int($siteId) && !(\is_string($siteId) && ctype_digit($siteId))) {
            throw new ForbiddenHttpException('User is not permitted to view events for this site.');
        }

        $siteId = (int) $siteId;
        $site = \Craft::$app->sites->getSiteById($siteId);
        $user = \Craft::$app->getUser()->getIdentity();
        $enabledSiteIds = array_map('intval', $this->getCalendarSitesService()->getAllEnabledSiteIds());

        if (!$site || !$user || !$user->can('editSite:'.$site->uid) || !\in_array($siteId, $enabledSiteIds, true)) {
            throw new ForbiddenHttpException('User is not permitted to view events for this site.');
        }

        return $siteId;
    }
}
