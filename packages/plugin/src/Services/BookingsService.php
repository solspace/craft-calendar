<?php

namespace Solspace\Calendar\Services;

use craft\base\Component;
use craft\db\Query;
use craft\db\Table;
use craft\elements\User;
use craft\fields\Checkboxes;
use craft\fields\Dropdown;
use craft\fields\Number;
use craft\fields\PlainText;
use craft\fields\RadioButtons;
use craft\helpers\Db;
use craft\helpers\Json;
use craft\helpers\Queue;
use craft\helpers\StringHelper;
use craft\helpers\UrlHelper;
use craft\models\FieldLayout;
use craft\web\View;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Jobs\SendBookingNotification;
use Solspace\Calendar\Library\Helpers\DateFormatHelper;
use Solspace\Calendar\Library\Scheduling\Availability;
use Solspace\Calendar\Library\Scheduling\BookingActivity;
use Solspace\Calendar\Library\Scheduling\BookingConflictException;
use Solspace\Calendar\Library\Scheduling\BookingManagement;
use Solspace\Calendar\Library\Scheduling\BookingNotifications;
use Solspace\Calendar\Models\BookingNotificationSettings;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\SchedulingSettings;
use Solspace\Calendar\Records\CalendarRecord;
use yii\db\Expression;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

class BookingsService extends Component
{
    private array $notificationChanges = [];

    public function canManage(?CalendarModel $calendar, ?User $user = null): bool
    {
        if (!$calendar?->getIsScheduling() || !Calendar::getInstance()->isPro()) {
            return false;
        }
        $user ??= \Craft::$app->getUser()->getIdentity();

        return $user && ($user->admin || $user->can(Calendar::PERMISSION_BOOKINGS) || $user->can(Calendar::PERMISSION_BOOKINGS_INDIVIDUAL.':'.$calendar->uid));
    }

    public function can(?CalendarModel $calendar, string $action = 'view', ?User $user = null): bool
    {
        if (!isset(Calendar::BOOKING_PERMISSIONS[$action])) {
            throw new \InvalidArgumentException('Unknown booking action.');
        }
        if (!$calendar?->getIsScheduling() || !Calendar::getInstance()->isPro()) {
            return false;
        }
        if ($this->canManage($calendar, $user)) {
            return true;
        }
        $user ??= \Craft::$app->getUser()->getIdentity();
        if (!$user) {
            return false;
        }
        $view = Calendar::PERMISSION_BOOKINGS_VIEW;
        if (!$user->can($view) && !$user->can($view.':'.$calendar->uid)) {
            return false;
        }
        $permission = Calendar::BOOKING_PERMISSIONS[$action];

        return 'view' === $action || $user->can($permission) || $user->can($permission.':'.$calendar->uid);
    }

    /** Defaults to resources readable by staff; mutation callers request an explicit action. */
    public function getManageableCalendars(string $action = 'view'): array
    {
        if (!Calendar::getInstance()->isPro()) {
            return [];
        }

        return array_filter(Calendar::getInstance()->calendars->getAllCalendars(), fn ($calendar) => $this->can($calendar, $action));
    }

    public function assertPermission(?CalendarModel $calendar, string $action, ?User $user = null): void
    {
        if (!$this->can($calendar, $action, $user)) {
            throw new ForbiddenHttpException();
        }
    }

    /** Validate the actual changes, including both ends of a move between resources. */
    public function canSaveChanges(Booking $booking, ?array $previous, ?User $user = null): bool
    {
        $target = $booking->getCalendar();
        if (!$previous) {
            return $this->can($target, 'create', $user) && (Booking::REQUESTED === $booking->bookingStatus || $this->can($target, 'status', $user));
        }
        $source = (int) $previous['calendarId'] === $booking->calendarId ? $target : Calendar::getInstance()->calendars->getCalendarById((int) $previous['calendarId']);
        if (!$this->can($source, 'view', $user) || !$this->can($target, 'view', $user)) {
            return false;
        }
        if ($this->canManage($source, $user) && $this->canManage($target, $user)) {
            return true;
        }
        $current = $booking->getRecordData();
        $moved = (bool) array_diff_assoc(array_intersect_key($current, array_flip(['calendarId', 'startDate', 'endDate'])), $previous);
        $status = $booking->bookingStatus !== $previous['bookingStatus'];
        $details = (bool) array_diff_assoc(array_intersect_key($current, array_flip(['customerName', 'customerEmail', 'notes'])), $previous) || $booking->getDirtyFields() || $booking->isAttributeDirty('enabled');
        if ($moved && (!$this->can($source, 'reschedule', $user) || !$this->can($target, 'reschedule', $user))) {
            return false;
        }
        if ($status && (!$this->can($source, 'status', $user) || !$this->can($target, 'status', $user))) {
            return false;
        }
        if ($details && (!$this->can($source, 'edit', $user) || !$this->can($target, 'edit', $user))) {
            return false;
        }

        return $moved || $status || $this->can($target, 'edit', $user);
    }

