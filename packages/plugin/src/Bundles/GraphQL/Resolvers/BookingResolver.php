<?php

namespace Solspace\Calendar\Bundles\GraphQL\Resolvers;

use craft\helpers\Db;
use craft\helpers\Gql;
use craft\mcp\schema\CustomFieldSchema;
use GraphQL\Error\UserError;
use Mcp\Exception\ToolCallException;
use Solspace\Calendar\Bundles\GraphQL\BookingPermissions;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Library\Scheduling\BookingConflictException;
use Solspace\Calendar\Library\Scheduling\BookingSelection;
use Solspace\Calendar\Models\CalendarModel;

final class BookingResolver
{
    public function one(mixed $source, array $args): ?array
    {
        $resource = BookingPermissions::resource($args['calendar'], $args['siteId']);
        $booking = BookingSelection::query($resource->id, $args['trashed'])->id($args['id'])->one();

        return $booking instanceof Booking ? self::result($booking, $resource, $args['trashed']) : null;
    }

    public function many(mixed $source, array $args): array
    {
        $resource = BookingPermissions::resource($args['calendar'], $args['siteId']);
        $limit = $args['limit'] ?? 25;
        $offset = $args['offset'] ?? 0;
        if ($limit < 1 || $limit > 100 || $offset < 0) {
            throw new UserError('Use a limit from 1 to 100 and a non-negative offset.');
        }

        $status = isset($args['status']) ? self::status($args['status']) : null;
        $query = BookingSelection::query($resource->id, $args['trashed'])->bookingStatus($status);
        if (isset($args['from']) || isset($args['through'])) {
            $zone = new \DateTimeZone($resource->getSchedulingSettings()->timezone);
            $start = self::day($args['from'] ?? '', $zone);
            $end = self::day($args['through'] ?? '', $zone)->modify('+1 day');
            if ($end <= $start || $end > $start->modify('+366 days')) {
                throw new UserError('Choose a date range of 1 to 366 days.');
            }
            $query->andWhere(['>', 'calendar_bookings.endDate', Db::prepareDateForDb($start)])
                ->andWhere(['<', 'calendar_bookings.startDate', Db::prepareDateForDb($end)])
            ;
        }

        return array_map(
            static fn (Booking $booking): array => self::result($booking, $resource, $args['trashed']),
            $query->orderBy(['calendar_bookings.startDate' => \SORT_ASC, 'elements.id' => \SORT_ASC])->offset($offset)->limit($limit)->all(),
        );
    }

    public function availability(mixed $source, array $args): array
    {
        $resource = BookingPermissions::resource($args['calendar'], $args['siteId']);
        $date = self::day($args['date'], new \DateTimeZone($resource->getSchedulingSettings()->timezone));

        // Availability reads booking rows directly, outside Craft's element query cache tracking.
        \Craft::$app->getElements()->collectCacheTags(Booking::find()->getCacheTags());

        return Calendar::getInstance()->bookings->availableSlots($resource, $date->format('Y-m-d'), public: false);
    }

    public function create(mixed $source, array $args): array
    {
        $resource = BookingPermissions::resource($args['calendar'], $args['siteId'], 'create');
        $status = self::status($args['status'] ?? Booking::REQUESTED);
        if (!\in_array($status, [Booking::REQUESTED, Booking::CONFIRMED], true)) {
            throw new UserError('Choose requested or confirmed for a new booking.');
        }
        $start = self::instant($args['start']);
        $booking = new Booking([
            'calendarId' => $resource->id,
            'customerSiteId' => $args['siteId'],
            'startDate' => $start,
            'endDate' => isset($args['end']) ? self::instant($args['end']) : $start->setTimestamp($start->getTimestamp() + $resource->getSchedulingSettings()->duration * 60),
            'bookingStatus' => $status,
        ]);
        self::applyDetails($booking, $args);
        self::save($booking);

        return self::result($booking, $resource, false);
    }

    public function update(mixed $source, array $args): array
    {
        $resource = BookingPermissions::resource($args['calendar'], $args['siteId'], 'save');
        $target = isset($args['targetCalendar']) ? BookingPermissions::resource($args['targetCalendar'], $args['siteId'], 'save') : $resource;

        return self::modify($args['id'], $resource, false, static function (Booking $booking) use ($args, $resource, $target): array {
            if ($resource->id !== $target->id && !BookingPermissions::details($resource, $booking->customerSiteId)) {
                throw new UserError('Moving a booking requires customer-detail access to its original resource.');
            }
            $previous = $booking->getRecordData();
            $booking->calendarId = $target->id;
            $booking->bookingStatus = self::status($args['status'] ?? $booking->bookingStatus);
            if (isset($args['start'])) {
                $duration = $booking->endDate->getTimestamp() - $booking->startDate->getTimestamp();
                $booking->startDate = self::instant($args['start']);
                if (!isset($args['end'])) {
                    $booking->endDate = $booking->startDate->setTimestamp($booking->startDate->getTimestamp() + $duration);
                }
            }
            if (isset($args['end'])) {
                $booking->endDate = self::instant($args['end']);
            }
            if (isset($args['reason'])) {
                if ($booking->bookingStatus === $previous['bookingStatus']) {
                    throw new UserError('A booking reason requires a change to declined or cancelled.');
                }
                $booking->applyStatusReason(self::reason($booking->bookingStatus, $args['reason']));
            }
            self::applyDetails($booking, $args);
            self::save($booking, $previous);

            return self::result($booking, $target, false);
        });
    }

