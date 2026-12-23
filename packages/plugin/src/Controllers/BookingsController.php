<?php

namespace Solspace\Calendar\Controllers;

use craft\helpers\Cp;
use craft\helpers\Db;
use craft\helpers\StringHelper;
use craft\helpers\UrlHelper;
use craft\web\View;
use Solspace\Calendar\Bundles\ProjectConfig\BookingFieldLayoutProjectConfig;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Library\Helpers\DateFormatHelper;
use Solspace\Calendar\Library\Helpers\TimezoneHelper;
use Solspace\Calendar\Library\Scheduling\Availability;
use Solspace\Calendar\Library\Scheduling\BookingActivity;
use Solspace\Calendar\Library\Scheduling\BookingConflictException;
use Solspace\Calendar\Library\Scheduling\BookingHistory;
use Solspace\Calendar\Library\Scheduling\BookingManagement;
use Solspace\Calendar\Library\Scheduling\BookingNotifications;
use Solspace\Calendar\Library\Scheduling\BookingRateLimit;
use Solspace\Calendar\Library\Scheduling\BookingSpam;
use Solspace\Calendar\Library\Scheduling\RequestQueue;
use Solspace\Calendar\Library\Scheduling\Schedule;
use Solspace\Calendar\Library\SpamProtection\Captcha;
use Solspace\Calendar\Library\SpamProtection\CaptchaResult;
use Solspace\Calendar\Models\BookingNotificationSettings;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Records\CalendarRecord;
use Twig\Markup;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\TooManyRequestsHttpException;

class BookingsController extends BaseController
{
    protected array|bool|int $allowAnonymous = ['slots', 'request', 'manage', 'management-slots'];

    public function beforeAction($action): bool
    {
        Calendar::getInstance()->requirePro();

        return parent::beforeAction($action);
    }

    public function actionIndex(): Response
    {
        $calendars = $this->manageableCalendars();
        $request = \Craft::$app->request;
        $selection = $request->getQueryParam('calendarIds', $request->getQueryParam('calendarId') ?: 'all');

        try {
            $calendarIds = Schedule::calendarIds($calendars, $selection);
        } catch (\OutOfBoundsException) {
            throw new ForbiddenHttpException();
        } catch (\InvalidArgumentException) {
            throw new BadRequestHttpException();
        }
        $calendarSelection = \count($calendarIds) === \count($calendars) ? 'all' : implode(',', $calendarIds);
        $status = $request->getQueryParam('bookingStatus');
        if ($status && !isset(Booking::statusOptions()[$status])) {
            throw new BadRequestHttpException();
        }
        $bookingListView = $request->getQueryParam('view', 'active');
        if (!\in_array($bookingListView, ['active', 'trash'], true)) {
            throw new BadRequestHttpException();
        }
        $trashed = 'trash' === $bookingListView;
        $sortOptions = [
            'date-desc' => Calendar::t('Booking time: newest first'),
            'date-asc' => Calendar::t('Booking time: oldest first'),
            'submitted-desc' => Calendar::t('Submitted: newest first'),
            'submitted-asc' => Calendar::t('Submitted: oldest first'),
            'updated-desc' => Calendar::t('Last updated: newest first'),
            'updated-asc' => Calendar::t('Last updated: oldest first'),
            'customer-asc' => Calendar::t('Customer: A–Z'),
            'customer-desc' => Calendar::t('Customer: Z–A'),
            'calendar-asc' => Calendar::t('Calendar: A–Z'),
            'calendar-desc' => Calendar::t('Calendar: Z–A'),
            'status-asc' => Calendar::t('Status: A–Z'),
            'status-desc' => Calendar::t('Status: Z–A'),
        ];
        $sort = $request->getQueryParam('sort', 'date-desc');
        if (!\is_string($sort) || !isset($sortOptions[$sort])) {
            $sort = 'date-desc';
        }
        [$sortField, $sortDirection] = explode('-', $sort);
        $sortColumns = ['date' => 'calendar_bookings.startDate', 'submitted' => 'elements.dateCreated', 'updated' => 'elements.dateUpdated', 'customer' => 'calendar_bookings.customerName', 'calendar' => 'booking_calendar.name', 'status' => 'calendar_bookings.bookingStatus'];
        $query = Booking::find()->calendarId($calendarIds)->status(null)->trashed($trashed);
        if ('calendar' === $sortField) {
            $query->leftJoin(['booking_calendar' => CalendarRecord::TABLE], '[[booking_calendar.id]] = [[calendar_bookings.calendarId]]');
        }
        // A unique tie-breaker keeps bookings with matching values stable across pages.
        $query->orderBy([$sortColumns[$sortField] => 'asc' === $sortDirection ? \SORT_ASC : \SORT_DESC, 'calendar_bookings.id' => \SORT_DESC]);
        if ($status) {
            $query->bookingStatus($status);
        }
        $search = trim((string) $request->getQueryParam('search', ''));
        if ($search) {
            $query->andWhere(['or', ['like', 'calendar_bookings.customerName', $search], ['like', 'calendar_bookings.customerEmail', $search]]);
        }
        $page = max(1, (int) $request->getQueryParam('page', 1));
        $total = (clone $query)->count();
        $bookings = $query->limit(50)->offset(($page - 1) * 50)->all();

        $variables = $this->variables() + $this->statusReasonPreferences() + [
            'bookings' => $bookings, 'total' => $total, 'page' => $page,
            'unavailableRequestIds' => $trashed ? [] : Calendar::getInstance()->bookings->unavailableRequestIds($bookings, $calendars),
            'calendarIds' => $calendarIds, 'calendarSelection' => $calendarSelection, 'bookingStatus' => $status, 'search' => $search, 'sort' => $sort, 'sortOptions' => $sortOptions, 'bookingListView' => $bookingListView, 'trashed' => $trashed,
        ];
        if ($request->getAcceptsJson()) {
            $view = \Craft::$app->getView();
            $html = $view->renderTemplate('calendar/bookings/_list', $variables, View::TEMPLATE_MODE_CP);

            return $this->asJson(['html' => $html, 'headHtml' => $view->getHeadHtml(), 'bodyHtml' => $view->getBodyHtml()]);
        }

        return $this->renderTemplate('calendar/bookings/index', $variables);
    }

    public function actionRequests(): Response
    {
        $calendars = $this->manageableCalendars();
        $request = \Craft::$app->request;

        try {
            $calendarIds = Schedule::calendarIds($calendars, $request->getQueryParam('calendarIds', 'all'));
        } catch (\OutOfBoundsException) {
            throw new ForbiddenHttpException();
        } catch (\InvalidArgumentException) {
            throw new BadRequestHttpException();
        }
        $availability = $request->getQueryParam('availability', 'all');
        if (!\in_array($availability, ['all', 'available', 'unavailable'], true)) {
            throw new BadRequestHttpException();
        }
        $sort = $request->getQueryParam('sort', 'submitted-asc');
        if (!\is_string($sort) || !isset(RequestQueue::SORTS[$sort])) {
            $sort = 'submitted-asc';
        }
        $search = $request->getQueryParam('search', '');
        if (!\is_string($search)) {
            throw new BadRequestHttpException();
        }
        $search = trim($search);
        $queue = new RequestQueue(Calendar::getInstance()->bookings);
        $result = $queue->page($calendars, $calendarIds, $search, $sort, $availability, max(1, (int) $request->getQueryParam('page', 1)));
        $elements = $result['ids'] ? Booking::find()->id($result['ids'])->calendarId($calendarIds)->status(null)->bookingStatus(Booking::REQUESTED)->indexBy('id')->all() : [];
        $variables = $this->variables() + $result + [
            'bookings' => array_values(array_filter(array_map(static fn ($id) => $elements[$id] ?? null, $result['ids']))),
            'requesterDeclineEmailEnabled' => BookingNotificationSettings::fromProjectConfig()->shouldSend('requester', [Booking::DECLINED]),
            'declineReasonOptions' => Calendar::getInstance()->getSettings()->getBookingDeclineReasonOptions(),
            'bookingView' => 'requests', 'bookingRequestCount' => $queue->count(array_keys($calendars)),
            'calendarIds' => $calendarIds, 'calendarSelection' => \count($calendarIds) === \count($calendars) ? 'all' : implode(',', $calendarIds),
            'availability' => $availability, 'sort' => $sort, 'search' => $search,
        ];
        $requestCount = $variables['bookingRequestCount'];
        \Craft::$app->response->headers->set('Cache-Control', 'no-store');
        if ($request->getAcceptsJson()) {
            $view = \Craft::$app->getView();
            $html = $view->renderTemplate('calendar/bookings/_requests-list', $variables, View::TEMPLATE_MODE_CP);

            return $this->asJson([
                'html' => $html,
                'headHtml' => $view->getHeadHtml(),
                'bodyHtml' => $view->getBodyHtml(),
                'requestCount' => $requestCount,
                'navBadgeCount' => Calendar::getInstance()->getBookingNavBadgeCount(array_keys($calendars), $requestCount),
            ]);
        }

        return $this->renderTemplate('calendar/bookings/requests', $variables);
    }