    public function getPublicCalendars(): array
    {
        if (!Calendar::getInstance()->isPro()) {
            return [];
        }

        $siteId = \Craft::$app->sites->getCurrentSite()->id;

        return array_filter(Calendar::getInstance()->calendars->getAllCalendars(), static function ($calendar) use ($siteId) {
            if (!$calendar->getIsScheduling() || !$calendar->getSiteSettingsForSite($siteId)) {
                return false;
            }
            $settings = $calendar->getSchedulingSettings();
            if (!$settings->active || !$settings->allowGuests || Availability::configurationErrors($settings->toArray())) {
                return false;
            }
            $today = (new \DateTimeImmutable('now', new \DateTimeZone($settings->timezone)))->format('Y-m-d');

            return !$settings->availableUntil || $settings->availableUntil >= $today;
        });
    }

    public function getFieldLayout(): FieldLayout
    {
        return \Craft::$app->getFields()->getLayoutByType(Booking::class) ?? new FieldLayout(['type' => Booking::class]);
    }

    public function getAvailablePublicFields(): array
    {
        $fields = [];
        foreach ($this->getFieldLayout()->getCustomFieldElements() as $element) {
            $field = $element->getField();
            if ($field instanceof PlainText || $field instanceof Number || $field instanceof Dropdown || $field instanceof RadioButtons || $field instanceof Checkboxes) {
                $fields[$element->uid] = $element;
            }
        }

        return $fields;
    }

    public function getPublicFields(): array
    {
        $uids = \Craft::$app->projectConfig->get('solspace.calendar.bookingPublicFields') ?? [];

        return array_intersect_key($this->getAvailablePublicFields(), array_fill_keys($uids, true));
    }

    public function getPublicFormFields(Booking $booking): array
    {
        $fields = [];
        foreach ($this->getPublicFields() as $element) {
            $field = $element->getField();
            $type = $field instanceof Number ? 'number' : ($field instanceof Checkboxes ? 'checkboxes' : (($field instanceof Dropdown || $field instanceof RadioButtons) ? 'select' : ($field->multiline ? 'textarea' : 'text')));
            $value = $booking->getFieldValue($field->handle);
            $options = [];
            $selected = [];
            if ($field instanceof Checkboxes) {
                foreach ($value?->getOptions() ?? [] as $option) {
                    if ($option->selected) {
                        $selected[] = (string) $option->value;
                    }
                }
            }
            if ($field instanceof Dropdown || $field instanceof RadioButtons || $field instanceof Checkboxes) {
                foreach ($field->options as $option) {
                    if (isset($option['value'])) {
                        $options[] = ['label' => $option['label'], 'value' => (string) $option['value']];
                    }
                }
            }
            $fields[] = ['handle' => $field->handle, 'label' => $element->label ?: $field->name, 'type' => $type, 'required' => $element->required, 'options' => $options, 'value' => 'checkboxes' === $type ? '' : (string) $value, 'selected' => $selected];
        }

        return $fields;
    }

    public function availableSlots(CalendarModel $calendar, string $date, bool $public = true, ?int $except = null, ?int $duration = null, bool $includeBooked = false, ?\DateTimeImmutable $now = null): array
    {
        if (!Calendar::getInstance()->isPro() || !$calendar->getIsScheduling() || ($public && !isset($this->getPublicCalendars()[$calendar->id]))) {
            return [];
        }

        $settings = $calendar->getSchedulingSettings()->toArray();
        if (!$public && null !== $duration) {
            $settings['duration'] = $duration;
        }

        $now ??= new \DateTimeImmutable();
        if (!Availability::slots($settings, $date, [], $now, $public, firstOnly: true, notBefore: $now)) {
            return [];
        }

        $slots = Availability::slots($settings, $date, $this->busy($calendar->id, $public ? null : $except, false, $date, $settings['timezone']), $now, $public, notBefore: $now, includeBooked: $includeBooked);
        foreach ($slots as &$slot) {
            $slot['label'] = DateFormatHelper::formatTimeRange(new \DateTimeImmutable($slot['start']), new \DateTimeImmutable($slot['end']), $settings['timezone']);
        }
        unset($slot);

        return $slots;
    }

