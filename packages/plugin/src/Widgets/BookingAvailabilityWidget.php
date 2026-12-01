<?php

namespace Solspace\Calendar\Widgets;

use Solspace\Calendar\Calendar;

class BookingAvailabilityWidget extends AbstractBookingWidget
{
    protected const TEMPLATE = 'availability';
    protected const HAS_LIMIT = false;

    public static function displayName(): string
    {
        return Calendar::t('Availability at a Glance');
    }

    protected function widgetData(array $calendars, \DateTimeImmutable $now): array
    {
        $service = Calendar::getInstance()->bookings;
        $rows = [];
        foreach ($calendars as $id => $calendar) {
            $slot = $service->nextAvailableSlot($calendar, $now);
            $start = $slot ? new \DateTimeImmutable($slot['start']) : null;
            $zone = new \DateTimeZone($calendar->getSchedulingSettings()->timezone);
            $rows[] = [
                'calendar' => $calendar->name,
                'calendarColor' => $calendar->color,
                'active' => $calendar->getSchedulingSettings()->active,
                'start' => $start,
                'timeLabel' => $slot['label'] ?? null,
                'timezone' => $zone->getName(),
                'url' => $this->scheduleUrl([$id => $calendar], ($start ?? $now)->setTimezone($zone)),
            ];
        }
        usort($rows, static fn (array $a, array $b) => ($a['start']?->getTimestamp() ?? \PHP_INT_MAX) <=> ($b['start']?->getTimestamp() ?? \PHP_INT_MAX));

        return ['rows' => $rows];
    }
}
