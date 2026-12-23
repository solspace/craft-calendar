<?php

namespace Solspace\Calendar\Bundles\Mcp;

use craft\elements\User;
use craft\helpers\Db;
use craft\mcp\attributes\RequiresPermission;
use craft\mcp\schema\CustomFieldSchema;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Elements\Db\BookingQuery;
use Solspace\Calendar\Library\Scheduling\BookingNotifications;
use Solspace\Calendar\Models\BookingNotificationSettings;
use Solspace\Calendar\Models\CalendarModel;

final class BookingTools
{
    private const STATUSES = [Booking::REQUESTED, Booking::CONFIRMED, Booking::DECLINED, Booking::CANCELLED];

    /** @param string $date Date in the scheduling resource’s timezone, as YYYY-MM-DD. */
    #[McpTool(name: 'calendar.bookings.availability', description: 'Check available staff booking slots for a scheduling resource on one local day.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function availability(string $site, string $calendar, string $date): array
    {
        $user = Access::user();
        $site = Access::site($user, $site);
        $calendar = Access::calendar($user, $site, $calendar, scheduling: true);
        Input::localDate($date);

        return [
            'date' => $date,
            'timezone' => $calendar->getSchedulingSettings()->timezone,
            'slots' => Calendar::getInstance()->bookings->availableSlots($calendar, $date, public: false),
        ];
    }