    public function customerBooking(mixed $token, bool $lock = false): Booking
    {
        $credentials = BookingManagement::credentials($token);
        $siteId = \Craft::$app->getSites()->getCurrentSite()->id;
        if (!$credentials || $credentials[3] !== $siteId) {
            throw new NotFoundHttpException();
        }
        $id = $credentials[0];
        if ($lock) {
            $this->lockManagementRow((new Query())->select('id')->from(Table::ELEMENTS)->where(['id' => $id]));
        }
        $booking = Booking::find()->id($id)->status(null)->one();
        if (!$booking || !BookingManagement::matches($booking, $credentials)) {
            throw new NotFoundHttpException();
        }
        if ($lock) {
            $this->lockManagementRow((new Query())->select('id')->from(CalendarRecord::TABLE)->where(['id' => $booking->calendarId]));
            Calendar::getInstance()->calendars->clearCaches();
        }
        $calendar = $booking->getCalendar();
        if (!$calendar?->getIsScheduling() || !$calendar->getSiteSettingsForSite($siteId)) {
            throw new NotFoundHttpException();
        }

        return $booking;
    }

    public function customerSlots(Booking $booking, string $date, ?SchedulingSettings $settings = null): array
    {
        $settings ??= $booking->getCalendar()->getSchedulingSettings();
        if (!BookingManagement::actions($booking, $settings)['reschedule']) {
            return [];
        }
        $zone = new \DateTimeZone($settings->timezone);
        $duration = $booking->endDate->getTimestamp() - $booking->startDate->getTimestamp();
        if ($duration < 60 || $duration > 86400 || $duration % 60) {
            return [];
        }
        $rules = $settings->toArray();
        $rules['duration'] = intdiv($duration, 60);
        if (!Availability::slots($rules, $date, firstOnly: true)) {
            return [];
        }
        $slots = Availability::slots($rules, $date, $this->busy($booking->calendarId, $booking->id, false, $date, $settings->timezone));
        foreach ($slots as $key => &$slot) {
            if ((new \DateTimeImmutable($slot['start']))->getTimestamp() === $booking->startDate->getTimestamp()) {
                unset($slots[$key]);

                continue;
            }
            $slot['label'] = DateFormatHelper::formatTimeRange(new \DateTimeImmutable($slot['start'], $zone), new \DateTimeImmutable($slot['end'], $zone), $settings->timezone);
        }
        unset($slot);

        return array_values($slots);
    }

    public function manageCustomerBooking(mixed $token, string $action, string $snapshot, string $reason, ?\DateTimeImmutable $start): Booking
    {
        return \Craft::$app->getDb()->transaction(function () use ($token, $action, $snapshot, $reason, $start): Booking {
            // Follow the element then calendar lock order used by normal booking saves.
            $booking = $this->customerBooking($token, lock: true);
            $record = $this->lockManagementRow((new Query())->select(['type', 'scheduling'])->from(CalendarRecord::TABLE)->where(['id' => $booking->calendarId]));
            if (!$record || CalendarModel::TYPE_BOOKING !== $record['type']) {
                throw new NotFoundHttpException();
            }
            $settings = new SchedulingSettings(Json::decodeIfJson($record['scheduling']) ?: []);
            if ($snapshot !== BookingManagement::snapshot($booking) || !(BookingManagement::actions($booking, $settings)[$action] ?? false)) {
                throw new BookingConflictException(Calendar::t('This booking changed or the deadline passed. Reload the page to see your options.'));
            }
            if ('reschedule' === $action) {
                if (!$start || $start->getTimestamp() === $booking->startDate->getTimestamp()) {
                    throw new BookingConflictException(Calendar::t('Choose a different time.'));
                }
                $date = $start->setTimezone(new \DateTimeZone($settings->timezone))->format('Y-m-d');
                $available = array_column($this->customerSlots($booking, $date, $settings), 'start');
                if (!\in_array($start->getTimestamp(), array_map(static fn ($slot) => (new \DateTimeImmutable($slot))->getTimestamp(), $available), true)) {
                    throw new BookingConflictException(Calendar::t('This time is no longer available. Please choose another time.'));
                }
                $duration = $booking->endDate->getTimestamp() - $booking->startDate->getTimestamp();
                $booking->startDate = $start;
                $booking->endDate = $start->setTimestamp($start->getTimestamp() + $duration);
                if ($settings->requireApproval) {
                    $booking->bookingStatus = Booking::REQUESTED;
                }
            } else {
                $booking->bookingStatus = Booking::CANCELLED;
            }
            if ($reason !== '') {
                $label = 'cancel' === $action ? Calendar::t('Customer cancellation reason') : Calendar::t('Customer rescheduling reason');
                $booking->notes = trim($booking->notes."\n\n".$label."\n".$reason);
            }
            $booking->customerManaged = true;
            if (!$this->save($booking)) {
                throw new BookingConflictException(implode(' ', $booking->getErrorSummary(true)) ?: Calendar::t('Could not save booking.'));
            }

            return $booking;
        });
    }

