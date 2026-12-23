<?php

namespace Solspace\Calendar\Library\Scheduling;

use craft\db\Query;
use craft\elements\User;
use craft\helpers\Db;
use craft\helpers\Json;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Models\CalendarModel;

final class BookingActivity
{
    public const TABLE_NAME = 'calendar_booking_activity';
    public const TABLE = '{{%'.self::TABLE_NAME.'}}';

    public static function recordSave(Booking $booking, ?array $previous, ?User $user, string $source, bool $restoredFromSpam = false): void
    {
        $record = $booking->getRecordData();
        $timingChanged = $previous && BookingNotifications::timingChanged($record, $previous);
        $type = match (true) {
            $restoredFromSpam => 'restoredFromSpam',
            !$previous => Booking::REQUESTED === $booking->bookingStatus ? 'createdRequest' : 'createdBooking',
            $timingChanged && 'customer' === $source && Booking::REQUESTED === $booking->bookingStatus => 'requestedNewTime',
            $booking->bookingStatus !== $previous['bookingStatus'] => $booking->bookingStatus,
            $timingChanged => 'rescheduled',
            default => null,
        };

        if (null === $type) {
            return;
        }

        $data = [
            'source' => 'automatic' === $source && !$previous ? 'customer' : $source,
            'actor' => $user ? mb_substr($user->getFriendlyName(), 0, 255) : null,
        ];
        if ($timingChanged) {
            $calendar = $booking->getCalendar();
            $previousCalendar = (int) $previous['calendarId'] === $booking->calendarId
                ? $calendar
                : Calendar::getInstance()->calendars->getCalendarById((int) $previous['calendarId']);
            $data['previous'] = self::slot($previous, $previousCalendar);
            $data['current'] = self::slot($record, $calendar);
        }

        self::insert($booking->id, $type, $data);
    }

    public static function recordLifecycle(Booking $booking, string $type, ?User $user): void
    {
        self::insert($booking->id, $type, [
            'source' => $user ? 'user' : 'system',
            'actor' => $user ? mb_substr($user->getFriendlyName(), 0, 255) : null,
        ]);
    }

    public static function recordEmail(int $bookingId, string $audience, string $notification, string $outcome): void
    {
        try {
            self::insert($bookingId, 'email', compact('audience', 'notification', 'outcome'));
        } catch (\Throwable) {
            // Logging must not retry a sent email or mask the original delivery failure.
            \Craft::error('Could not record booking notification activity.', __METHOD__);
        }
    }

    public static function recordEmailDelivery(int $bookingId, string $notification, string $outcome): void
    {
        self::insert($bookingId, 'email', ['audience' => 'requester', 'notification' => $notification, 'outcome' => $outcome]);
    }

    public static function forBooking(int $bookingId, ?int $limit = null, int $offset = 0): array
    {
        $rows = (new Query())->select(['type', 'data', 'dateCreated'])->from(self::TABLE)
            ->where(['bookingId' => $bookingId])->orderBy(['id' => \SORT_DESC])->limit($limit)->offset($offset)->all()
        ;
        foreach ($rows as &$row) {
            $row['data'] = Json::decode($row['data']);
            $row['dateCreated'] = new \DateTimeImmutable($row['dateCreated'], new \DateTimeZone('UTC'));
        }

        return $rows;
    }

    private static function insert(int $bookingId, string $type, array $data): void
    {
        $now = Db::prepareDateForDb(new \DateTimeImmutable());
        Db::insert(self::TABLE, [
            'bookingId' => $bookingId,
            'type' => $type,
            'data' => Json::encode($data),
            'dateCreated' => $now,
            'dateUpdated' => $now,
        ], \Craft::$app->getDb());
    }

    private static function slot(array $record, ?CalendarModel $calendar): array
    {
        $utc = new \DateTimeZone('UTC');

        return [
            'start' => (new \DateTimeImmutable($record['startDate'], $utc))->format(\DATE_ATOM),
            'end' => (new \DateTimeImmutable($record['endDate'], $utc))->format(\DATE_ATOM),
            'resource' => $calendar?->name,
            'timezone' => $calendar?->getSchedulingSettings()->timezone ?? 'UTC',
        ];
    }
}
