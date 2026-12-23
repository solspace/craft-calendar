<?php

namespace Solspace\Calendar\Controllers;

use Carbon\Carbon;
use craft\base\Element;
use craft\helpers\Json;
use craft\helpers\UrlHelper;
use Solspace\Calendar\Bundles\Occurrences\OccurrenceProvider;
use Solspace\Calendar\Bundles\Occurrences\OccurrenceReadBudget;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Export\ExportCalendarToIcs;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Library\RRule\RecurrenceLimitException;
use Solspace\Calendar\Services\OverlapService;
use Solspace\Calendar\Transformers\FullCalTransformer;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UnprocessableEntityHttpException;

class ApiController extends BaseController
{
    /**
     * Filters a feed request can add to its own range, calendars and site.
     */
    private const FEED_CRITERIA = ['cancelled', 'search', 'relatedTo'];
    private const FEED_MAX_DAYS = 400;
    private const FEED_MAX_BYTES = 4 * 1024 * 1024;

    protected array|bool|int $allowAnonymous = ['ics'];

    public function __construct(
        $id,
        $module,
        $config,
        private OccurrenceProvider $occurrenceProvider,
    ) {
        parent::__construct($id, $module, $config);
    }

    public function actionCalendars(): Response
    {
        $calendars = array_map(
            static fn ($calendar) => [
                'id' => (int) $calendar->id,
                'title' => $calendar->name ?? '',
                'color' => [
                    'base' => $calendar->color ?? '',
                    'light' => $calendar->getLighterColor(),
                    'dark' => $calendar->getDarkerColor(),
                    'contrast' => $calendar->getContrastColor(),
                ],
                'description' => $calendar->description ?? '',
            ],
            $this->getCalendarService()->getAllAllowedCalendars(),
        );

        return $this->asJson(array_values($calendars));
    }

    public function actionEvents(): Response
    {
        $request = \Craft::$app->request;
        $isCp = $request->getIsCpRequest();
        if (!$isCp) {
            $this->requireLogin();
        }

        $rangeStart = $this->feedDate($request->getQueryParam('start')) ?? Carbon::today(DateHelper::UTC)->startOfMonth();
        $rangeEnd = $this->feedDate($request->getQueryParam('end')) ?? $rangeStart->copy()->addMonthNoOverflow();
        if ($rangeEnd <= $rangeStart || $rangeEnd > $rangeStart->copy()->addDays(self::FEED_MAX_DAYS)) {
            throw new BadRequestHttpException(Calendar::t('Choose an event range of at most 400 days.'));
        }

        $calendars = $request->getParam('calendars');
        $siteId = $request->getParam('siteId');
        $criteria = $request->getParam('criteria', []);
        $criteria = \is_array($criteria) ? array_intersect_key($criteria, array_flip(self::FEED_CRITERIA)) : [];
        if (isset($criteria['cancelled'])) {
            $criteria['cancelled'] = filter_var($criteria['cancelled'], \FILTER_VALIDATE_BOOLEAN, \FILTER_NULL_ON_FAILURE);
        }

        $criteria = array_merge([
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
        ], $criteria);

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

        $siteId = $isCp ? $this->resolveEventSiteId($siteId) : \Craft::$app->getSites()->getCurrentSite()->id;
        $criteria['siteId'] = $siteId;
        $criteria['status'] = Event::STATUS_LIVE;
        if ($isCp) {
            if ($this->getSettingsService()->showDisabledEvents()) {
                $criteria['status'] = null;
            }
            if (!$this->getSettingsService()->showCancelledEvents()) {
                $criteria['cancelled'] = false;
            }
        }

        $allowed = array_keys($this->getCalendarService()->getAllAllowedCalendarTitles($siteId, requireEventAccess: true));
        $requested = $criteria['calendarId'] ?? $allowed;
        $criteria['calendarId'] = array_values(array_intersect($allowed, (array) $requested));
        if (!$criteria['calendarId']) {
            return $this->asJson([]);
        }

        $budget = new OccurrenceReadBudget();

        try {
            $query = $this->occurrenceProvider->createQuery($criteria);
            $query->readBudget = $budget;
            $query->limit(OccurrenceReadBudget::MAX_RESULTS + 1);
            $occurrences = $this->occurrenceProvider->getOccurrences($query)->getOccurrences();
            $budget->checkResultCount(\count($occurrences));

            $showOverlaps = $isCp && $this->getSettingsService()->showOverlapWarnings();
            $conflicts = $showOverlaps ? (new OverlapService())->forFeed($occurrences, $siteId, $budget) : [];
            $transformer = new FullCalTransformer();
            $bytes = 2;
            $data = [];
            foreach ($occurrences as $occurrence) {
                $item = $transformer->fromModel($occurrence);
                if ($showOverlaps) {
                    $item['overlaps'] = $conflicts[$item['id']] ?? ['count' => 0, 'events' => []];
                }
                $bytes += \strlen(Json::encode($item)) + 1;
                if ($bytes > self::FEED_MAX_BYTES) {
                    throw new RecurrenceLimitException();
                }
                $data[] = $item;
            }
        } catch (RecurrenceLimitException) {
            throw new UnprocessableEntityHttpException(Calendar::t('Too many events for this range. Choose a shorter range or fewer calendars.'));
        }

        return $this->asJson($data);
    }

