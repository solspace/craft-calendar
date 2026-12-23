<?php

namespace Solspace\Calendar\Library\Scheduling;

use craft\db\Query;
use craft\db\Table;
use craft\helpers\Db;
use craft\helpers\StringHelper;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Services\BookingsService;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/** User-bound booking snapshots; replay uses ordinary saves and current availability rules. */
class BookingHistory
{
    private const TTL = 7200;

    public function __construct(private BookingsService $bookings, private ?\DateTimeImmutable $moderationTime = null) {}

    public function move(int $id, \DateTimeImmutable $start): ?string
    {
        return $this->locked($id, function (Booking $booking) use ($id, $start): ?string {
            $this->bookings->assertPermission($booking->getCalendar(), 'reschedule');
            if (Booking::CONFIRMED !== $booking->bookingStatus) {
                throw new \RuntimeException(Calendar::t('Only confirmed bookings can be moved directly. Review pending requests to confirm a new time.'));
            }
            $before = $this->snapshot($booking);
            $duration = $booking->endDate->getTimestamp() - $booking->startDate->getTimestamp();
            $booking->startDate = $start;
            $booking->endDate = $start->setTimestamp($start->getTimestamp() + $duration);
            if ($before === $this->snapshot($booking)) {
                return null;
            }
            $this->save($booking);
            $token = StringHelper::randomString(40);
            $this->retain($token, ['bookingId' => $id, 'before' => $before, 'after' => $this->snapshot($booking), 'direction' => 'undo']);

            return $token;
        });
    }

    public function replay(string $token, string $direction, bool $bulkDecline = false): void
    {
        $entry = \Craft::$app->getCache()->get($this->key($token));
        if (!\is_array($entry) || !\in_array($direction, ['undo', 'redo'], true)) {
            throw new \RuntimeException(Calendar::t('This change is no longer available. Reload the calendar to continue.'));
        }
        $this->locked($entry['bookingId'], function (Booking $booking) use ($token, $direction, $bulkDecline): void {
            $entry = \Craft::$app->getCache()->get($this->key($token));
            if (!\is_array($entry) || $entry['direction'] !== $direction || ($bulkDecline && !($entry['bulkDecline'] ?? false))) {
                throw new \RuntimeException(Calendar::t('This change is no longer available. Reload the calendar to continue.'));
            }
            $expected = 'undo' === $direction ? 'after' : 'before';
            $target = 'undo' === $direction ? 'before' : 'after';
            if ($this->snapshot($booking) !== $entry[$expected] + ['declineReasonLabel' => null, 'declineReasonMessage' => null, 'declineReasonIcon' => null]) {
                throw new \RuntimeException(Calendar::t('This booking has changed since your last action. Reload the schedule to continue.'));
            }
            $action = ($entry['moderation'] ?? false) ? 'status' : 'reschedule';
            $this->bookings->assertPermission($booking->getCalendar(), $action);
            $moved = array_diff_assoc(array_intersect_key($entry[$target], array_flip(['calendarId', 'startDate', 'endDate'])), $entry[$expected]);
            if ($moved) {
                $this->bookings->assertPermission($booking->getCalendar(), 'reschedule');
            }
            // Preserve current contact details, notes, custom fields, and status attribution.
            $booking->calendarId = $entry[$target]['calendarId'];
            $booking->startDate = new \DateTimeImmutable($entry[$target]['startDate'], new \DateTimeZone('UTC'));
            $booking->endDate = new \DateTimeImmutable($entry[$target]['endDate'], new \DateTimeZone('UTC'));
            if ($entry['moderation'] ?? false) {
                $booking->bookingStatus = $entry[$target]['bookingStatus'];
                $booking->declineReasonLabel = $entry[$target]['declineReasonLabel'] ?? null;
                $booking->declineReasonMessage = $entry[$target]['declineReasonMessage'] ?? null;
                $booking->declineReasonIcon = $entry[$target]['declineReasonIcon'] ?? null;
            }
            $booking->restoringDeclinedRequest = 'undo' === $direction && ($entry['bulkDecline'] ?? false);
            $this->bookings->assertPermission($booking->getCalendar(), $action);
            if ($moved) {
                $this->bookings->assertPermission($booking->getCalendar(), 'reschedule');
            }
            $this->save($booking);
            $entry[$target] = $this->snapshot($booking);
            $entry['direction'] = 'undo' === $direction ? 'redo' : 'undo';
            $this->retain($token, $entry);
        });
    }

