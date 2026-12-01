<?php

namespace Solspace\Calendar\Widgets;

use craft\db\Query;
use craft\db\Table;
use craft\helpers\Db;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Library\Scheduling\Schedule;

class BookingOverviewWidget extends AbstractBookingWidget
{
    protected const TEMPLATE = 'overview';
    protected const HAS_LIMIT = false;

    public bool $showAvailability = false;

    public static function displayName(): string
    {
        return Calendar::t('Booking Overview');
    }

    protected function extraSettings(): array
    {
        return [
            'label' => Calendar::t('Show availability'),
            'instructions' => Calendar::t('Show how much time staff can still book this week.'),
            'id' => 'showAvailability',
            'name' => 'showAvailability',
            'on' => $this->showAvailability,
        ];
    }

    protected function widgetData(array $calendars, \DateTimeImmutable $now): array
    {
        $statuses = [
            Booking::CONFIRMED => Calendar::t('Confirmed'),
            Booking::REQUESTED => Calendar::t('Pending'),
            Booking::CANCELLED => Calendar::t('Cancelled'),
        ];
        $query = (new Query())->select(['b.bookingStatus', 'total' => 'COUNT(*)'])
            ->from(['b' => Booking::TABLE])
            ->innerJoin(['e' => Table::ELEMENTS], '[[e.id]] = [[b.id]]')
            ->where(['b.calendarId' => array_keys($calendars), 'b.bookingStatus' => array_keys($statuses), 'e.dateDeleted' => null, 'e.draftId' => null, 'e.revisionId' => null])
            ->groupBy('b.bookingStatus')
        ;
        $week = Schedule::weekStart($now->setTime(0, 0), Calendar::getInstance()->settings->getFirstDayOfWeek());
        $weeks = [];
        for ($start = $week->modify('-3 weeks'); $start <= $week; $start = $end) {
            $end = $start->modify('+1 week');
            $results = (clone $query)->andWhere(['>=', 'b.startDate', Db::prepareDateForDb($start)])
                ->andWhere(['<', 'b.startDate', Db::prepareDateForDb($end)])->all()
            ;
            $counts = array_replace(array_fill_keys(array_keys($statuses), 0), array_map('intval', array_column($results, 'total', 'bookingStatus')));
            $weeks[] = ['start' => $start, 'counts' => $counts, 'total' => array_sum($counts)];
        }

        return [
            'weeks' => $weeks,
            'statuses' => $statuses,
            'peak' => max(1, ...array_column($weeks, 'total')),
            'currentCounts' => end($weeks)['counts'],
            'footerUrl' => $this->scheduleUrl($calendars, $week, 'week'),
            'availability' => $this->showAvailability
                ? Calendar::getInstance()->bookings->remainingAvailability($calendars, $now, $week->modify('+1 week'))
                : null,
        ];
    }
}