    public function actionCreateEvent(): Response
    {
        return $this->createEvent();
    }

    public function actionPrepareEvent(): Response
    {
        return $this->createEvent(asDraft: true);
    }

    public function actionIcs(): Response
    {
        Calendar::getInstance()->requirePro();

        $this->response->setNoCacheHeaders();
        $hash = $this->request->getQueryParam('hash');
        $siteHandle = $this->request->getQueryParam('site');
        if (!\is_string($hash) || (null !== $siteHandle && !\is_string($siteHandle))) {
            throw new NotFoundHttpException(Calendar::t('Page does not exist'));
        }

        $hash = str_ends_with($hash, '.ics') ? substr($hash, 0, -4) : $hash;
        if (!preg_match('/^([a-f0-9-]{36})\.[a-f0-9]{64}$/Di', $hash, $matches)) {
            throw new NotFoundHttpException(Calendar::t('Page does not exist'));
        }

        $sites = \Craft::$app->getSites();
        $site = null === $siteHandle ? $sites->getCurrentSite() : $sites->getSiteByHandle($siteHandle);
        $calendar = $this->getCalendarService()->getCalendarByUid($matches[1]);
        $expected = $site && $calendar ? $calendar->getIcsToken($site) : null;
        if (null === $expected || !hash_equals($expected, $hash)) {
            throw new NotFoundHttpException(Calendar::t('Page does not exist'));
        }

        $eventQuery = Event::find()
            ->setCalendarId($calendar->id)
            ->siteId($site->id)
            ->status(Event::STATUS_LIVE)
        ;

        return $this->response->sendContentAsFile(
            (new ExportCalendarToIcs($eventQuery))->output(),
            $calendar->handle.'.ics',
            ['mimeType' => ExportCalendarToIcs::MIME_TYPE],
        );
    }