    public function renderCustomerManagement(mixed $token, array $options = []): string
    {
        BookingManagement::protectResponse(\Craft::$app->getResponse());
        $view = \Craft::$app->getView();
        $viewOptions = [
            'showHeading' => (bool) ($options['showHeading'] ?? true),
            'showActionChooser' => (bool) ($options['showActionChooser'] ?? false),
        ];

        try {
            $booking = $this->customerBooking($token);
        } catch (NotFoundHttpException) {
            return $view->renderTemplate('calendar/bookings/_manage-form', ['booking' => null] + $viewOptions, View::TEMPLATE_MODE_CP);
        }
        $calendar = $booking->getCalendar();
        $settings = $calendar->getSchedulingSettings();
        $now = new \DateTimeImmutable('now', new \DateTimeZone($settings->timezone));
        $dateRules = Availability::pickerRules($settings->toArray(), now: $now);
        $actions = BookingManagement::actions($booking, $settings);

        return $view->renderTemplate('calendar/bookings/_manage-form', [
            'booking' => $booking,
            'calendar' => $calendar,
            'timezone' => $settings->timezone,
            'actions' => $actions,
            'rescheduleRequiresApproval' => $settings->requireApproval || Booking::REQUESTED === $booking->bookingStatus,
            'firstDate' => $dateRules['minDate'],
            'lastDate' => $dateRules['maxDate'],
            'bookingDateRules' => $dateRules,
            'snapshot' => BookingManagement::snapshot($booking),
            'token' => $token,
            'notice' => \Craft::$app->getSession()->getFlash('calendar-booking-management-'.$booking->id),
            'formUrl' => UrlHelper::siteUrl(BookingManagement::actionPath('manage')),
            'slotsUrl' => UrlHelper::siteUrl(BookingManagement::actionPath('management-slots')),
            'status' => Booking::statusOptions()[$booking->bookingStatus],
        ] + $viewOptions, View::TEMPLATE_MODE_CP);
    }

    /** Read-only warnings use the same staff availability rules as the booking editor. */
    public function unavailableRequestIds(array $bookings, array $calendars, bool $batchDates = false, ?\DateTimeImmutable $now = null): array
    {
        $requests = [];
        foreach ($bookings as $booking) {
            if (Booking::REQUESTED === $booking->bookingStatus) {
                $requests[] = ['id' => $booking->id, 'calendarId' => $booking->calendarId, 'startDate' => $booking->startDate, 'endDate' => $booking->endDate];
            }
        }

        return $this->unavailableRequestTimes($requests, $calendars, $batchDates, notBefore: $now ?? new \DateTimeImmutable());
    }

    public function unavailableRequestTimes(array $bookings, array $calendars, bool $batchDates = false, ?\DateTimeImmutable $notBefore = null): array
    {
        $unavailable = [];
        $busy = [];
        $starts = [];
        $ranges = [];
        if ($batchDates) {
            foreach ($bookings as $booking) {
                if (!$booking['startDate'] || ($notBefore && $booking['startDate'] < $notBefore) || !isset($calendars[$booking['calendarId']])) {
                    continue;
                }
                $zone = $calendars[$booking['calendarId']]->getSchedulingSettings()->timezone;
                $date = $booking['startDate']->setTimezone(new \DateTimeZone($zone))->format('Y-m-d');
                $key = $booking['calendarId'].':'.substr($date, 0, 7);
                $ranges[$key] = isset($ranges[$key]) ? [min($ranges[$key][0], $date), max($ranges[$key][1], $date)] : [$date, $date];
            }
        }
        foreach ($bookings as $booking) {
            if (!isset($calendars[$booking['calendarId']])) {
                continue;
            }
            $seconds = $booking['startDate'] && $booking['endDate'] ? $booking['endDate']->getTimestamp() - $booking['startDate']->getTimestamp() : 0;
            if ($seconds <= 0 || $seconds > 86400 || $seconds % 60 || ($notBefore && $booking['startDate'] < $notBefore)) {
                $unavailable[$booking['id']] = true;

                continue;
            }
            $settings = $calendars[$booking['calendarId']]->getSchedulingSettings()->toArray();
            $settings['duration'] = (int) ($seconds / 60);
            $date = $booking['startDate']->setTimezone(new \DateTimeZone($settings['timezone']))->format('Y-m-d');
            $key = $booking['calendarId'].':'.$date.':'.$settings['duration'];
            if (!isset($starts[$key])) {
                // One bounded reservation read per calendar/day, even with many requests.
                $rangeKey = $batchDates ? $booking['calendarId'].':'.substr($date, 0, 7) : $date;
                $range = $batchDates ? $ranges[$rangeKey] : [$date, null];
                $occupied = $settings['allowOverlap'] ? [] : ($busy[$booking['calendarId']][$rangeKey] ??= $this->busy($booking['calendarId'], null, false, $range[0], $settings['timezone'], $range[1]));
                $slots = Availability::slots($settings, $date, $occupied, public: false, notBefore: $notBefore);
                $starts[$key] = array_fill_keys(array_map(static fn ($slot) => (new \DateTimeImmutable($slot['start']))->getTimestamp(), $slots), true);
            }
            if (!isset($starts[$key][$booking['startDate']->getTimestamp()])) {
                $unavailable[$booking['id']] = true;
            }
        }

        return $unavailable;
    }

