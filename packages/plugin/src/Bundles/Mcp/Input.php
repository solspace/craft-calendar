<?php

namespace Solspace\Calendar\Bundles\Mcp;

use Carbon\Carbon;
use Mcp\Exception\ToolCallException;

final class Input
{
    public const MAX_PAGE_SIZE = 100;

    public static function instant(string $value): \DateTimeImmutable
    {
        if (str_ends_with($value, 'Z')) {
            $value = substr($value, 0, -1).'+00:00';
        }
        $date = str_contains($value, "\0") ? false : \DateTimeImmutable::createFromFormat(\DATE_ATOM, $value);
        if (!$date || $date->format(\DATE_ATOM) !== $value || !preg_match('/[+-](?:0\d|1[0-4]):[0-5]\d$/D', $value)) {
            throw new ToolCallException('Enter a valid ISO 8601 date and time with seconds and a timezone offset.');
        }

        return $date;
    }

    /** Calendar stores event and occurrence dates as floating wall times. */
    public static function localDate(string $value, bool $withTime = false): Carbon
    {
        $format = match (true) {
            !$withTime => 'Y-m-d',
            16 === \strlen($value) => 'Y-m-d\TH:i',
            default => 'Y-m-d\TH:i:s',
        };
        $date = str_contains($value, "\0") ? false : \DateTimeImmutable::createFromFormat('!'.$format, $value, new \DateTimeZone('UTC'));
        if (!$date || $date->format($format) !== $value || str_starts_with($value, '0000')) {
            $expected = $withTime ? 'YYYY-MM-DDTHH:mm or YYYY-MM-DDTHH:mm:ss without an offset' : 'YYYY-MM-DD';

            throw new ToolCallException('Enter a valid date in '.$expected.' format.');
        }

        return Carbon::instance($date);
    }

    /** @return array{Carbon, Carbon} Start of the first day and start of the day after the last day. */
    public static function days(string $from, string $through): array
    {
        $start = self::localDate($from);
        $end = self::localDate($through)->addDay();
        if ($end <= $start || $start->diffInDays($end) > 366) {
            throw new ToolCallException('Choose a date range of 1 to 366 days.');
        }

        return [$start, $end];
    }

    public static function page(int $limit, int $offset, array $rows): array
    {
        $hasMore = \count($rows) > $limit;

        return [\array_slice($rows, 0, $limit), $hasMore ? $offset + $limit : null];
    }

    public static function validatePage(int $limit, int $offset): void
    {
        if ($limit < 1 || $limit > self::MAX_PAGE_SIZE || $offset < 0) {
            throw new ToolCallException('Use a limit from 1 to 100 and a non-negative offset.');
        }
    }
}
