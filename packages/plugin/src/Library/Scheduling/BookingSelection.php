<?php

namespace Solspace\Calendar\Library\Scheduling;

use craft\db\Query;
use craft\db\Table;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Elements\Db\BookingQuery;

final class BookingSelection
{
    public static function query(int $calendarId, bool $trashed = false): BookingQuery
    {
        return Booking::find()->status(null)->calendarId($calendarId)->trashed($trashed);
    }

    public static function describe(Booking $booking, \DateTimeZone $zone): array
    {
        return [
            'id' => $booking->id,
            'status' => $booking->bookingStatus,
            'start' => $booking->startDate?->setTimezone($zone)->format(\DATE_ATOM),
            'end' => $booking->endDate?->setTimezone($zone)->format(\DATE_ATOM),
        ];
    }

    /** Lock elements in ID order before reading mutable booking state. */
    public static function locked(array $ids, callable $operation): mixed
    {
        $db = \Craft::$app->getDb();
        sort($ids, \SORT_NUMERIC);

        return $db->transaction(static function () use ($db, $ids, $operation): mixed {
            if (\in_array($db->getDriverName(), ['mysql', 'pgsql'], true)) {
                $command = (new Query())->select('id')->from(Table::ELEMENTS)
                    ->where(['id' => $ids])->orderBy(['id' => \SORT_ASC])->createCommand($db)
                ;
                $db->createCommand($command->getSql().' FOR UPDATE', $command->params)->queryColumn();
            }

            return $operation();
        });
    }

    public static function reason(string $status, ?string $key): ?array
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

        return $options[$key] ?? throw new \InvalidArgumentException('Choose a configured reason for this booking status.');
    }
}
