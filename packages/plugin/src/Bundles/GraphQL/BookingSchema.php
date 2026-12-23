<?php

namespace Solspace\Calendar\Bundles\GraphQL;

use craft\gql\GqlEntityRegistry;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use Solspace\Calendar\Bundles\GraphQL\Resolvers\BookingResolver;

final class BookingSchema
{
    public static function queries(): array
    {
        if (!BookingPermissions::exposes('read')) {
            return [];
        }

        $resolver = new BookingResolver();
        $location = self::location();
        $trashed = ['trashed' => ['type' => Type::nonNull(Type::boolean()), 'defaultValue' => false]];
        $page = ['limit' => ['type' => Type::int(), 'defaultValue' => 25], 'offset' => ['type' => Type::int(), 'defaultValue' => 0]];

        return [
            self::field('booking', self::bookingType(), $location + self::id() + $trashed, [$resolver, 'one']),
            self::field('bookings', Type::listOf(Type::nonNull(self::bookingType())), $location + $trashed + $page + [
                'status' => ['type' => Type::string()],
                'from' => ['type' => Type::string(), 'description' => 'First local day, YYYY-MM-DD. Supply both dates to filter by an inclusive range.'],
                'through' => ['type' => Type::string()],
            ], [$resolver, 'many']),
            self::field('bookingAvailability', Type::listOf(Type::nonNull(self::object('CalendarBookingSlot', [
                'start' => Type::string(),
                'end' => Type::string(),
                'label' => Type::string(),
            ]))), $location + ['date' => ['type' => Type::nonNull(Type::string()), 'description' => 'Local day in YYYY-MM-DD format.']], [$resolver, 'availability']),
        ];
    }

    public static function mutations(): array
    {
        $resolver = new BookingResolver();
        $location = self::location();
        $details = [
            'customerName' => ['type' => Type::string()],
            'customerEmail' => ['type' => Type::string()],
            'notes' => ['type' => Type::string()],
            'fields' => ['type' => Type::string(), 'description' => 'A JSON object of booking custom field handles and input values.'],
        ];
        $time = [
            'start' => ['type' => Type::string(), 'description' => 'An ISO 8601 time with seconds and a timezone offset.'],
            'end' => ['type' => Type::string(), 'description' => 'An ISO 8601 time with seconds and a timezone offset.'],
            'status' => ['type' => Type::string()],
        ];
        $fields = [];
        if (BookingPermissions::exposes('create')) {
            $fields[] = self::field('createBooking', self::bookingType(), $location + array_replace($details + $time, [
                'customerName' => ['type' => Type::nonNull(Type::string())],
                'customerEmail' => ['type' => Type::nonNull(Type::string())],
                'start' => ['type' => Type::nonNull(Type::string()), 'description' => $time['start']['description']],
            ]), [$resolver, 'create']);
        }
        if (BookingPermissions::exposes('save')) {
            $fields[] = self::field('updateBooking', self::bookingType(), $location + self::id() + $details + $time + [
                'targetCalendar' => ['type' => Type::string()],
                'reason' => ['type' => Type::string(), 'description' => 'Configured decline or cancellation reason key.'],
            ], [$resolver, 'update']);
        }
        if (BookingPermissions::exposes('delete')) {
            $fields[] = self::field('trashBooking', self::bookingType(), $location + self::id() + [
                'reason' => ['type' => Type::string(), 'description' => 'Configured decline or cancellation reason key.'],
                'sendEmail' => ['type' => Type::nonNull(Type::boolean()), 'defaultValue' => false],
            ], [$resolver, 'trash']);
        }
        if (BookingPermissions::exposes('restore')) {
            $fields[] = self::field('restoreBooking', self::bookingType(), $location + self::id(), [$resolver, 'restore']);
        }

        return $fields;
    }

    private static function bookingType(): ObjectType
    {
        return self::object('CalendarBooking', [
            'id' => Type::nonNull(Type::int()),
            'calendar' => Type::nonNull(Type::string()),
            'status' => Type::nonNull(Type::string()),
            'start' => Type::string(),
            'end' => Type::string(),
            'timezone' => Type::nonNull(Type::string()),
            'trashed' => Type::nonNull(Type::boolean()),
            'customerName' => Type::string(),
            'customerEmail' => Type::string(),
            'notes' => Type::string(),
        ]);
    }

    private static function object(string $name, array $fields): ObjectType
    {
        return GqlEntityRegistry::getOrCreate($name, static fn () => new ObjectType(['name' => $name, 'fields' => $fields]));
    }

    private static function location(): array
    {
        return [
            'calendar' => ['type' => Type::nonNull(Type::string()), 'description' => 'Booking calendar handle.'],
            'siteId' => ['type' => Type::nonNull(Type::int())],
        ];
    }

    private static function id(): array
    {
        return ['id' => ['type' => Type::nonNull(Type::int())]];
    }

    private static function field(string $name, Type $type, array $args, callable $resolve): array
    {
        return compact('name', 'type', 'args', 'resolve');
    }
}
