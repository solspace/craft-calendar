<?php

namespace Solspace\Calendar\Widgets;

use craft\helpers\Db;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;

class UpcomingBookingsWidget extends AbstractBookingWidget
{
    protected const HAS_SITE_FILTER = true;

    public int $days = 7;

    public static function displayName(): string
    {
        return Calendar::t('Upcoming Bookings');
    }

    protected function defineRules(): array
    {
        return array_merge(parent::defineRules(), [['days', 'in', 'range' => [7, 14]]]);
    }

    protected function extraSettings(): array
    {
        return [
            'label' => Calendar::t('Date range'),
            'name' => 'days',
            'value' => $this->days,
            'errors' => $this->getErrors('days'),
            'options' => [7 => Calendar::t('Next 7 days'), 14 => Calendar::t('Next 14 days')],
        ];
    }

    protected function widgetData(array $calendars, \DateTimeImmutable $now): array
    {
        $timezone = $now->getTimezone()->getName();
        $end = $now->modify('+'.$this->days.' days');
        $bookings = $this->bookings($calendars)->bookingStatus(Booking::CONFIRMED)
            ->andWhere(['>=', 'calendar_bookings.startDate', Db::prepareDateForDb($now)])
            ->andWhere(['<', 'calendar_bookings.startDate', Db::prepareDateForDb($end)])
            ->orderBy(['calendar_bookings.startDate' => \SORT_ASC, 'calendar_bookings.id' => \SORT_ASC])->limit($this->limit)->all()
        ;
        $groups = [];
        foreach ($bookings as $booking) {
            $day = $booking->startDate->setTimezone($now->getTimezone());
            $key = $day->format('Y-m-d');
            $groups[$key]['day'] = $day;
            $groups[$key]['rows'][] = $this->bookingRow($booking, $calendars[$booking->calendarId], $timezone);
        }

        return [
            'summary' => Calendar::t('Next {days} days', ['days' => $this->days]),
            'summaryIcon' => 'calendar-days',
            'groups' => array_values($groups),
            'emptyMessage' => Calendar::t('No upcoming confirmed bookings in this date range.'),
            'footerLabel' => Calendar::t('View Schedule'),
            'footerUrl' => $this->scheduleUrl($calendars, $now, 'week'),
        ];
    }
}
