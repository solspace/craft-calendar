<?php

namespace Solspace\Calendar\Widgets;

use craft\helpers\UrlHelper;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;

class RecentBookingActivityWidget extends AbstractBookingWidget
{
    public static function displayName(): string
    {
        return Calendar::t('Recent Booking Activity');
    }

    protected function widgetData(array $calendars, \DateTimeImmutable $now): array
    {
        $bookings = $this->bookings($calendars)->bookingStatus([Booking::CONFIRMED, Booking::DECLINED, Booking::CANCELLED])
            ->andWhere(['not', ['calendar_bookings.statusChangedAt' => null]])
            ->orderBy(['calendar_bookings.statusChangedAt' => \SORT_DESC, 'calendar_bookings.id' => \SORT_DESC])
            ->limit($this->limit)->all()
        ;
        $statuses = Booking::statusOptions();
        $rows = [];
        foreach ($bookings as $booking) {
            $calendar = $calendars[$booking->calendarId];
            $rows[] = $this->bookingRow($booking, $calendar, $calendar->getSchedulingSettings()->timezone, [
                'badge' => $statuses[$booking->bookingStatus],
                'tone' => match ($booking->bookingStatus) {
                    Booking::CONFIRMED => 'success',
                    Booking::CANCELLED => 'error',
                    default => 'neutral',
                },
                'timestamp' => $booking->statusChangedAt,
            ]);
        }

        return [
            'groups' => [['rows' => $rows]],
            'showDates' => true,
            'emptyMessage' => Calendar::t('No recent booking activity.'),
            'footerLabel' => Calendar::t('View Bookings'),
            'footerUrl' => UrlHelper::cpUrl('calendar/bookings', ['calendarIds' => implode(',', array_keys($calendars)), 'sort' => 'updated-desc']),
        ];
    }
}