    public function nextAvailableSlot(CalendarModel $calendar, ?\DateTimeImmutable $now = null): ?array
    {
        if (!Calendar::getInstance()->isPro() || !$calendar->getIsScheduling()) {
            return null;
        }
        $settings = $calendar->getSchedulingSettings();
        if (!$settings->active || Availability::configurationErrors($settings->toArray())) {
            return null;
        }
        $zone = new \DateTimeZone($settings->timezone);
        $now = ($now ?? new \DateTimeImmutable('now', $zone))->setTimezone($zone);
        $day = $now->setTime(0, 0);
        $lastDay = $day->modify('+'.$settings->maximumAdvance.' days');
        if ($settings->availableFrom) {
            $day = max($day, new \DateTimeImmutable($settings->availableFrom, $zone));
        }
        if ($settings->availableUntil) {
            $lastDay = min($lastDay, new \DateTimeImmutable($settings->availableUntil, $zone));
        }
        $loadedThrough = null;
        $busy = [];
        while ($day <= $lastDay) {
            $date = $day->format('Y-m-d');
            // Skip closed days without a database read or building every possible slot.
            if (Availability::slots($settings->toArray(), $date, [], $now, false, true, $now)) {
                if (!$loadedThrough || $day > $loadedThrough) {
                    $loadedThrough = min($day->modify('+30 days'), $lastDay);
                    $busy = $this->busy($calendar->id, null, false, $date, $settings->timezone, $loadedThrough->format('Y-m-d'));
                }
                $slots = Availability::slots($settings->toArray(), $date, $busy, $now, false, true, $now);
                if ($slots) {
                    $slot = $slots[0];
                    $slot['label'] = DateFormatHelper::formatTimeRange(new \DateTimeImmutable($slot['start']), new \DateTimeImmutable($slot['end']), $settings->timezone);

                    return $slot;
                }
            }
            $day = $day->modify('+1 day');
        }

        return null;
    }

    /** Aggregate resource time independently, even when their schedules share the same hours. */
    public function remainingAvailability(array $calendars, \DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        $totals = ['total' => 0, 'open' => 0, 'booked' => 0, 'allowsOverlap' => false];
        foreach ($calendars as $calendar) {
            if (!$this->can($calendar)) {
                continue;
            }
            $settings = $calendar->getSchedulingSettings();
            if (!$settings->active || Availability::configurationErrors($settings->toArray())) {
                continue;
            }
            $zone = new \DateTimeZone($settings->timezone);
            $firstDay = $start->setTimezone($zone)->format('Y-m-d');
            $lastDay = $end->modify('-1 second')->setTimezone($zone)->format('Y-m-d');
            $busy = $settings->allowOverlap ? [] : $this->busy($calendar->id, null, false, $firstDay, $settings->timezone, $lastDay);
            $capacity = Availability::capacity($settings->toArray(), $busy, $start, $end);
            $totals['total'] += $capacity['total'];
            $totals['open'] += $capacity['open'];
            $totals['booked'] += $capacity['booked'];
            $totals['allowsOverlap'] = $totals['allowsOverlap'] || ($settings->allowOverlap && $capacity['total'] > 0);
        }

        return $totals;
    }

