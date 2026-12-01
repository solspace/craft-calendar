<?php

namespace Solspace\Calendar\Widgets;

use craft\helpers\Db;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;

class TodaysBookingsWidget extends AbstractBookingWidget
{
    public static function displayName(): string
    {
        return Calendar::t('Today’s Bookings');
    }

    protected function widgetData(array $calendars, \DateTimeImmutable $now): array
    {
        $today = $now->setTime(0, 0);
        $timezone = $now->getTimezone()->getName();
        $nowUtc = Db::prepareDateForDb($now);
        $query = $this->bookings($calendars)->bookingStatus(Booking::CONFIRMED)
            ->andWhere(['>', 'calendar_bookings.endDate', Db::prepareDateForDb($today)])
            ->andWhere(['<', 'calendar_bookings.startDate', Db::prepareDateForDb($today->modify('+1 day'))])
        ;
        $remaining = (clone $query)->andWhere(['>', 'calendar_bookings.endDate', $nowUtc])
            ->orderBy(['calendar_bookings.startDate' => \SORT_ASC, 'calendar_bookings.id' => \SORT_ASC])->limit($this->limit)->all()
        ;
        $completedLimit = $this->limit - \count($remaining);
        $completed = $completedLimit > 0 ? $query->andWhere(['<=', 'calendar_bookings.endDate', $nowUtc])
            ->orderBy(['calendar_bookings.startDate' => \SORT_DESC, 'calendar_bookings.id' => \SORT_DESC])->limit($completedLimit)->all() : [];

        $bookings = [...$completed, ...$remaining];
        usort($bookings, static fn (Booking $a, Booking $b) => [$a->startDate, $a->id] <=> [$b->startDate, $b->id]);
        $rows = [];
        foreach ($bookings as $booking) {
            $badge = $booking === ($remaining[0] ?? null)
                ? Calendar::t($booking->startDate <= $now ? 'In progress' : 'Up next')
                : null;
            $rows[] = $this->bookingRow($booking, $calendars[$booking->calendarId], $timezone, ['badge' => $badge, 'tone' => 'notice']);
        }

        return [
            'groups' => [['rows' => $rows]],
            'summaryDate' => $today,
            'summaryIcon' => 'calendar',
            'emptyMessage' => Calendar::t('No confirmed bookings today.'),
            'footerLabel' => Calendar::t('View Today’s Schedule'),
            'footerUrl' => $this->scheduleUrl($calendars, $today),
        ];
    }
}
