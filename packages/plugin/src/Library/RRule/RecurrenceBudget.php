<?php

namespace Solspace\Calendar\Library\RRule;

use RRule\RRuleInterface;
use RRule\RSet;

final class RecurrenceBudget
{
    public const MAX_OCCURRENCES = 10000;
    public const MAX_WINDOW = '+10 years';
    public const ERROR = 'This recurrence rule is too large or complex. Reduce its frequency, date range, or number of occurrences.';

    private const MAX_RULES = 4;
    private const MAX_TIMES_PER_DAY = 24;
    private const MAX_INTERVAL = 366;
    private const MAX_SELECTOR_VALUES = 750;

    /** Count work before exception dates or overlapping rules can hide it. */
    public static function check(RRuleInterface $recurrence, ?\DateTimeInterface $windowEnd = null, int $maxOccurrences = self::MAX_OCCURRENCES): int
    {
        $windowEnd ??= new \DateTimeImmutable(self::MAX_WINDOW, new \DateTimeZone('UTC'));
        $rules = $recurrence->getRRules();
        $count = 0;
        if ($recurrence instanceof RSet) {
            $exclusions = $recurrence->getExRules();
            foreach ($exclusions as $rule) {
                if ($rule->isInfinite()) {
                    throw new RecurrenceLimitException(self::ERROR);
                }
            }
            $rules = array_merge($rules, $exclusions);
            $count = \count($recurrence->getDates()) + \count($recurrence->getExDates());
        }
        if (\count($rules) > self::MAX_RULES || $count > $maxOccurrences) {
            throw new RecurrenceLimitException(self::ERROR);
        }

        foreach ($rules as $rule) {
            $parts = $rule->getRule();
            $timesPerDay = 1;
            $hasSelectors = false;
            foreach ($parts as $part => $value) {
                if (!str_starts_with($part, 'BY') || null === $value) {
                    continue;
                }
                $hasSelectors = true;
                $values = \is_string($value) ? substr_count($value, ',') + 1 : \count((array) $value);
                if ($values > self::MAX_SELECTOR_VALUES) {
                    throw new RecurrenceLimitException(self::ERROR);
                }
                if (\in_array($part, ['BYHOUR', 'BYMINUTE', 'BYSECOND'], true)) {
                    $timesPerDay *= max(1, $values);
                }
            }
            $subDaily = !\in_array($parts['FREQ'], ['DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY'], true);
            if ($timesPerDay > self::MAX_TIMES_PER_DAY || $parts['INTERVAL'] > self::MAX_INTERVAL
                || ($parts['COUNT'] ?? 0) > $maxOccurrences
                || ($subDaily && (!isset($parts['COUNT']) || $hasSelectors))
            ) {
                throw new RecurrenceLimitException(self::ERROR);
            }

            $start = $parts['DTSTART'] ?? new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
            $lastSupportedDate = (clone $start)->modify('+100 years');
            if (isset($parts['UNTIL']) && $parts['UNTIL'] > $lastSupportedDate) {
                throw new RecurrenceLimitException(self::ERROR);
            }

            // Clone the rule so validation leaves no generated dates cached on the actual schedule.
            foreach (clone $rule as $date) {
                if ($rule->isInfinite() && $date > $windowEnd) {
                    break;
                }
                if ($date > $lastSupportedDate || ++$count > $maxOccurrences) {
                    throw new RecurrenceLimitException(self::ERROR);
                }
            }
        }

        return $count;
    }
}