    /** Every element save, including native saves, must pass this inside its transaction. */
    public function assertSaveAllowed(Booking $booking, bool $restoring = false, ?\DateTimeImmutable $now = null): void
    {
        Calendar::getInstance()->requirePro();

        $db = \Craft::$app->getDb();
        // Serialize writers and read the current resource settings, including under
        // MySQL REPEATABLE READ, until Craft commits the element transaction.
        $command = (new Query())->select(['type', 'scheduling'])->from(CalendarRecord::TABLE)->where(['id' => $booking->calendarId])->createCommand();
        if (\in_array($db->getDriverName(), ['mysql', 'pgsql'], true)) {
            $command = $db->createCommand($command->getSql().' FOR UPDATE', $command->params);
        }
        $record = $command->queryOne();
        Calendar::getInstance()->calendars->clearCaches();
        if (!$record || CalendarModel::TYPE_BOOKING !== $record['type'] || !$booking->startDate || !$booking->endDate || $booking->endDate <= $booking->startDate) {
            throw new BookingConflictException(Calendar::t('Choose a booking calendar and valid booking times.'));
        }
        if (!\in_array($booking->bookingStatus, array_keys(Booking::statusOptions()), true)) {
            throw new BookingConflictException(Calendar::t('Choose a valid booking status.'));
        }
        if ($booking->startDate < ($now ?? new \DateTimeImmutable())) {
            $timing = array_intersect_key($booking->getRecordData(), array_flip(['calendarId', 'startDate', 'endDate']));
            if (!$booking->id || !(new Query())->from(Booking::TABLE)->where(['id' => $booking->id] + $timing)->exists($db)) {
                throw new BookingConflictException(Calendar::t('Choose a time that hasn’t already started.'));
            }
        }
        if ($booking->restoringDeclinedRequest && $booking->id && Booking::REQUESTED === $booking->bookingStatus) {
            $timing = array_intersect_key($booking->getRecordData(), array_flip(['id', 'calendarId', 'startDate', 'endDate']));
            if ((new Query())->from(Booking::TABLE)->where($timing + ['bookingStatus' => Booking::DECLINED])->exists()) {
                // Restoring the original pending request does not reserve its time.
                return;
            }
        }
        $settings = (new SchedulingSettings(Json::decodeIfJson($record['scheduling']) ?: []))->toArray();
        $zone = new \DateTimeZone($settings['timezone']);
        $date = $booking->startDate->setTimezone($zone)->format('Y-m-d');
        $released = \in_array($booking->bookingStatus, [Booking::DECLINED, Booking::CANCELLED], true);
        if (!Availability::dateIsAvailable($settings, $date)) {
            // Permit unchanged bookings and cancellations without reopening a disabled resource.
            $previous = $booking->id ? (new Query())->select(['calendarId', 'startDate', 'endDate', 'bookingStatus'])->from(Booking::TABLE)->where(['id' => $booking->id])->one() : null;
            $current = array_intersect_key($booking->getRecordData(), array_flip(['calendarId', 'startDate', 'endDate', 'bookingStatus']));
            $comparison = $released ? array_intersect_key($current, array_flip(['calendarId', 'startDate', 'endDate'])) : $current;
            if (!$previous || array_diff_assoc($comparison, $previous) || (!$released && $restoring)) {
                throw new BookingConflictException(Calendar::t('This calendar is inactive or the booking falls outside its available dates.'));
            }
            $settings['active'] = true;
            $settings['availableFrom'] = $settings['availableUntil'] = null;
        }
        if ($released) {
            return;
        }
        $seconds = $booking->endDate->getTimestamp() - $booking->startDate->getTimestamp();
        if ($seconds % 60 || $seconds > 86400) {
            throw new BookingConflictException(Calendar::t('Bookings must use whole minutes and last no longer than one day.'));
        }
        $settings['duration'] = (int) ($seconds / 60);
        $booking->buffer = $settings['buffer'];
        $slots = Availability::slots($settings, $date, $this->busy($booking->calendarId, $booking->id, true, $date, $settings['timezone']), null, false);
        foreach ($slots as $slot) {
            if ((new \DateTimeImmutable($slot['start']))->getTimestamp() === $booking->startDate->getTimestamp()) {
                return;
            }
        }

        throw new BookingConflictException(Calendar::t('This time is unavailable. Check opening hours, exceptions, and existing bookings.'));
    }

    public function save(Booking $booking): bool
    {
        $oldId = $booking->id;

        try {
            if (!\Craft::$app->getElements()->saveElement($booking)) {
                return false;
            }
        } catch (BookingConflictException $exception) {
            // Craft rolled back the entire element save; a failed create must remain a create.
            $booking->id = $oldId;
            $booking->addError('startDate', $exception->getMessage());

            return false;
        }

        return true;
    }