    /**
     * @param string $from    first day in the scheduling resource’s timezone, as YYYY-MM-DD
     * @param string $through last day in that timezone, inclusive, as YYYY-MM-DD
     */
    #[McpTool(name: 'calendar.bookings.list', description: 'List booking IDs, scheduled times, and statuses for a scheduling resource. Uses an inclusive date range up to 366 days.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function bookings(
        string $site,
        string $calendar,
        string $from,
        string $through,
        #[Schema(enum: [null, ...self::STATUSES])]
        ?string $status = null,
        #[Schema(minimum: 1, maximum: Input::MAX_PAGE_SIZE)]
        int $limit = 25,
        #[Schema(minimum: 0)]
        int $offset = 0,
    ): array {
        $user = Access::user();
        $site = Access::site($user, $site);
        $calendar = Access::calendar($user, $site, $calendar, scheduling: true);
        Input::validatePage($limit, $offset);
        [$start, $end] = Input::days($from, $through);
        if (null !== $status && !\in_array($status, self::STATUSES, true)) {
            throw new ToolCallException('Choose requested, confirmed, declined, or cancelled.');
        }

        // Booking elements live on the primary site. The chosen site scopes access to the resource.
        $zone = new \DateTimeZone($calendar->getSchedulingSettings()->timezone);
        $start = new \DateTimeImmutable($start->format('Y-m-d'), $zone);
        $end = new \DateTimeImmutable($end->format('Y-m-d'), $zone);
        $results = self::query()
            ->calendarId($calendar->id)
            ->bookingStatus($status)
            ->andWhere(['>', 'calendar_bookings.endDate', Db::prepareDateForDb($start)])
            ->andWhere(['<', 'calendar_bookings.startDate', Db::prepareDateForDb($end)])
            ->orderBy(['calendar_bookings.startDate' => \SORT_ASC, 'elements.id' => \SORT_ASC])
            ->offset($offset)
            ->limit($limit + 1)
            ->all()
        ;
        [$bookings, $nextOffset] = Input::page($limit, $offset, $results);

        return ['timezone' => $zone->getName(), 'bookings' => array_map(static fn (Booking $booking) => self::describe($booking, $zone), $bookings), 'nextOffset' => $nextOffset];
    }

    #[McpTool(name: 'calendar.bookings.field-schema', description: 'Discover the custom fields staff can fill when creating a booking for this resource.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function fieldSchema(string $site, string $calendar): array
    {
        $user = Access::user();
        $resource = Access::calendar($user, Access::site($user, $site), $calendar, scheduling: true);
        self::requireAction($resource, 'create', $user);

        return ['schema' => (new CustomFieldSchema())->forElement(new Booking(['calendarId' => $resource->id]))];
    }

    /**
     * @param string      $start ISO 8601 from calendar.bookings.availability, including its offset.
     * @param null|string $end   ISO 8601 with offset. Omit for the resource’s default duration.
     */
    #[McpTool(name: 'calendar.bookings.create', description: 'Preview a staff booking and any notification audiences. Repeat the exact proposal with its confirmation token to create the booking. Customer details are accepted as inputs and omitted from results.')]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function create(
        string $site,
        string $calendar,
        string $start,
        #[\SensitiveParameter]
        string $customerName,
        #[\SensitiveParameter]
        string $customerEmail,
        ?string $end = null,
        string $status = Booking::REQUESTED,
        #[\SensitiveParameter]
        string $notes = '',
        #[Schema(definition: EventTools::FIELD_VALUES_SCHEMA)]
        array $fields = [],
        ?string $confirmationToken = null,
    ): array {
        $user = Access::user();
        $site = Access::site($user, $site);
        $resource = Access::calendar($user, $site, $calendar, scheduling: true);
        self::requireAction($resource, 'create', $user);
        if (!\in_array($status, [Booking::REQUESTED, Booking::CONFIRMED], true)) {
            throw new ToolCallException('Choose requested or confirmed for a new booking.');
        }
        $booking = new Booking([
            'calendarId' => $resource->id,
            'startDate' => Input::instant($start),
            'customerName' => trim($customerName),
            'customerEmail' => trim($customerEmail),
            'notes' => $notes,
            'bookingStatus' => $status,
        ]);
        $booking->endDate = null === $end
            ? $booking->startDate->setTimestamp($booking->startDate->getTimestamp() + $resource->getSchedulingSettings()->duration * 60)
            : Input::instant($end);
        $booking->setFieldValues((new CustomFieldSchema())->prepareValues($booking, $fields));

        return self::reviewBooking($user, $site->id, $resource, $booking, null, $confirmationToken, $fields);
    }

    /**
     * @param null|string $start          new start from availability, as ISO 8601 with an offset
     * @param null|string $end            New end as ISO 8601 with an offset. Omit to preserve duration.
     * @param null|string $targetCalendar handle of another scheduling resource on the same site
     */
    #[McpTool(name: 'calendar.bookings.change', description: 'Preview rescheduling a booking, moving it to another resource, or changing its status. Shows whether the change can send notifications. Repeat the exact proposal with its confirmation token to save.')]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function change(
        string $site,
        string $calendar,
        int $bookingId,
        #[Schema(enum: [null, ...self::STATUSES])]
        ?string $status = null,
        ?string $start = null,
        ?string $end = null,
        ?string $targetCalendar = null,
        ?string $confirmationToken = null,
    ): array {
        $user = Access::user();
        $site = Access::site($user, $site);
        $resource = Access::calendar($user, $site, $calendar, scheduling: true);
        $target = null === $targetCalendar ? $resource : Access::calendar($user, $site, $targetCalendar, scheduling: true);
        if ($bookingId < 1 || (null === $status && null === $start && null === $targetCalendar) || (null !== $end && null === $start)) {
            throw new ToolCallException('Provide a booking ID and a new status, resource, or start time. An end time requires a start time.');
        }
        if (null !== $status && !\in_array($status, self::STATUSES, true)) {
            throw new ToolCallException('Choose requested, confirmed, declined, or cancelled.');
        }

        return Review::lockElement($bookingId, static function () use ($user, $site, $resource, $target, $bookingId, $status, $start, $end, $confirmationToken): array {
            $booking = self::query()->calendarId($resource->id)->id($bookingId)->one();
            if (!$booking instanceof Booking) {
                throw new ToolCallException('Booking is unavailable for this resource.');
            }
            $previous = $booking->getRecordData();
            $booking->calendarId = $target->id;
            $booking->bookingStatus = $status ?? $booking->bookingStatus;
            if (null !== $start) {
                $duration = $booking->endDate->getTimestamp() - $booking->startDate->getTimestamp();
                $booking->startDate = Input::instant($start);
                $booking->endDate = null === $end ? $booking->startDate->setTimestamp($booking->startDate->getTimestamp() + $duration) : Input::instant($end);
            }
            if (!BookingNotifications::events($booking->getRecordData(), $previous)) {
                throw new ToolCallException('The proposed schedule and status match the current booking.');
            }

            return self::reviewBooking($user, $site->id, $target, $booking, $previous, $confirmationToken);
        });
    }

    private static function reviewBooking(User $user, int $siteId, CalendarModel $resource, Booking $booking, ?array $previous, ?string $token, array $fields = []): array
    {
        $service = Calendar::getInstance()->bookings;
        if (!$service->canSaveChanges($booking, $previous, $user)) {
            throw new ToolCallException('You do not have permission for this booking change.');
        }
        $booking->setScenario(Booking::SCENARIO_LIVE);
        if (!$booking->validate()) {
            throw new ToolCallException('Check the booking dates, contact details, and required fields.');
        }
        $duration = $booking->endDate->getTimestamp() - $booking->startDate->getTimestamp();
        if ($duration <= 0 || $duration > 86400 || 0 !== $duration % 60) {
            throw new ToolCallException('Booking times must be ordered and span a whole number of minutes up to one day.');
        }

        $settings = $resource->getSchedulingSettings();
        $zone = new \DateTimeZone($settings->timezone);
        $summary = self::describe($booking, $zone);
        if (!\in_array($booking->bookingStatus, [Booking::DECLINED, Booking::CANCELLED], true)) {
            $slots = $service->availableSlots($resource, $booking->startDate->setTimezone($zone)->format('Y-m-d'), public: false, except: $booking->id, duration: intdiv($duration, 60));
            if (!\in_array($summary['start'], array_column($slots, 'start'), true)) {
                throw new ToolCallException('This time is unavailable. Check resource hours, exceptions, and existing bookings.');
            }
        }
        $record = $booking->getRecordData();
        $events = BookingNotifications::events($record, $previous);
        $notifications = BookingNotificationSettings::fromProjectConfig();
        $audiences = [];
        foreach (['admin' => $settings->getNotificationEmails(), 'requester' => $booking->customerEmail] as $audience => $recipients) {
            if ($recipients && $notifications->shouldSend($audience, $events)) {
                $audiences[] = $audience;
            }
        }
        $notice = ['triggers' => $events, 'audiences' => $audiences];
        $intent = [$siteId, $previous, $record, $fields, $notice, $settings->toArray(), $notifications->templates];

        return Review::run('booking', $intent, ['calendar' => $resource->handle, 'proposed' => $summary, 'notifications' => $notice], $token, static function () use ($service, $booking, $zone, $notice): array {
            if (!$service->save($booking)) {
                throw new ToolCallException($booking->getFirstError('startDate') ?: 'The booking could not be saved. Review the current availability and required fields.');
            }

            return ['booking' => self::describe($booking, $zone), 'notifications' => $notice];
        });
    }

    private static function query(): BookingQuery
    {
        $query = Booking::find()->status(null);
        $query->forCalendarMcp = true;

        return $query;
    }

    private static function requireAction(CalendarModel $resource, string $action, User $user): void
    {
        if (!Calendar::getInstance()->bookings->can($resource, $action, $user)) {
            throw new ToolCallException('You do not have permission for this booking action.');
        }
    }

    private static function describe(Booking $booking, \DateTimeZone $zone): array
    {
        return [
            'id' => $booking->id,
            'status' => $booking->bookingStatus,
            'start' => $booking->startDate?->setTimezone($zone)->format(\DATE_ATOM),
            'end' => $booking->endDate?->setTimezone($zone)->format(\DATE_ATOM),
        ];
    }
}