    private function feedDate(mixed $value): ?Carbon
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (\is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}(?:T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2}))?$/D', $value)) {
            try {
                $date = new Carbon($value, DateHelper::UTC);
                $errors = \DateTimeImmutable::getLastErrors();
                if (!$errors || (!$errors['warning_count'] && !$errors['error_count'])) {
                    return $date;
                }
            } catch (\Exception) {
                // Return a consistent response for invalid dates.
            }
        }

        throw new BadRequestHttpException(Calendar::t('Enter a valid event feed date.'));
    }

    private function createEvent(bool $asDraft = false): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $request = \Craft::$app->getRequest();

        $scenario = $asDraft ? Element::SCENARIO_ESSENTIALS : match ($request->headers->get('X-Scenario')) {
            'live' => Element::SCENARIO_LIVE,
            default => Element::SCENARIO_ESSENTIALS,
        };

        $siteId = $this->resolveEventSiteId($request->post('siteId'));
        $calendar = $this->resolveEventCalendar($request->post('calendarId'), $siteId);

        $this->getEventsService()->requireEventCreatePermissions($calendar);

        $event = Event::create($siteId, $calendar->id);
        $event->setScenario($scenario);

        $start = $request->post('start');
        $end = $request->post('end');

        $event->startDate = Carbon::createFromTimestampUTC((int) $start);
        $event->endDate = Carbon::createFromTimestampUTC((int) $end);
        $event->timezone = \Craft::$app->getTimeZone() ?: DateHelper::UTC;
        $event->title = $request->post('title');
        $event->allDay = (bool) $request->post('allDay');

        if ($event->allDay) {
            $event->endDate = DateHelper::allDayEndFromExclusive($event->startDate, $event->endDate);
        }

        $this->applyQuickCreateRecurrence($event, $request->getBodyParams());

        $details = $request->post('details');
        $validDetails = true;
        if (null !== $details) {
            if (!\is_array($details)) {
                throw new BadRequestHttpException(Calendar::t('Invalid event details.'));
            }

            // Resolve handles on the server; only the selected calendar's mapped text fields are writable.
            $mappedHandles = $calendar->getQuickCreateFieldHandles();
            foreach ($mappedHandles as $key => $handle) {
                if (!\array_key_exists($key, $details)) {
                    continue;
                }
                if (!\is_string($details[$key])) {
                    throw new BadRequestHttpException(Calendar::t('Invalid event details.'));
                }
                $event->setFieldValueFromRequest($handle, $details[$key]);
            }

            if ($mappedHandles && !$asDraft) {
                // Validate the popup fields fully without requiring unrelated fields in the full editor.
                $event->setScenario(Element::SCENARIO_LIVE);
                $validDetails = $event->validate(array_map(static fn ($handle) => 'field:'.$handle, array_values($mappedHandles)));
                $event->setScenario($scenario);
            }
        }

        // Draft handoff must enforce the same recurrence and calendar restrictions as creation.
        $validRecurrence = $event->validate(['rrule'], false);
        $success = $validDetails && $validRecurrence && ($asDraft
            ? \Craft::$app->getDrafts()->saveElementAsDraft(
                $event,
                \Craft::$app->getUser()->getIdentity()->id,
                markAsSaved: false,
            )
            : \Craft::$app->getElements()->saveElement($event));

        if (!$success) {
            $this->response->setStatusCode(400);

            return $this->asJson([
                'message' => Calendar::t('Could not save event'),
                'errors' => $event->getErrorSummary(true),
            ]);
        }

        if ($asDraft) {
            return $this->asJson(['url' => UrlHelper::urlWithParams($event->getCpEditUrl(), ['fresh' => 1])]);
        }

        $transformer = new FullCalTransformer();

        return $this->asJson($transformer->fromElement($event));
    }

    private function inferRepeatEndTypeFromRrule(string $rrule): string
    {
        if ('' === trim($rrule)) {
            return Event::REPEAT_END_NEVER;
        }

        if (preg_match('/(?:^|;)COUNT=\d+/i', $rrule)) {
            return Event::REPEAT_END_AFTER;
        }

        if (preg_match('/(?:^|;)UNTIL=/i', $rrule)) {
            return Event::REPEAT_END_ON_DATE;
        }

        return Event::REPEAT_END_NEVER;
    }

    private function parseFloatingUntil(string $raw): ?Carbon
    {
        try {
            if (preg_match('/^\d{8}$/', $raw)) {
                return DateHelper::parseFloatingCarbon(
                    substr($raw, 0, 4).'-'.substr($raw, 4, 2).'-'.substr($raw, 6, 2).'T00:00:00'
                );
            }

            if (preg_match('/^\d{8}T\d{6}$/', $raw)) {
                return DateHelper::parseFloatingCarbon(
                    substr($raw, 0, 4).'-'.substr($raw, 4, 2).'-'.substr($raw, 6, 2).'T'
                    .substr($raw, 9, 2).':'.substr($raw, 11, 2).':'.substr($raw, 13, 2)
                );
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    private function applyQuickCreateRecurrence(Event $event, array $values): void
    {
        $schedule = array_intersect_key($values, array_flip(['repeatType', 'repeatEndType', 'rrule', 'until']));
        foreach (['repeatType', 'repeatEndType', 'rrule'] as $key) {
            if (\array_key_exists($key, $schedule) && !\is_string($schedule[$key])) {
                throw new BadRequestHttpException(Calendar::t('Invalid repeating event settings.'));
            }
        }

        if (isset($schedule['until']) && !is_numeric($schedule['until'])) {
            throw new BadRequestHttpException(Calendar::t('Invalid repeating event settings.'));
        }

        // Preserve AI rules' COUNT/UNTIL while using the normal schedule parsing and validation.
        $rrule = trim($schedule['rrule'] ?? '');
        $inferredEndType = $this->inferRepeatEndTypeFromRrule($rrule);
        if (Event::REPEAT_END_NEVER !== $inferredEndType) {
            $schedule['repeatEndType'] = $inferredEndType;
        }
        if (Event::REPEAT_END_ON_DATE === ($schedule['repeatEndType'] ?? null)
            && !isset($schedule['until'])
            && preg_match('/(?:^|;)UNTIL=([0-9T]+)/i', $rrule, $untilMatch)
        ) {
            $until = $this->parseFloatingUntil($untilMatch[1]);
            if ($until) {
                $schedule['until'] = $until->getTimestamp();
            }
        }

        $event->setScheduleFromRequest($schedule);
    }
}