    public function moveToTrash(Booking $booking, ?array $reason, bool $sendEmail): bool
    {
        $db = \Craft::$app->getDb();

        return $db->transaction(function () use ($db, $booking, $reason, $sendEmail): bool {
            // Take the element lock first, as Craft does when saving or restoring.
            $active = (new Query())->select('id')->from(Table::ELEMENTS)
                ->where(['id' => $booking->id, 'dateDeleted' => null])->createCommand()
            ;
            $record = (new Query())->from(Booking::TABLE)->where(['id' => $booking->id])->createCommand();
            if (\in_array($db->getDriverName(), ['mysql', 'pgsql'], true)) {
                $active = $db->createCommand($active->getSql().' FOR UPDATE', $active->params);
                $record = $db->createCommand($record->getSql().' FOR UPDATE', $record->params);
            }
            $previous = $active->queryScalar() ? $record->queryOne() : false;
            $expected = array_intersect_key($booking->getRecordData(), array_flip(['bookingStatus', 'calendarId', 'customerEmail', 'customerName', 'startDate', 'endDate']));
            if (!$previous || array_diff_assoc($expected, $previous)) {
                throw new BookingConflictException(Calendar::t('This booking has changed. Reload the page before moving it to Trash.'));
            }
            if (!\Craft::$app->getElements()->deleteElement($booking, false)) {
                return false;
            }
            if ($booking->hardDelete || Booking::statusAfterTrash($booking->bookingStatus) === $booking->bookingStatus) {
                return true;
            }

            $user = \Craft::$app->getUser()->getIdentity();
            $booking->applyTrashStatus($reason, $user);
            $statusFields = [
                'bookingStatus', 'statusChangedAt', 'statusChangedById', 'statusChangedByName', 'statusChangeSource',
                'declineReasonLabel', 'declineReasonMessage', 'declineReasonIcon',
                'cancellationReasonLabel', 'cancellationReasonMessage', 'cancellationReasonIcon',
            ];
            Db::update(Booking::TABLE, array_intersect_key($booking->getRecordData(), array_flip($statusFields)), ['id' => $booking->id]);
            BookingActivity::recordSave($booking, $previous, $user, $user ? 'user' : 'system');
            if ($sendEmail && '' !== trim($booking->customerEmail)) {
                $this->scheduleNotification($booking, $previous, trashed: true);
            }

            return true;
        });
    }

    /** Defer booking notifications until the transaction commits. */
    public function scheduleNotification(Booking $booking, ?array $previous, bool $restored = false, bool $trashed = false): void
    {
        $record = $booking->getRecordData();
        if (!$restored && $previous && !array_diff_assoc(array_intersect_key($record, array_flip(['calendarId', 'startDate', 'endDate', 'bookingStatus'])), $previous)) {
            return;
        }
        // A persisted marker distinguishes committed changes from rolled-back savepoints.
        // Multiple changes within one transaction only notify about its final state.
        $previousToken = (new Query())->select('notificationUid')->from(Booking::TABLE)->where(['id' => $booking->id])->scalar();
        $context = $trashed ? ['previous' => $previous, 'restored' => false] : ($this->notificationChanges[$previousToken] ?? ['previous' => $previous, 'restored' => $restored]);
        $token = StringHelper::randomString(40);
        Db::update(Booking::TABLE, ['notificationUid' => $token], ['id' => $booking->id]);
        $this->notificationChanges[$token] = $context;
        $snapshot = clone $booking;
        \Craft::$app->getDb()->onAfterTransaction(function () use ($snapshot, $token, $context, $trashed): void {
            try {
                $element = (new Query())->select(new Expression('1'))->from(Table::ELEMENTS)->where(['id' => $snapshot->id]);
                $element->andWhere($trashed ? ['not', ['dateDeleted' => null]] : ['dateDeleted' => null]);
                $persisted = (new Query())->from(Booking::TABLE)->where(['id' => $snapshot->id, 'notificationUid' => $token])
                    ->andWhere(['exists', $element])->exists()
                ;
                if ($persisted) {
                    $record = $snapshot->getRecordData();
                    $previous = $context['previous'];
                    $events = BookingNotifications::events($record, $previous, $context['restored']);
                    if ($snapshot->customerManaged && Booking::REQUESTED === $snapshot->bookingStatus && ['changed'] === $events) {
                        $events[] = Booking::REQUESTED;
                    }
                    $rescheduled = ['changed'] === $events && \in_array($snapshot->bookingStatus, [Booking::REQUESTED, Booking::CONFIRMED], true);
                    $confirmedWithChanges = Booking::REQUESTED === ($previous['bookingStatus'] ?? null)
                        && \in_array(Booking::CONFIRMED, $events, true)
                        && BookingNotifications::timingChanged($record, $previous);
                    $this->notify($snapshot, $events, $rescheduled || $confirmedWithChanges ? $previous : null, requesterOnly: $trashed);
                }
            } catch (\Throwable $exception) {
                // A notification failure must not report a committed booking as a failed save.
                \Craft::error('Could not queue booking notification: '.$exception->getMessage(), __METHOD__);
            } finally {
                unset($this->notificationChanges[$token]);
            }
        });
    }