    public function replaySelectedDeclines(array $tokens, string $direction): array
    {
        $completedTokens = [];
        $skipped = [];
        foreach ($tokens as $token) {
            try {
                $this->replay($token, $direction, bulkDecline: true);
                $completedTokens[] = $token;
            } catch (ForbiddenHttpException|NotFoundHttpException) {
                $skipped[] = Calendar::t('This change is no longer available. Reload the calendar to continue.');
            } catch (\RuntimeException $exception) {
                $skipped[] = $exception->getMessage();
            }
        }

        return ['completedTokens' => $completedTokens, 'skipped' => $skipped];
    }

    /** Serialize moderation with native saves, rejecting stale decisions and times. */
    public function moderate(int $id, string $status, array $expected, ?\DateTimeImmutable $start = null, ?int $calendarId = null, ?array $declineReason = null, bool $bulkDecline = false): string
    {
        if (!\in_array($status, [Booking::CONFIRMED, Booking::DECLINED], true)) {
            throw new \InvalidArgumentException();
        }

        return $this->locked($id, function (Booking $booking) use ($id, $status, $expected, $start, $calendarId, $declineReason, $bulkDecline): string {
            $this->bookings->assertPermission($booking->getCalendar(), 'status');
            $source = $booking->getCalendar();
            $before = $this->snapshot($booking);
            if (Booking::REQUESTED !== $booking->bookingStatus || array_diff_assoc($expected, $before)) {
                throw new \RuntimeException(Calendar::t('This request has changed. Reload the requests queue before reviewing it again.'));
            }
            $requestedTime = $start ?? $booking->startDate;
            if (Booking::CONFIRMED === $status && $requestedTime && $requestedTime < ($this->moderationTime ?? new \DateTimeImmutable())) {
                throw new \RuntimeException(Calendar::t('Choose a time that hasn’t already started.'));
            }
            if (Booking::CONFIRMED === $status && $calendarId !== null) {
                $booking->calendarId = $calendarId;
            }
            if ($start && Booking::CONFIRMED === $status) {
                $duration = $booking->endDate->getTimestamp() - $booking->startDate->getTimestamp();
                $booking->startDate = $start;
                $booking->endDate = $start->setTimestamp($start->getTimestamp() + $duration);
            }
            $booking->bookingStatus = $status;
            if (Booking::DECLINED === $status && $declineReason !== null) {
                $booking->declineReasonLabel = str_replace('{resource}', $source->name, $declineReason['label']);
                $booking->declineReasonMessage = str_replace('{resource}', $source->name, $declineReason['message']);
                $booking->declineReasonIcon = ($declineReason['icon'] ?? '') ?: null;
            }
            $this->bookings->assertPermission($booking->getCalendar(), 'status');
            if (array_diff_assoc(array_intersect_key($this->snapshot($booking), array_flip(['calendarId', 'startDate', 'endDate'])), $before)) {
                $this->bookings->assertPermission($source, 'reschedule');
                $this->bookings->assertPermission($booking->getCalendar(), 'reschedule');
            }
            $this->save($booking);
            $token = StringHelper::randomString(40);
            $this->retain($token, ['bookingId' => $id, 'before' => $before, 'after' => $this->snapshot($booking), 'direction' => 'undo', 'moderation' => true, 'bulkDecline' => $bulkDecline]);

            return $token;
        });
    }