    public function actionSpam(): Response
    {
        $calendars = $this->manageableCalendars();
        $request = \Craft::$app->request;

        try {
            $calendarIds = Schedule::calendarIds($calendars, $request->getQueryParam('calendarIds', 'all'));
        } catch (\OutOfBoundsException) {
            throw new ForbiddenHttpException();
        } catch (\InvalidArgumentException) {
            throw new BadRequestHttpException();
        }
        $search = $request->getQueryParam('search', '');
        if (!\is_string($search)) {
            throw new BadRequestHttpException();
        }

        $search = trim($search);
        $result = (new BookingSpam())->page($calendarIds, $search, max(1, (int) $request->getQueryParam('page', 1)));
        \Craft::$app->response->headers->set('Cache-Control', 'no-store');

        $variables = $this->variables() + $result + [
            'calendarIds' => $calendarIds,
            'calendarSelection' => \count($calendarIds) === \count($calendars) ? 'all' : implode(',', $calendarIds),
            'search' => $search,
            'unavailableSpamIds' => Calendar::getInstance()->bookings->unavailableRequestTimes($result['rows'], $calendars, batchDates: true),
        ];
        if ($request->getAcceptsJson()) {
            return $this->asJson([
                'html' => \Craft::$app->getView()->renderTemplate('calendar/bookings/_spam-list', $variables, View::TEMPLATE_MODE_CP),
            ]);
        }

        return $this->renderTemplate('calendar/bookings/spam', $variables);
    }

    public function actionReviewSpam(): Response
    {
        $calendars = $this->manageableCalendars();
        $row = $this->spamDetails($calendars);
        $calendar = $calendars[$row['calendarId']];
        $bookings = Calendar::getInstance()->bookings;

        return $this->asCalendarSlideout(
            description: Calendar::t('Changes to this booking review will be lost.'),
            dirtySelector: '[data-spam-slots] [aria-pressed="true"]',
        )->title(Calendar::t('Review Request'))
            ->contentTemplate('calendar/bookings/_spam-review', [
                'booking' => $row,
                'calendar' => $calendar,
                'bookingDateRules' => Availability::pickerRules($calendar->getSchedulingSettings()->toArray(), public: false),
                'unavailable' => isset($bookings->unavailableRequestTimes([$row], $calendars)[$row['id']]),
                'canRestore' => $bookings->can($calendar, 'create'),
                'bookingTimeFormat' => 'icu:'.DateFormatHelper::get(DateFormatHelper::TYPE_TIME, length: 'short'),
                'publicFields' => $bookings->getPublicFields(),
            ])
        ;
    }

    public function actionSpamSlots(): Response
    {
        $calendars = $this->manageableCalendars('create');
        $row = $this->spamDetails($calendars);
        $date = \Craft::$app->request->getRequiredQueryParam('date');
        if (!\is_string($date) || !Availability::validDate($date)) {
            throw new BadRequestHttpException();
        }
        $duration = BookingSpam::duration($row['startDate'], $row['endDate']);

        return $this->asJson([
            'slots' => null === $duration ? [] : Calendar::getInstance()->bookings->availableSlots($calendars[$row['calendarId']], $date, public: false, duration: $duration),
        ]);
    }

    public function actionRestoreSpam(): ?Response
    {
        return $this->reviewSpam(true);
    }

    public function actionDiscardSpam(): ?Response
    {
        return $this->reviewSpam(false);
    }

    public function actionReviewRequest(): Response
    {
        $calendars = $this->manageableCalendars('status');
        $request = \Craft::$app->request;
        $id = filter_var($request->getRequiredQueryParam('bookingId'), \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $id) {
            throw new BadRequestHttpException();
        }
        $booking = \Craft::$app->getElements()->getElementById($id, Booking::class);
        if (!$booking instanceof Booking || !isset($calendars[$booking->calendarId]) || $booking->trashed) {
            throw new ForbiddenHttpException();
        }
        if (Booking::REQUESTED !== $booking->bookingStatus) {
            throw new BadRequestHttpException(Calendar::t('This request has changed. Reload the requests queue before reviewing it again.'));
        }
        $proposedStart = null;
        $dropDate = $request->getQueryParam('dropDate');
        if ($dropDate !== null) {
            $calendar = $calendars[$booking->calendarId];
            Calendar::getInstance()->bookings->assertPermission($calendar, 'reschedule');
            if (!\is_string($dropDate)) {
                throw new BadRequestHttpException();
            }

            try {
                $proposedStart = Schedule::moveStart($dropDate, $request->getQueryParam('dropMinute'), $request->getQueryParam('dropTimezone'));
            } catch (\InvalidArgumentException) {
                throw new BadRequestHttpException();
            }
        }
        $now = new \DateTimeImmutable();
        $variables = $this->variables();
        $variables += [
            'booking' => $booking,
            'proposedStart' => $proposedStart,
            'bookingDateRules' => $this->staffPickerRules($variables['calendars']),
            'unavailable' => isset(Calendar::getInstance()->bookings->unavailableRequestIds([$booking], $calendars, now: $now)[$id]),
            'timePassed' => $booking->startDate && $booking->startDate < $now,
            'requesterDeclineEmailEnabled' => BookingNotificationSettings::fromProjectConfig()->shouldSend('requester', [Booking::DECLINED]),
            'declineReasonOptions' => Calendar::getInstance()->getSettings()->getBookingDeclineReasonOptions(),
        ];

        return $this->asCalendarSlideout(
            prepare: static function (Response $response, string $containerId) use ($variables): void {
                $response->contentTemplate('calendar/bookings/_request-review', $variables + ['containerId' => $containerId]);
            },
            description: Calendar::t('Changes to this booking review will be lost.'),
        )->title(Calendar::t('Review Request'))
            ->action('calendar/bookings/moderate-request')->submitButtonLabel(Calendar::t('Confirm Booking'))
        ;
    }

