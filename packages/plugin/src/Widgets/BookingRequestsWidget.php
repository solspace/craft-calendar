<?php

namespace Solspace\Calendar\Widgets;

use craft\helpers\UrlHelper;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Library\Scheduling\RequestQueue;

class BookingRequestsWidget extends AbstractBookingWidget
{
    public static function displayName(): string
    {
        return Calendar::t('Booking Requests');
    }

    protected function widgetData(array $calendars, \DateTimeImmutable $now): array
    {
        $service = Calendar::getInstance()->bookings;
        $pending = (new RequestQueue($service))->count(array_keys($calendars));
        $bookings = $pending ? $this->bookings($calendars)->bookingStatus(Booking::REQUESTED)
            ->orderBy(['elements.dateCreated' => \SORT_ASC, 'calendar_bookings.id' => \SORT_ASC])->limit($this->limit)->all() : [];
        $rows = [];
        foreach ($bookings as $booking) {
            $calendar = $calendars[$booking->calendarId];
            $zone = new \DateTimeZone($calendar->getSchedulingSettings()->timezone);
            $date = $booking->startDate->setTimezone($zone)->format('Y-m-d');
            $localNow = $now->setTimezone($zone);
            $today = $localNow->format('Y-m-d');
            $tomorrow = $localNow->modify('+1 day')->format('Y-m-d');
            $badge = match ($date) {
                $today => Calendar::t('Today'),
                $tomorrow => Calendar::t('Tomorrow'),
                default => null,
            };
            $rows[] = $this->bookingRow($booking, $calendar, $zone->getName(), [
                'badge' => $badge,
                'tone' => 'warning',
                'timestamp' => $booking->dateCreated,
                'reviewId' => $service->can($calendar, 'status') ? $booking->id : null,
            ]);
        }

        return [
            'summary' => Calendar::t('{count, plural, one{# pending request} other{# pending requests}}', ['count' => $pending]),
            'summaryIcon' => 'inbox',
            'summaryTone' => $pending ? 'warning' : 'neutral',
            'groups' => [['rows' => $rows]],
            'showDates' => true,
            'emptyMessage' => Calendar::t('No booking requests found.'),
            'footerLabel' => Calendar::t('View Requests'),
            'footerUrl' => UrlHelper::cpUrl('calendar/bookings/requests', ['calendarIds' => implode(',', array_keys($calendars))]),
        ];
    }
}