    protected function busy(int $calendarId, ?int $except = null, bool $lock = false, ?string $date = null, string $timezone = 'UTC', ?string $dateTo = null): array
    {
        $query = (new Query())->select(['b.startDate AS start', 'b.endDate AS end', 'b.buffer'])
            ->from(['b' => Booking::TABLE])
            ->where(['b.calendarId' => $calendarId, 'b.bookingStatus' => Booking::CONFIRMED])
            // Keep element rows out of the locking read: another native save may
            // already hold its element lock while waiting for the calendar lock.
            ->andWhere(['exists', (new Query())->select(new Expression('1'))->from(['e' => Table::ELEMENTS])->where('[[e.id]] = [[b.id]]')->andWhere(['e.dateDeleted' => null])])
        ;
        if ($date) {
            $day = new \DateTimeImmutable($date, new \DateTimeZone($timezone));
            $query->andWhere(['>=', 'b.startDate', Db::prepareDateForDb($day->modify('-2 days'))]);
            $lastDay = $dateTo ? new \DateTimeImmutable($dateTo, new \DateTimeZone($timezone)) : $day;
            $query->andWhere(['<', 'b.startDate', Db::prepareDateForDb($lastDay->modify('+2 days'))]);
        }
        if ($except) {
            $query->andWhere(['not', ['b.id' => $except]]);
        }
        $command = $query->createCommand();
        if ($lock && \in_array(\Craft::$app->db->getDriverName(), ['mysql', 'pgsql'], true)) {
            // A locking read sees the latest committed bookings even under MySQL REPEATABLE READ.
            $command = \Craft::$app->db->createCommand($command->getSql().' FOR UPDATE', $command->params);
        }

        return $command->queryAll();
    }

    private function lockManagementRow(Query $query): array|false
    {
        $db = \Craft::$app->getDb();
        $command = $query->createCommand($db);
        if (\in_array($db->getDriverName(), ['mysql', 'pgsql'], true)) {
            $command = $db->createCommand($command->getSql().' FOR UPDATE', $command->params);
        }

        return $command->queryOne();
    }

    private function notify(Booking $booking, array $events, ?array $previous, bool $requesterOnly = false): void
    {
        if (!$events) {
            return;
        }
        $calendar = $booking->getCalendar();
        $settings = $calendar->getSchedulingSettings();
        $templates = BookingNotificationSettings::fromProjectConfig();
        $recipients = ['requester' => $booking->customerEmail];
        if (!$requesterOnly && ($staffEmails = $settings->getNotificationEmails())) {
            $recipients['admin'] = \count($staffEmails) === 1 ? $staffEmails[0] : $staffEmails;
        }
        foreach ($recipients as $audience => $recipient) {
            if (!$templates->shouldSend($audience, $events)) {
                continue;
            }

            $notification = null !== $previous && ['changed'] === $events ? 'rescheduled' : $booking->bookingStatus;

            try {
                $site = 'requester' === $audience ? BookingManagement::customerSite($booking, $calendar) : null;
                $language = \Craft::$app->language;
                if ($site) {
                    \Craft::$app->language = $site->language;
                }

                try {
                    $message = BookingNotifications::renderForBooking($booking, $calendar, $audience, $templates, $previous);
                } finally {
                    \Craft::$app->language = $language;
                }
                $job = new SendBookingNotification([
                    'recipient' => $recipient,
                    'staffNotesExcluded' => true,
                    'bookingId' => $booking->id,
                    'activityAudience' => $audience,
                    'activityNotification' => $notification,
                ] + $templates->getDeliverySettings($audience) + $message);
                if (null === Queue::push($job)) {
                    BookingActivity::recordEmail($booking->id, $audience, $notification, 'queueFailed');
                }
            } catch (\Throwable $exception) {
                BookingActivity::recordEmail($booking->id, $audience, $notification, 'queueFailed');
                \Craft::error('Could not queue booking notification: '.$exception->getMessage(), __METHOD__);
            }
        }
    }
}