    public function actionModerateRequest(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $this->requireAcceptsJson();
        $request = \Craft::$app->request;
        $id = filter_var($request->getRequiredBodyParam('bookingId'), \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = $request->getRequiredBodyParam('bookingStatus');
        $calendarId = filter_var($request->getRequiredBodyParam('originalCalendarId'), \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $id || false === $calendarId || !\in_array($status, [Booking::CONFIRMED, Booking::DECLINED], true)) {
            throw new BadRequestHttpException();
        }
        $expected = ['calendarId' => $calendarId, 'bookingStatus' => Booking::REQUESTED];
        foreach (['startDate', 'endDate'] as $key) {
            $value = $request->getRequiredBodyParam('original'.ucfirst($key));
            if (!\is_string($value)) {
                throw new BadRequestHttpException();
            }
            $expected[$key] = Db::prepareDateForDb($this->parseStart($value));
        }
        $targetCalendarId = filter_var($request->getBodyParam('calendarId', $calendarId), \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $targetCalendarId || !isset($this->manageableCalendars('status')[$targetCalendarId])) {
            throw new ForbiddenHttpException();
        }
        $start = $request->getBodyParam('start', '');
        if (!\is_string($start)) {
            throw new BadRequestHttpException();
        }

        try {
            $reason = $this->requestedBookingReason($status, $request->getBodyParam('declineReason'));
            $token = (new BookingHistory(Calendar::getInstance()->bookings))->moderate($id, $status, $expected, '' !== $start ? $this->parseStart($start) : null, $targetCalendarId, $reason);
        } catch (\RuntimeException $exception) {
            return $this->asFailure($exception->getMessage());
        }

        return $this->asSuccess(Calendar::t('Booking status saved.'), ['success' => true, 'historyToken' => $token, 'bookingStatus' => $status]);
    }

    public function actionModerateSelectedRequests(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $this->requireAcceptsJson();
        $request = \Craft::$app->request;
        $status = $request->getRequiredBodyParam('bookingStatus');
        $selection = $request->getRequiredBodyParam('requests');
        if (!\in_array($status, [Booking::CONFIRMED, Booking::DECLINED], true) || !\is_array($selection) || !$selection || \count($selection) > 50) {
            throw new BadRequestHttpException();
        }

        $expected = [];
        foreach ($selection as $row) {
            if (!\is_array($row)) {
                throw new BadRequestHttpException();
            }
            $id = filter_var($row['bookingId'] ?? null, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $calendarId = filter_var($row['originalCalendarId'] ?? null, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $start = $row['originalStartDate'] ?? null;
            $end = $row['originalEndDate'] ?? null;
            if (false === $id || false === $calendarId || isset($expected[$id]) || !\is_string($start) || !\is_string($end)) {
                throw new BadRequestHttpException();
            }
            $expected[$id] = [
                'calendarId' => $calendarId,
                'bookingStatus' => Booking::REQUESTED,
                'startDate' => Db::prepareDateForDb($this->parseStart($start)),
                'endDate' => Db::prepareDateForDb($this->parseStart($end)),
            ];
        }

        $reason = $this->requestedBookingReason($status, $request->getBodyParam('declineReason'));

        return $this->asJson((new BookingHistory(Calendar::getInstance()->bookings))->moderateSelected($expected, $status, $reason));
    }

    /** Refresh visible warnings after a status change without replacing the list controls. */
    public function actionRequestWarnings(): Response
    {
        $calendars = $this->manageableCalendars();
        $ids = \Craft::$app->request->getRequiredQueryParam('bookingIds');
        if (!\is_array($ids) || !$ids || \count($ids) > 50) {
            throw new BadRequestHttpException();
        }
        foreach ($ids as &$id) {
            $id = filter_var($id, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (false === $id) {
                throw new BadRequestHttpException();
            }
        }
        unset($id);
        $bookings = Booking::find()->id(array_unique($ids))->calendarId(array_keys($calendars))->status(null)->bookingStatus(Booking::REQUESTED)->all();
        \Craft::$app->response->headers->set('Cache-Control', 'no-store');

        return $this->asJson(['unavailableRequestIds' => array_keys(Calendar::getInstance()->bookings->unavailableRequestIds($bookings, $calendars))]);
    }

    public function actionEdit(?int $bookingId = null): Response
    {
        $this->requireCpRequest();
        $calendars = $this->manageableCalendars($bookingId ? 'view' : 'create');
        $booking = $bookingId ? Booking::find()->id($bookingId)->one() : new Booking();
        if (!$booking) {
            throw new NotFoundHttpException();
        }
        if ($bookingId && !isset($calendars[$booking->calendarId])) {
            throw new ForbiddenHttpException();
        }
        if (!$bookingId) {
            $calendarId = (int) \Craft::$app->request->getQueryParam('calendarId', array_key_first($calendars));
            if (!isset($calendars[$calendarId])) {
                throw new ForbiddenHttpException();
            }
            $booking->calendarId = $calendarId;
            $settings = $calendars[$calendarId]->getSchedulingSettings();
            $start = \Craft::$app->request->getQueryParam('start');
            if ($start) {
                $booking->startDate = $this->parseStart($start);
                $booking->startDate = $booking->startDate->setTimestamp($booking->startDate->getTimestamp() - (int) $booking->startDate->format('s'));
                $booking->endDate = $booking->startDate->setTimestamp($booking->startDate->getTimestamp() + $settings->duration * 60);
                $available = Calendar::getInstance()->bookings->availableSlots($calendars[$calendarId], $booking->startDate->setTimezone(new \DateTimeZone($settings->timezone))->format('Y-m-d'), false);
                if (!array_filter($available, static fn ($slot) => (new \DateTimeImmutable($slot['start']))->getTimestamp() === $booking->startDate->getTimestamp())) {
                    $booking->addError('startDate', Calendar::t('This time is unavailable. Check opening hours, exceptions, and existing bookings.'));
                }
            } else {
                $slot = Calendar::getInstance()->bookings->nextAvailableSlot($calendars[$calendarId]);
                if ($slot) {
                    $booking->startDate = new \DateTimeImmutable($slot['start']);
                    $booking->endDate = new \DateTimeImmutable($slot['end']);
                } else {
                    $booking->addError('startDate', Calendar::t('No available booking times were found within this calendar’s booking window. Check its opening hours, exceptions, and existing bookings.'));
                }
            }
        }

        return $this->renderEdit($booking);
    }

    public function actionSave(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $calendars = $this->manageableCalendars();
        $request = \Craft::$app->request;
        $id = (int) $request->getBodyParam('bookingId');
        $booking = $id ? Booking::find()->id($id)->one() : new Booking();
        if (!$booking || ($id && !isset($calendars[$booking->calendarId]))) {
            throw new ForbiddenHttpException();
        }
        $service = Calendar::getInstance()->bookings;
        if ($id) {
            $service->assertPermission($booking->getCalendar(), 'edit');
        }
        $previous = $id ? $booking->getRecordData() : null;
        $calendarId = (int) $request->getRequiredBodyParam('calendarId');
        if (!isset($calendars[$calendarId])) {
            throw new ForbiddenHttpException();
        }
        $booking->calendarId = $calendarId;
        $service->assertPermission($booking->getCalendar(), $id ? 'edit' : 'create');
        $zone = new \DateTimeZone($calendars[$calendarId]->getSchedulingSettings()->timezone);
        foreach (['startDate', 'endDate'] as $key) {
            $value = (string) $request->getRequiredBodyParam($key);
            if (preg_match('/(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
                $parsed = $this->parseStart($value);
            } else {
                $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, $zone);
                if (!$parsed || $parsed->format('Y-m-d\TH:i') !== $value) {
                    throw new BadRequestHttpException(Calendar::t('Choose valid booking dates and times.'));
                }
            }
            $booking->{$key} = $parsed;
        }
        foreach (['customerName', 'customerEmail', 'notes', 'bookingStatus'] as $key) {
            $booking->{$key} = trim((string) $request->getBodyParam($key, ''));
        }
        if (!$service->canSaveChanges($booking, $previous)) {
            throw new ForbiddenHttpException();
        }
        $statusReason = '';
        if ($booking->bookingStatus !== ($previous['bookingStatus'] ?? null) && $this->acceptsStatusReason($booking->bookingStatus)) {
            $key = $request->getBodyParam('statusReason', $request->getBodyParam('cancellationReason'));
            $booking->applyStatusReason($this->requestedBookingReason($booking->bookingStatus, $key));
            $statusReason = $key ?? '';
        }
        $booking->setScenario(Booking::SCENARIO_LIVE);
        $booking->setFieldValuesFromRequest('fields');
        if (Calendar::getInstance()->bookings->save($booking)) {
            \Craft::$app->session->setNotice(Calendar::t('Booking saved.'));

            return $this->redirectToPostedUrl($booking);
        }
        \Craft::$app->session->setError(Calendar::t('Could not save booking.'));

        return $this->renderEdit($booking, $previous, $statusReason, saveFailed: true);
    }

    public function actionSetStatus(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $request = \Craft::$app->request;
        $booking = \Craft::$app->getElements()->getElementById((int) $request->getRequiredBodyParam('bookingId'), Booking::class);
        $service = Calendar::getInstance()->bookings;
        if (!$booking instanceof Booking || !$service->can($booking->getCalendar(), 'status')) {
            throw new ForbiddenHttpException();
        }
        $status = $request->getRequiredBodyParam('bookingStatus');
        if (!\is_string($status) || !isset(Booking::statusOptions()[$status])) {
            throw new BadRequestHttpException(Calendar::t('Choose a valid booking status.'));
        }
        if ($booking->bookingStatus !== $status) {
            $booking->bookingStatus = $status;
            if ($this->acceptsStatusReason($status)) {
                $booking->applyStatusReason($this->requestedBookingReason($status, $request->getBodyParam('statusReason', $request->getBodyParam('cancellationReason'))));
            }
            if (!$service->save($booking)) {
                return $this->asJson(['success' => false, 'message' => implode(' ', $booking->getErrorSummary(true)) ?: Calendar::t('Could not save booking status.')]);
            }
        }

        $data = ['success' => true, 'bookingStatus' => $booking->bookingStatus];
        if ($booking->dateUpdated) {
            $formatter = \Craft::$app->getFormatter();
            $data['updated'] = [
                'iso' => $booking->dateUpdated->format(\DATE_ATOM),
                'date' => $formatter->asDate($booking->dateUpdated->getTimestamp(), 'medium'),
                'time' => DateFormatHelper::compactTimeLabel($formatter->asTime($booking->dateUpdated->getTimestamp(), DateFormatHelper::get(DateFormatHelper::TYPE_TIME, length: 'short'))),
            ];
        }

        return $this->asJson($data);
    }

    public function actionDelete(): Response
    {
        $booking = $this->lifecycleBooking(false);

        try {
            $success = $this->moveBookingToTrash($booking, $this->postedTrashOptions());
        } catch (BookingConflictException $exception) {
            return $this->asJson(['success' => false, 'message' => $exception->getMessage()]);
        }
        if (!$success) {
            return $this->asJson(['success' => false, 'message' => Calendar::t('Could not delete booking.')]);
        }

        return $this->asJson(['success' => true]);
    }

    public function actionRestore(): Response
    {
        $booking = $this->lifecycleBooking(true);

        try {
            $success = \Craft::$app->getElements()->restoreElement($booking);
        } catch (BookingConflictException $exception) {
            return $this->asJson(['success' => false, 'message' => $exception->getMessage()]);
        }
        if (!$success) {
            return $this->asJson(['success' => false, 'message' => implode(' ', $booking->getErrorSummary(true)) ?: Calendar::t('Could not restore booking.')]);
        }

        return $this->asJson(['success' => true]);
    }

    public function actionDeleteSelected(): Response
    {
        return $this->changeSelectedBookings(false);
    }

    public function actionSetStatusSelected(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $request = \Craft::$app->request;
        $status = $request->getRequiredBodyParam('bookingStatus');
        if (!\is_string($status) || !isset(Booking::statusOptions()[$status])) {
            throw new BadRequestHttpException(Calendar::t('Choose a valid booking status.'));
        }
        $bookings = $this->selectedLifecycleBookings(false, 'status');
        $service = Calendar::getInstance()->bookings;
        $reason = $this->acceptsStatusReason($status)
            ? $this->requestedBookingReason($status, $request->getBodyParam('statusReason', $request->getBodyParam('cancellationReason')))
            : null;
        $completedIds = [];
        $errors = [];
        foreach ($bookings as $booking) {
            $previous = $booking->bookingStatus;
            if ($previous === $status) {
                $completedIds[] = $booking->id;

                continue;
            }
            $booking->bookingStatus = $status;
            $booking->applyStatusReason($reason);
            if ($service->save($booking)) {
                $completedIds[] = $booking->id;
            } else {
                $booking->bookingStatus = $previous;
                $errors[] = ['bookingId' => $booking->id, 'customer' => $booking->customerName, 'message' => implode(' ', $booking->getErrorSummary(true)) ?: Calendar::t('Could not save booking status.')];
            }
        }

        return $this->asJson(['success' => !$errors, 'completedIds' => $completedIds, 'errors' => $errors]);
    }

    public function actionRestoreSelected(): Response
    {
        return $this->changeSelectedBookings(true);
    }

    public function actionMove(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $request = \Craft::$app->request;
        $booking = Booking::find()->id((int) $request->getRequiredBodyParam('bookingId'))->one();
        if (!$booking || !Calendar::getInstance()->bookings->can($booking->getCalendar(), 'reschedule')) {
            throw new ForbiddenHttpException();
        }
        if ((int) $request->getBodyParam('calendarId', $booking->calendarId) !== (int) $booking->calendarId) {
            throw new BadRequestHttpException();
        }

        try {
            $start = Schedule::moveStart(
                (string) $request->getRequiredBodyParam('date'),
                $request->getRequiredBodyParam('minute'),
                $request->getBodyParam('timezone', $booking->getCalendar()->getSchedulingSettings()->timezone),
            );
        } catch (\InvalidArgumentException) {
            throw new BadRequestHttpException();
        }

        try {
            $token = (new BookingHistory(Calendar::getInstance()->bookings))->move((int) $booking->id, $start);
        } catch (\RuntimeException $exception) {
            return $this->asJson(['success' => false, 'message' => $exception->getMessage()]);
        }

        return $this->asJson(['success' => true, 'historyToken' => $token]);
    }

    public function actionHistory(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $request = \Craft::$app->request;
        $direction = (string) $request->getRequiredBodyParam('direction');
        $history = new BookingHistory(Calendar::getInstance()->bookings);
        $tokens = $request->getBodyParam('tokens');
        if ($tokens !== null) {
            if (!\in_array($direction, ['undo', 'redo'], true) || !\is_array($tokens) || !$tokens || \count($tokens) > 50) {
                throw new BadRequestHttpException();
            }
            foreach ($tokens as $token) {
                if (!\is_string($token) || !preg_match('/^[A-Za-z0-9_-]{40}$/D', $token)) {
                    throw new BadRequestHttpException();
                }
            }

            return $this->asJson(['success' => true] + $history->replaySelectedDeclines(array_unique($tokens), $direction));
        }

        try {
            $history->replay((string) $request->getRequiredBodyParam('token'), $direction);
        } catch (\RuntimeException $exception) {
            return $this->asJson(['success' => false, 'message' => $exception->getMessage()]);
        }

        return $this->asJson(['success' => true]);
    }

    public function actionSlots(): Response
    {
        $calendar = $this->publicCalendar((int) \Craft::$app->request->getRequiredQueryParam('calendarId'));
        $date = (string) \Craft::$app->request->getRequiredQueryParam('date');
        if (!Availability::validDate($date)) {
            throw new BadRequestHttpException();
        }
        \Craft::$app->response->headers->set('Cache-Control', 'no-store');

        return $this->asJson(['slots' => Calendar::getInstance()->bookings->availableSlots($calendar, $date), 'timezone' => $calendar->getSchedulingSettings()->timezone]);
    }

    public function actionAvailableSlots(): Response
    {
        $calendars = $this->manageableCalendars();
        $request = \Craft::$app->request;
        $calendarId = (int) $request->getRequiredQueryParam('calendarId');
        if (!isset($calendars[$calendarId])) {
            throw new ForbiddenHttpException();
        }
        $date = (string) $request->getRequiredQueryParam('date');
        if (!Availability::validDate($date)) {
            throw new BadRequestHttpException();
        }
        $bookingId = (int) $request->getQueryParam('bookingId');
        $booking = null;
        $duration = null;
        if ($bookingId) {
            $booking = Booking::find()->id($bookingId)->one();
            if (!$booking || !isset($calendars[$booking->calendarId])) {
                throw new ForbiddenHttpException();
            }
            $duration = (int) (($booking->endDate->getTimestamp() - $booking->startDate->getTimestamp()) / 60);
        }
        \Craft::$app->response->headers->set('Cache-Control', 'no-store');

        $calendar = $calendars[$calendarId];
        $settings = $calendar->getSchedulingSettings();
        $includeBooked = filter_var($request->getQueryParam('includeBooked', false), \FILTER_VALIDATE_BOOLEAN);
        $timezone = $settings->timezone;
        $formatter = clone \Craft::$app->getFormatter();
        $formatter->timeZone = $timezone;
        $zone = new \DateTimeZone($timezone);
        $now = new \DateTimeImmutable('now', $zone);
        $pastDate = $date < $now->format('Y-m-d');
        $slots = Calendar::getInstance()->bookings->availableSlots($calendar, $date, false, $bookingId ?: null, $duration, $includeBooked, $now);
        foreach ($slots as &$slot) {
            $slot['timezoneAbbreviation'] = TimezoneHelper::abbreviation($slot['start'], $timezone);
        }
        unset($slot);

        return $this->asJson([
            'slots' => $slots,
            'timezone' => $timezone,
            'dateLabel' => $formatter->asDate((new \DateTimeImmutable($date, $zone))->getTimestamp(), 'medium'),
            'pastDate' => $pastDate,
            'originalTimePassed' => ($booking?->startDate ?? $now) < $now,
            'closures' => $includeBooked && !$pastDate ? array_map(static fn (array $gap) => [
                'start' => $gap['start']->format(\DATE_ATOM),
                'label' => Calendar::t('Closed {time}', ['time' => DateFormatHelper::formatTimeRange($gap['start'], $gap['end'], $timezone)]),
            ], Availability::openingGaps($settings->toArray(), $date)) : [],
        ]);
    }

    public function actionRequest(): ?Response
    {
        $this->requireSiteRequest();
        $this->requirePostRequest();
        BookingManagement::protectResponse(\Craft::$app->getResponse());
        $request = \Craft::$app->request;
        $calendar = $this->publicCalendar((int) $request->getRequiredBodyParam('calendarId'));
        $settings = $calendar->getSchedulingSettings();
        if ($request->getBodyParam('bookingWebsite') || !(new BookingRateLimit())->consume((string) $request->getUserIP())) {
            throw new TooManyRequestsHttpException(Calendar::t('Please try again later.'));
        }
        $booking = new Booking();
        $booking->calendarId = $calendar->id;
        $booking->customerSiteId = \Craft::$app->getSites()->getCurrentSite()->id;
        $booking->startDate = $this->parseStart((string) $request->getRequiredBodyParam('start'));
        $booking->endDate = $booking->startDate->setTimestamp($booking->startDate->getTimestamp() + $settings->duration * 60);
        $booking->bookingStatus = $settings->requireApproval ? Booking::REQUESTED : Booking::CONFIRMED;
        foreach (['customerName', 'customerEmail'] as $key) {
            $booking->{$key} = trim((string) $request->getBodyParam($key, ''));
        }
        $captcha = new Captcha();
        $spamSettings = Calendar::getInstance()->settings->getSettingsModel();
        $captchaConfig = $captcha->getClientConfig($spamSettings);
        $token = $request->getBodyParam('captchaToken', $request->getBodyParam('bookingCaptchaToken', $captchaConfig ? $request->getBodyParam($captchaConfig['responseField']) : null));
        $assessment = $captcha->assess($spamSettings, $token, $request->getUserIP(), userAgent: $request->getUserAgent());
        $quarantine = $assessment->canQuarantine() && $spamSettings->captchaQuarantineBookings;
        if (CaptchaResult::Passed !== $assessment && !$quarantine) {
            $booking->addError(
                'bookingCaptchaToken',
                $spamSettings->getCustomBookingCaptchaErrorMessage() ?? Calendar::t('Please complete the spam protection check and try again.'),
            );
        }
        $postedFields = (array) $request->getBodyParam('fields', []);
        $publicValues = [];
        foreach (Calendar::getInstance()->bookings->getPublicFields() as $uid => $element) {
            $handle = $element->getField()->handle;
            $value = $postedFields[$handle] ?? null;
            $publicValues[$uid] = $value;
            $booking->setFieldValue($handle, $value);
            if ($element->required && $element->getField()->isValueEmpty($booking->getFieldValue($handle), $booking)) {
                $booking->addError('field:'.$handle, Calendar::t('{field} is required.', ['field' => $element->getField()->name]));
            }
        }
        if ($booking->hasErrors('bookingCaptchaToken')) {
            return $this->asFailure(Calendar::t('Could not submit booking.'), ['errors' => $booking->getErrors()], ['booking' => $booking]);
        }
        $date = $booking->startDate->setTimezone(new \DateTimeZone($settings->timezone))->format('Y-m-d');
        $available = false;
        foreach (Calendar::getInstance()->bookings->availableSlots($calendar, $date) as $slot) {
            if ((new \DateTimeImmutable($slot['start']))->getTimestamp() === $booking->startDate->getTimestamp()) {
                $available = true;

                break;
            }
        }
        if (!$available) {
            $booking->addError('startDate', Calendar::t('This time is no longer available. Please choose another time.'));
        }
        if ($quarantine && !$booking->hasErrors() && $booking->validate() && (new BookingSpam())->quarantine($booking, $publicValues, $assessment)) {
            return $this->asSuccess(Calendar::t('Your booking request has been received. Your time is reserved only after confirmation.'), ['confirmed' => false]);
        }
        if ($quarantine || !$available || $booking->hasErrors() || !Calendar::getInstance()->bookings->save($booking)) {
            return $this->asFailure(Calendar::t('Could not submit booking.'), ['errors' => $booking->getErrors()], ['booking' => $booking]);
        }

        return $this->asSuccess($settings->requireApproval ? Calendar::t('Your booking request has been received. Your time is reserved only after confirmation.') : Calendar::t('Your booking is confirmed.'), [
            'confirmed' => !$settings->requireApproval,
            'manageUrl' => BookingManagement::urlForBooking($booking, $calendar),
        ]);
    }

    public function actionManage(): Response
    {
        $this->requireSiteRequest();
        BookingManagement::protectResponse(\Craft::$app->getResponse());
        $request = \Craft::$app->getRequest();
        $service = Calendar::getInstance()->bookings;
        if (!$request->getIsPost()) {
            if (!$request->getIsGet()) {
                throw new MethodNotAllowedHttpException();
            }

            $view = \Craft::$app->getView();
            $assets = $view->getAssetManager();
            $pickerAssets = __DIR__.'/../codepack/assets';
            $view->registerCssFile($assets->getPublishedUrl($pickerAssets.'/css/date-picker.css', true));
            $view->registerJsFile($assets->getPublishedUrl($pickerAssets.'/js/date-picker.js', true), [
                'position' => View::POS_END,
                'data-choose-date' => \Craft::t('app', 'Choose a date'),
                'data-previous-month' => \Craft::t('app', 'Previous month'),
                'data-next-month' => \Craft::t('app', 'Next month'),
                'data-clear' => \Craft::t('app', 'Clear'),
                'data-today' => \Craft::t('app', 'Today'),
            ]);

            return $this->renderTemplate('calendar/bookings/manage', [
                'managementForm' => new Markup($service->renderCustomerManagement(
                    $request->getQueryParam('bookingKey'),
                    ['showActionChooser' => true],
                ), 'UTF-8'),
            ], View::TEMPLATE_MODE_CP);
        }

        $token = $request->getBodyParam('bookingKey');
        $action = $request->getBodyParam('change');
        $snapshot = $request->getBodyParam('snapshot');
        $reason = $request->getBodyParam('reason', '');
        if (!\in_array($action, ['cancel', 'reschedule'], true) || !\is_string($snapshot) || !\is_string($reason) || mb_strlen($reason) > 1000) {
            throw new BadRequestHttpException();
        }
        $start = 'reschedule' === $action ? $request->getBodyParam('start') : null;
        if ('reschedule' === $action && !\is_string($start)) {
            throw new BadRequestHttpException(Calendar::t('Choose a valid timeslot.'));
        }
        $booking = $service->customerBooking($token);
        $error = false;

        try {
            $booking = $service->manageCustomerBooking($token, $action, $snapshot, trim($reason), $start === null ? null : $this->parseStart($start));
            $message = match (true) {
                'cancel' === $action => Calendar::t('Your booking was cancelled.'),
                Booking::REQUESTED === $booking->bookingStatus => Calendar::t('Your new time is awaiting approval. It will be reserved once it’s confirmed.'),
                default => Calendar::t('Your booking was rescheduled.'),
            };
        } catch (BadRequestHttpException|BookingConflictException $exception) {
            $error = true;
            $message = $exception->getMessage();
        }
        \Craft::$app->getSession()->setFlash('calendar-booking-management-'.$booking->id, ['message' => $message, 'error' => $error, 'action' => $action]);

        return $this->redirect(BookingManagement::url($booking->getCalendar(), $token, \Craft::$app->getSites()->getCurrentSite()->id), 303);
    }

    public function actionManagementSlots(): Response
    {
        $this->requireSiteRequest();
        $request = \Craft::$app->getRequest();
        if (!$request->getIsGet()) {
            throw new MethodNotAllowedHttpException();
        }
        $date = $request->getRequiredQueryParam('date');
        if (!\is_string($date) || !Availability::validDate($date)) {
            throw new BadRequestHttpException();
        }
        BookingManagement::protectResponse(\Craft::$app->getResponse());
        $service = Calendar::getInstance()->bookings;
        $booking = $service->customerBooking($request->getQueryParam('bookingKey'));

        return $this->asJson(['slots' => $service->customerSlots($booking, $date)]);
    }

    public function actionFields(): Response
    {
        $this->requireCpRequest();
        $this->requireAdmin();
        $this->requireSchedulingAdminChanges();

        $bookings = Calendar::getInstance()->bookings;

        return $this->renderTemplate('calendar/settings/_booking-fields', [
            'fieldLayout' => $bookings->getFieldLayout(),
            'availablePublicFields' => $bookings->getAvailablePublicFields(),
            'publicFieldUids' => array_keys($bookings->getPublicFields()),
        ]);
    }

    public function actionNotifications(): Response
    {
        $this->requireCpRequest();
        $this->requireAdmin();
        $this->requireSchedulingAdminChanges();

        return $this->renderNotificationSettings(BookingNotificationSettings::fromProjectConfig());
    }

    public function actionSaveNotifications(): Response
    {
        $this->requireCpRequest();
        $this->requireAdmin();
        $this->requireSchedulingAdminChanges();
        $this->requirePostRequest();
        $settings = $this->postedNotificationSettings();
        if (!$settings->validate()) {
            return $this->renderNotificationSettings($settings);
        }
        \Craft::$app->getProjectConfig()->set(BookingNotificationSettings::PATH, $settings->templates);
        \Craft::$app->getSession()->setNotice(Calendar::t('Notification templates saved.'));

        return $this->redirect(UrlHelper::cpUrl('calendar/settings/booking-notifications'));
    }

    public function actionPreviewNotification(): Response
    {
        $this->requireCpRequest();
        $this->requireAdmin();
        $this->requireSchedulingAdminChanges();
        $this->requirePostRequest();
        $this->requireAcceptsJson();
        $audience = \Craft::$app->request->getBodyParam('audience');
        if (!\in_array($audience, BookingNotificationSettings::AUDIENCES, true)) {
            throw new BadRequestHttpException();
        }
        $template = \Craft::$app->request->getBodyParam('template', 'status');
        if (!\in_array($template, ['status', 'rescheduled'], true)) {
            throw new BadRequestHttpException();
        }
        $rescheduled = 'rescheduled' === $template;
        $status = \Craft::$app->request->getBodyParam('bookingStatus', $rescheduled ? Booking::CONFIRMED : Booking::REQUESTED);
        $confirmedAtDifferentTime = !$rescheduled && 'requester' === $audience && 'confirmed-at-different-time' === $status;
        if ($confirmedAtDifferentTime) {
            $status = Booking::CONFIRMED;
        }
        $statuses = $rescheduled ? [Booking::REQUESTED, Booking::CONFIRMED] : array_keys(Booking::statusOptions());
        if (!\in_array($status, $statuses, true)) {
            throw new BadRequestHttpException();
        }
        $settings = $this->postedNotificationSettings();
        if (!$settings->validate()) {
            return $this->asFailure(Calendar::t('Could not preview notification.'), ['errors' => $settings->getErrors()]);
        }

        try {
            $variables = BookingNotifications::sampleVariables($audience, $status, Cp::requestedSite()?->language, $rescheduled || $confirmedAtDifferentTime);
            $reason = 'requester' === $audience ? match ($status) {
                Booking::DECLINED => Calendar::t('{resource} will be closed at the requested time. Please choose another date.', ['resource' => $variables['calendar']['name']]),
                Booking::CANCELLED => Calendar::t('Your booking was cancelled because {resource} needs maintenance. Please choose another date.', ['resource' => $variables['calendar']['name']]),
                default => null,
            } : null;
            $message = BookingNotifications::render($settings->getTemplates($rescheduled)[$audience], $variables, $reason);
        } catch (\Throwable) {
            return $this->asFailure(Calendar::t('Could not preview notification. Check the template variables and Twig syntax.'));
        }

        return $this->asSuccess(data: ['success' => true, 'subject' => $message['subject'], 'html' => $message['htmlBody']]);
    }

    public function actionSaveFields(): Response
    {
        $this->requireCpRequest();
        $this->requireAdmin();
        $this->requireSchedulingAdminChanges();
        $this->requirePostRequest();
        $layout = \Craft::$app->fields->assembleLayoutFromPost();
        $layout->type = Booking::class;
        $layout->uid = Calendar::getInstance()->bookings->getFieldLayout()->uid ?: StringHelper::UUID();
        \Craft::$app->projectConfig->set(BookingFieldLayoutProjectConfig::PATH, ['uid' => $layout->uid] + ($layout->getConfig() ?? ['tabs' => []]));
        $publicUids = array_values(array_intersect((array) \Craft::$app->request->getBodyParam('publicFields', []), array_keys(Calendar::getInstance()->bookings->getAvailablePublicFields())));
        \Craft::$app->projectConfig->set('solspace.calendar.bookingPublicFields', $publicUids);
        \Craft::$app->session->setNotice(Calendar::t('Booking fields saved.'));

        return $this->redirect(UrlHelper::cpUrl('calendar/settings/booking-fields'));
    }

    public function actionSchedule(): Response
    {
        $calendars = $this->manageableCalendars();
        $request = \Craft::$app->request;
        $selection = $request->getQueryParam('calendarIds', $request->getQueryParam('calendarId', 'all'));

        try {
            $calendarIds = Schedule::calendarIds($calendars, $selection);
        } catch (\OutOfBoundsException) {
            throw new ForbiddenHttpException();
        } catch (\InvalidArgumentException) {
            throw new BadRequestHttpException();
        }
        $calendarId = $calendarIds[0];
        $calendar = $calendars[$calendarId];
        $calendarSelection = \count($calendarIds) === \count($calendars) ? 'all' : implode(',', $calendarIds);
        $staffTimezone = \Craft::$app->getFormatter()->timeZone;
        $timezones = Schedule::timezones($calendars, $staffTimezone);

        try {
            $scheduleTimezone = Schedule::timezoneSelection($timezones, $request->getQueryParam('timezone', 'auto'));
        } catch (\InvalidArgumentException) {
            throw new BadRequestHttpException();
        }
        $automaticTimezone = Schedule::displayTimezone(array_intersect_key($calendars, array_flip($calendarIds)), $staffTimezone);
        $zone = new \DateTimeZone('auto' !== $scheduleTimezone ? $scheduleTimezone : $automaticTimezone);
        $timezoneOptions = array_map(static fn ($timezone) => ['value' => $timezone, 'label' => TimezoneHelper::name($timezone).' ('.$timezone.')'], $timezones);
        $today = (new \DateTimeImmutable('now', $zone))->format('Y-m-d');
        $date = (string) $request->getQueryParam('date', $today);
        if (!Availability::validDate($date)) {
            throw new BadRequestHttpException();
        }
        $scheduleView = 'day' === \Craft::$app->request->getQueryParam('view') ? 'day' : 'week';
        $scheduleLayout = Calendar::getInstance()->settings->getSettingsModel()->getBookingScheduleLayout($request->getQueryParam('layout'));
        $start = new \DateTimeImmutable($date, $zone);
        if ('week' === $scheduleView) {
            $start = Schedule::weekStart($start, Calendar::getInstance()->settings->getFirstDayOfWeek());
        }
        $end = $start->modify('day' === $scheduleView ? '+1 day' : '+7 days');
        $bookings = Booking::find()->calendarId($calendarIds)->bookingStatus([Booking::REQUESTED, Booking::CONFIRMED])
            ->andWhere(['>', 'calendar_bookings.endDate', Db::prepareDateForDb($start)])
            ->andWhere(['<', 'calendar_bookings.startDate', Db::prepareDateForDb($end)])
            ->orderBy(['calendar_bookings.startDate' => \SORT_ASC])->all()
        ;
        $days = [];
        $calendarBookings = [];
        foreach ($bookings as $booking) {
            $calendarBookings[$booking->calendarId][] = $booking;
        }
        $slotCache = [];
        $availableSlots = static function (CalendarModel $resource, string $localDate) use (&$slotCache): array {
            return $slotCache[$resource->id][$localDate] ??= Calendar::getInstance()->bookings->availableSlots($resource, $localDate, false);
        };
        for ($day = $start; $day < $end; $day = $day->modify('+1 day')) {
            $columns = [];
            foreach ($calendarIds as $id) {
                $columns[] = Schedule::column($calendars[$id], $day, $calendarBookings[$id] ?? [], $availableSlots);
            }
            $days[] = ['date' => $day, 'columns' => $columns, 'combined' => 'combined' === $scheduleLayout ? Schedule::combined($columns) : null];
        }

        $notifications = BookingNotificationSettings::fromProjectConfig();
        $dayFormat = new \IntlDatePatternGenerator(\Craft::$app->getFormattingLocale()->id);

        return $this->renderTemplate('calendar/bookings/schedule', $this->variables() + [
            'unavailableRequestIds' => Calendar::getInstance()->bookings->unavailableRequestIds($bookings, $calendars),
            'requesterRescheduleEmailEnabled' => $notifications->shouldSend('requester', ['changed']),
            'adminRescheduleEmailEnabled' => $notifications->shouldSend('admin', ['changed']),
            'calendar' => $calendar, 'calendarId' => $calendarId, 'calendarIds' => $calendarIds, 'calendarSelection' => $calendarSelection, 'displayTimezone' => $zone->getName(), 'scheduleTimezone' => $scheduleTimezone, 'automaticTimezone' => $automaticTimezone, 'timezoneOptions' => $timezoneOptions, 'days' => $days, 'date' => $date, 'scheduleView' => $scheduleView, 'scheduleLayout' => $scheduleLayout,
            'today' => $today,
            'scheduleDayFormat' => 'icu:'.$dayFormat->getBestPattern('MMMd'),
            'previous' => $start->modify('day' === $scheduleView ? '-1 day' : '-7 days')->format('Y-m-d'), 'next' => $end->format('Y-m-d'),
        ]);
    }

    private function spamDetails(array $calendars): array
    {
        $id = filter_var(\Craft::$app->request->getRequiredQueryParam('spamId'), \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $id) {
            throw new BadRequestHttpException();
        }
        \Craft::$app->response->headers->set('Cache-Control', 'no-store');

        return (new BookingSpam())->details($id, array_keys($calendars))
            ?? throw new NotFoundHttpException(Calendar::t('This spam request is no longer available.'));
    }

    private function reviewSpam(bool $restore): ?Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $request = \Craft::$app->request;
        $selected = $request->getBodyParam('spamIds');
        $start = $restore && null === $selected ? $request->getBodyParam('start', '') : '';
        if (!\is_string($start)) {
            throw new BadRequestHttpException();
        }
        $replacement = '' !== $start ? $this->parseStart($start) : null;
        $ids = $selected ?? [$request->getRequiredBodyParam('spamId')];
        if (!\is_array($ids) || !$ids || \count($ids) > BookingSpam::PAGE_SIZE) {
            throw new BadRequestHttpException();
        }
        $validated = [];
        foreach ($ids as $id) {
            $id = filter_var($id, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (false === $id) {
                throw new BadRequestHttpException();
            }
            $validated[$id] = $id;
        }

        $calendars = $this->manageableCalendars($restore ? 'create' : 'delete');
        $spam = new BookingSpam();
        // Authorize all selected requests before changing any of them.
        $rows = $spam->find(array_values($validated), array_keys($calendars));
        if (\count($rows) !== \count($validated)) {
            throw new NotFoundHttpException();
        }

        $errors = [];
        foreach ($rows as $row) {
            $error = $restore
                ? $spam->restore($row, $replacement)
                : ($spam->discard($row) ? null : Calendar::t('This spam request is no longer available.'));
            if (null !== $error) {
                $errors[] = $error;
            }
        }
        $session = \Craft::$app->session;
        if (null === $selected) {
            if ($errors) {
                $session->setError($errors[0]);
            } else {
                $session->setNotice(Calendar::t($restore ? 'Request restored to Requests.' : 'Spam request deleted.'));
            }
        } else {
            $completed = \count($rows) - \count($errors);
            $message = Calendar::t($restore
                ? '{count, plural, one{# request restored to Requests.} other{# requests restored to Requests.}}'
                : '{count, plural, one{# spam request deleted.} other{# spam requests deleted.}}', ['count' => $completed]);
            if ($errors) {
                $message .= ' '.Calendar::t('{count, plural, one{# request could not be processed.} other{# requests could not be processed.}}', ['count' => \count($errors)]);
                $session->setError($message.' '.implode(' ', array_unique($errors)));
            } else {
                $session->setNotice($message);
            }
        }

        return $this->redirectToPostedUrl(default: UrlHelper::cpUrl('calendar/bookings/spam'));
    }

    private function requestedBookingReason(string $status, mixed $key): ?array
    {
        if (null === $key || '' === $key) {
            return null;
        }
        $settings = Calendar::getInstance()->getSettings();
        $options = match ($status) {
            Booking::DECLINED => $settings->getBookingDeclineReasonOptions(),
            Booking::CANCELLED => $settings->getBookingCancellationReasonOptions(),
            default => [],
        };
        if (!\is_string($key) || !isset($options[$key])) {
            throw new BadRequestHttpException(Calendar::t('This booking reason is no longer available. Reload the page and choose again.'));
        }

        return $options[$key];
    }

    private function acceptsStatusReason(string $status): bool
    {
        return Booking::DECLINED === $status || Booking::CANCELLED === $status;
    }

    private function renderEdit(Booking $booking, ?array $previous = null, string $statusReason = '', bool $saveFailed = false): Response
    {
        $service = Calendar::getInstance()->bookings;
        $canEdit = $service->can($booking->getCalendar(), $booking->id ? 'edit' : 'create');

        $variables = $this->variables();

        return $this->renderTemplate('calendar/bookings/edit', $variables + $this->statusReasonPreferences() + [
            'booking' => $booking,
            'bookingDateRules' => $this->staffPickerRules($variables['calendars']),
            'activity' => $booking->id ? BookingActivity::forBooking($booking->id) : [],
            'originalStatus' => $previous['bookingStatus'] ?? ($saveFailed ? Booking::REQUESTED : $booking->bookingStatus),
            'previous' => $previous,
            'statusReason' => $statusReason,
            'saveFailed' => $saveFailed,
            'fieldLayout' => $booking->getFieldLayout(),
            'canSaveBooking' => $canEdit,
            'canChooseTime' => $canEdit && (!$booking->id || $service->can($booking->getCalendar(), 'reschedule')),
            'canChangeStatus' => $canEdit && $service->can($booking->getCalendar(), 'status'),
            'canDeleteBooking' => $booking->id && $service->can($booking->getCalendar(), 'delete'),
        ]);
    }

    private function statusReasonPreferences(): array
    {
        $settings = Calendar::getInstance()->getSettings();
        $notifications = BookingNotificationSettings::fromProjectConfig();

        return [
            'declineReasonOptions' => $settings->getBookingDeclineReasonOptions(),
            'cancellationReasonOptions' => $settings->getBookingCancellationReasonOptions(),
            'requesterDeclineEmailEnabled' => $notifications->shouldSend('requester', [Booking::DECLINED]),
            'requesterCancellationEmailEnabled' => $notifications->shouldSend('requester', [Booking::CANCELLED]),
        ];
    }

    private function staffPickerRules(array $calendars): array
    {
        $now = new \DateTimeImmutable();

        return array_map(
            static fn (CalendarModel $calendar) => Availability::pickerRules($calendar->getSchedulingSettings()->toArray(), public: false, now: $now),
            $calendars,
        );
    }

    private function variables(): array
    {
        $calendars = $this->manageableCalendars();
        $capabilities = [];
        foreach ($calendars as $id => $calendar) {
            foreach (Calendar::BOOKING_PERMISSIONS as $action => $permission) {
                $capabilities[$id][$action] = Calendar::getInstance()->bookings->can($calendar, $action);
            }
        }

        return ['bookingPermissions' => $capabilities, 'creatableCalendarIds' => array_keys(array_filter($calendars, static fn ($calendar) => Calendar::getInstance()->bookings->can($calendar, 'create'))), 'calendars' => $calendars, 'statusOptions' => Booking::statusOptions(), 'bookingTimeFormat' => 'icu:'.DateFormatHelper::get(DateFormatHelper::TYPE_TIME, length: 'short'), 'crumbs' => [['label' => Calendar::getInstance()->name, 'url' => UrlHelper::cpUrl('calendar')], ['label' => Calendar::getInstance()->settings->getSettingsModel()->getBookingLabel(), 'url' => UrlHelper::cpUrl(Calendar::getInstance()->settings->getSettingsModel()->getBookingDefaultPath())]]];
    }

    private function lifecycleBooking(bool $trashed): Booking
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $id = filter_var(\Craft::$app->request->getRequiredBodyParam('bookingId'), \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $id) {
            throw new BadRequestHttpException();
        }

        return $this->findLifecycleBooking($id, $trashed, $trashed ? 'restore' : 'delete');
    }

    private function findLifecycleBooking(int $id, bool $trashed, string $action): Booking
    {
        $booking = \Craft::$app->getElements()->getElementById($id, Booking::class, \Craft::$app->getSites()->getPrimarySite()->id, ['trashed' => $trashed]);
        if (!$booking instanceof Booking || !Calendar::getInstance()->bookings->can($booking->getCalendar(), $action)) {
            throw new ForbiddenHttpException();
        }

        return $booking;
    }

    private function selectedLifecycleBookings(bool $trashed, ?string $action = null): array
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $ids = \Craft::$app->request->getRequiredBodyParam('bookingIds');
        if (!\is_array($ids) || !$ids || \count($ids) > 50) {
            throw new BadRequestHttpException();
        }
        $validatedIds = [];
        foreach ($ids as $id) {
            $id = filter_var($id, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (false === $id) {
                throw new BadRequestHttpException();
            }
            $validatedIds[$id] = $id;
        }

        // Authorize the entire selection before changing any elements.
        return array_map(fn (int $id) => $this->findLifecycleBooking($id, $trashed, $action ?? ($trashed ? 'restore' : 'delete')), array_values($validatedIds));
    }

    private function changeSelectedBookings(bool $restore): Response
    {
        $bookings = $this->selectedLifecycleBookings($restore);
        $elements = \Craft::$app->getElements();
        $trashOptions = $restore ? [] : $this->postedTrashOptions();
        $completedIds = [];
        $errors = [];
        foreach ($bookings as $booking) {
            try {
                $success = $restore ? $elements->restoreElement($booking) : $this->moveBookingToTrash($booking, $trashOptions);
                $message = $success ? '' : (implode(' ', $booking->getErrorSummary(true)) ?: Calendar::t($restore ? 'Could not restore booking.' : 'Could not delete booking.'));
            } catch (BadRequestHttpException|BookingConflictException $exception) {
                $success = false;
                $message = $exception->getMessage();
            }
            if ($success) {
                $completedIds[] = $booking->id;
            } else {
                $errors[] = ['bookingId' => $booking->id, 'customer' => $booking->customerName, 'message' => $message];
            }
        }

        return $this->asJson(['success' => !$errors, 'completedIds' => $completedIds, 'errors' => $errors]);
    }

    private function postedTrashOptions(): array
    {
        $options = \Craft::$app->request->getBodyParam('trashOptions') ?? [];
        if (!\is_array($options)) {
            throw new BadRequestHttpException();
        }

        return $options;
    }

    private function moveBookingToTrash(Booking $booking, array $options): bool
    {
        $decision = $options[$booking->id] ?? [];
        if (!\is_array($decision)) {
            throw new BadRequestHttpException();
        }
        if (\array_key_exists('status', $decision) && $decision['status'] !== $booking->bookingStatus) {
            throw new BookingConflictException(Calendar::t('This booking has changed. Reload the page before moving it to Trash.'));
        }
        $targetStatus = Booking::statusAfterTrash($booking->bookingStatus);
        $changesStatus = $targetStatus !== $booking->bookingStatus;
        $reason = $changesStatus ? $this->requestedBookingReason($targetStatus, $decision['reason'] ?? null) : null;
        $sendEmail = $changesStatus && \in_array($decision['sendEmail'] ?? false, [true, 1, '1'], true);

        return Calendar::getInstance()->bookings->moveToTrash($booking, $reason, $sendEmail);
    }

    private function manageableCalendars(string $action = 'view'): array
    {
        $this->requireCpRequest();
        $calendars = Calendar::getInstance()->bookings->getManageableCalendars($action);
        if (!$calendars) {
            throw new ForbiddenHttpException();
        }

        return $calendars;
    }

    private function publicCalendar(int $id): CalendarModel
    {
        return Calendar::getInstance()->bookings->getPublicCalendars()[$id] ?? throw new NotFoundHttpException();
    }

    private function requireSchedulingAdminChanges(): void
    {
        if (!\Craft::$app->getConfig()->getGeneral()->allowAdminChanges) {
            throw new ForbiddenHttpException();
        }
    }

    private function renderNotificationSettings(BookingNotificationSettings $settings): Response
    {
        return $this->renderTemplate('calendar/settings/_booking-notifications', [
            'notificationSettings' => $settings,
            'statusOptions' => Booking::statusOptions(),
        ]);
    }

    private function postedNotificationSettings(): BookingNotificationSettings
    {
        $templates = \Craft::$app->request->getBodyParam('templates', []);
        if (!\is_array($templates)) {
            throw new BadRequestHttpException();
        }

        return new BookingNotificationSettings(['templates' => $templates]);
    }

    private function parseStart(string $value): \DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
            throw new BadRequestHttpException(Calendar::t('Choose a valid timeslot.'));
        }

        try {
            $date = new \DateTimeImmutable($value);
            if ($date->format('Y-m-d\TH:i:s') !== substr($value, 0, 19)) {
                throw new \InvalidArgumentException();
            }

            return $date;
        } catch (\Throwable) {
            throw new BadRequestHttpException(Calendar::t('Choose a valid timeslot.'));
        }
    }
}