    public function trash(mixed $source, array $args): array
    {
        $resource = BookingPermissions::resource($args['calendar'], $args['siteId'], 'delete');

        return self::modify($args['id'], $resource, false, static function (Booking $booking) use ($args, $resource): array {
            $reason = self::reason(Booking::statusAfterTrash($booking->bookingStatus), $args['reason'] ?? null);
            if (!Calendar::getInstance()->bookings->moveToTrash($booking, $reason, $args['sendEmail'] ?? false)) {
                throw new UserError('Could not move the booking to Trash.');
            }

            return self::result($booking, $resource, true);
        });
    }

    public function restore(mixed $source, array $args): array
    {
        $resource = BookingPermissions::resource($args['calendar'], $args['siteId'], 'restore');

        return self::modify($args['id'], $resource, true, static function (Booking $booking) use ($resource): array {
            if (!\Craft::$app->getElements()->restoreElement($booking)) {
                throw new UserError('Could not restore the booking.');
            }

            return self::result($booking, $resource, false);
        });
    }

    private static function modify(int $id, CalendarModel $resource, bool $trashed, callable $operation): array
    {
        try {
            return BookingSelection::locked([$id], static function () use ($id, $resource, $trashed, $operation): array {
                $booking = BookingSelection::query($resource->id, $trashed)->id($id)->one();
                if (!$booking instanceof Booking) {
                    throw new UserError('Booking is unavailable for this resource and action.');
                }

                return $operation($booking);
            });
        } catch (BookingConflictException $exception) {
            throw new UserError($exception->getMessage());
        }
    }

    private static function save(Booking $booking, ?array $previous = null): void
    {
        $service = Calendar::getInstance()->bookings;
        $user = Gql::getSchemaUser();
        if ($user && !$service->canSaveChanges($booking, $previous, $user)) {
            throw new UserError('You do not have permission for this booking change.');
        }
        $booking->savedThroughGraphql = true;
        $booking->setScenario(Booking::SCENARIO_LIVE);
        if (!$service->save($booking)) {
            throw new UserError($booking->getFirstError('startDate') ?: 'Could not save the booking. Check the dates, contact details, and required fields.');
        }
    }

    private static function applyDetails(Booking $booking, array $args): void
    {
        foreach (['customerName', 'customerEmail', 'notes'] as $field) {
            if (isset($args[$field])) {
                $booking->{$field} = 'notes' === $field ? $args[$field] : trim($args[$field]);
            }
        }
        if (isset($args['fields'])) {
            try {
                $values = json_decode($args['fields'], false, 32, \JSON_THROW_ON_ERROR);
                if (!$values instanceof \stdClass) {
                    throw new \InvalidArgumentException();
                }
                $fields = json_decode($args['fields'], true, 32, \JSON_THROW_ON_ERROR);
                $booking->setFieldValues((new CustomFieldSchema())->prepareValues($booking, $fields));
            } catch (\InvalidArgumentException|\JsonException|ToolCallException) {
                throw new UserError('Supply a JSON object with valid booking custom field handles and values.');
            }
        }
    }

    private static function result(Booking $booking, CalendarModel $resource, bool $trashed): array
    {
        $zone = new \DateTimeZone($resource->getSchedulingSettings()->timezone);
        $result = BookingSelection::describe($booking, $zone) + [
            'calendar' => $resource->handle,
            'timezone' => $zone->getName(),
            'trashed' => $trashed,
        ];
        if (BookingPermissions::details($resource, $booking->customerSiteId)) {
            $result += ['customerName' => $booking->customerName, 'customerEmail' => $booking->customerEmail, 'notes' => $booking->notes];
        }

        return $result;
    }

    private static function status(string $status): string
    {
        if (!isset(Booking::statusOptions()[$status])) {
            throw new UserError('Choose requested, confirmed, declined, or cancelled.');
        }

        return $status;
    }

    private static function day(string $input, \DateTimeZone $zone): \DateTimeImmutable
    {
        $value = str_contains($input, "\0") ? false : \DateTimeImmutable::createFromFormat('!Y-m-d', $input, $zone);
        if (!$value || $value->format('Y-m-d') !== $input || str_starts_with($input, '0000')) {
            throw new UserError('Enter a valid date in YYYY-MM-DD format.');
        }

        return $value;
    }

    private static function instant(string $input): \DateTimeImmutable
    {
        $input = str_ends_with($input, 'Z') ? substr($input, 0, -1).'+00:00' : $input;
        $value = str_contains($input, "\0") ? false : \DateTimeImmutable::createFromFormat(\DATE_ATOM, $input);
        if (!$value || $value->format(\DATE_ATOM) !== $input || !preg_match('/[+-](?:0\d|1[0-4]):[0-5]\d$/D', $input) || str_starts_with($input, '0000')) {
            throw new UserError('Enter a valid ISO 8601 time with seconds and a timezone offset.');
        }

        return $value;
    }

    private static function reason(string $status, ?string $key): ?array
    {
        try {
            return BookingSelection::reason($status, $key);
        } catch (\InvalidArgumentException $exception) {
            throw new UserError($exception->getMessage());
        }
    }
}