    /** Apply only decisions for still-pending requests, with a result for every selected row. */
    public function moderateSelected(array $expected, string $status, ?array $declineReason = null): array
    {
        if (!\in_array($status, [Booking::CONFIRMED, Booking::DECLINED], true)) {
            throw new \InvalidArgumentException();
        }

        $bookings = [];
        $calendars = [];
        $skipped = [];
        $changed = Calendar::t('This request has changed. Reload the requests queue before reviewing it again.');
        $unavailable = Calendar::t('The requested time is no longer available.');

        // Check access to the entire selection before changing any requests.
        foreach ($expected as $id => $snapshot) {
            try {
                $booking = $this->booking($id);
            } catch (NotFoundHttpException) {
                $skipped[$id] = $changed;

                continue;
            }
            $calendar = $booking->getCalendar();
            $this->bookings->assertPermission($calendar, 'view');
            $this->bookings->assertPermission($calendar, 'status');
            if (Booking::REQUESTED !== $booking->bookingStatus || array_diff_assoc($snapshot, $this->snapshot($booking))) {
                $skipped[$id] = $changed;

                continue;
            }
            $bookings[$id] = $booking;
            $calendars[$booking->calendarId] = $calendar;
        }

        if (Booking::CONFIRMED === $status) {
            $now = $this->moderationTime ?? new \DateTimeImmutable();
            $unavailableIds = $this->bookings->unavailableRequestIds($bookings, $calendars, now: $now);
            foreach ($unavailableIds as $id => $flag) {
                $skipped[$id] = ($bookings[$id]->startDate ?? $now) < $now ? Calendar::t('Time has passed') : $unavailable;
            }
            // When selected requests compete for the same time, leave both for review.
            $windows = [];
            foreach (array_diff_key($bookings, $unavailableIds) as $id => $booking) {
                $settings = $calendars[$booking->calendarId]->getSchedulingSettings();
                if ($settings->allowOverlap) {
                    continue;
                }
                $start = $booking->startDate->getTimestamp();
                $end = $booking->endDate->getTimestamp() + $settings->buffer * 60;
                foreach ($windows[$booking->calendarId] ?? [] as [$otherId, $otherStart, $otherEnd]) {
                    if ($start < $otherEnd && $otherStart < $end) {
                        $skipped[$id] = $skipped[$otherId] = Calendar::t('This time overlaps another selected request.');
                    }
                }
                $windows[$booking->calendarId][] = [$id, $start, $end];
            }
        }

        $completedIds = [];
        $historyTokens = [];
        foreach (array_diff_key($bookings, $skipped) as $id => $booking) {
            try {
                // The locked save rechecks permissions, the snapshot, and live availability.
                $bulkDecline = Booking::DECLINED === $status;
                $token = $this->moderate($id, $status, $expected[$id], declineReason: $declineReason, bulkDecline: $bulkDecline);
                $completedIds[] = $id;
                if ($bulkDecline) {
                    $historyTokens[] = $token;
                }
            } catch (ForbiddenHttpException|NotFoundHttpException) {
                $skipped[$id] = $changed;
            } catch (\RuntimeException $exception) {
                $skipped[$id] = $exception->getMessage();
            }
        }

        $skippedRows = [];
        foreach ($skipped as $id => $message) {
            $skippedRows[] = ['id' => $id, 'message' => $message];
        }

        return ['completedIds' => $completedIds, 'skipped' => $skippedRows, 'historyTokens' => $historyTokens];
    }

    protected function booking(int $id): Booking
    {
        return Booking::find()->id($id)->status(null)->one() ?? throw new NotFoundHttpException();
    }

    private function snapshot(Booking $booking): array
    {
        return [
            'calendarId' => $booking->calendarId,
            'startDate' => Db::prepareDateForDb($booking->startDate),
            'endDate' => Db::prepareDateForDb($booking->endDate),
            'bookingStatus' => $booking->bookingStatus,
            'buffer' => $booking->buffer,
            'declineReasonLabel' => $booking->declineReasonLabel,
            'declineReasonMessage' => $booking->declineReasonMessage,
            'declineReasonIcon' => $booking->declineReasonIcon,
        ];
    }

    private function save(Booking $booking): void
    {
        if (!$this->bookings->save($booking)) {
            throw new \RuntimeException(implode(' ', $booking->getErrorSummary(true)) ?: Calendar::t('Could not move booking.'));
        }
    }

    private function retain(string $token, array $entry): void
    {
        if (!\Craft::$app->getCache()->set($this->key($token), $entry, self::TTL)) {
            throw new \RuntimeException(Calendar::t('Could not retain the booking change for Undo.'));
        }
    }

    private function key(string $token): string
    {
        return 'calendar:booking-history:'.\Craft::$app->getUser()->getId().':'.$token;
    }

    private function locked(int $id, callable $action): mixed
    {
        $transaction = \Craft::$app->getDb()->beginTransaction();

        try {
            $db = \Craft::$app->getDb();
            if (\in_array($db->getDriverName(), ['mysql', 'pgsql'], true)) {
                // Match native element saves: lock the element before the calendar/booking row.
                $command = (new Query())->select(['id'])->from(Table::ELEMENTS)->where(['id' => $id])->createCommand();
                $db->createCommand($command->getSql().' FOR UPDATE', $command->params)->queryOne();
            }
            $booking = $this->booking($id);
            if (!$this->bookings->can($booking->getCalendar(), 'view')) {
                throw new ForbiddenHttpException();
            }
            $result = $action($booking);
            $transaction->commit();

            return $result;
        } catch (\Throwable $exception) {
            $transaction->rollBack();

            throw $exception;
        }
    }
}
