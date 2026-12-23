<?php

namespace Solspace\Calendar\Bundles\Occurrences;

use Carbon\Carbon;
use RRule\RRuleInterface;
use Solspace\Calendar\Library\RRule\RecurrenceBudget;
use Solspace\Calendar\Library\RRule\RecurrenceLimitException;

/** Bounds synchronous materialization across all queries serving one feed response. */
final class OccurrenceReadBudget
{
    public const MAX_RESULTS = 2000;

    private int $windows = 16;
    private int $occurrences = 25000;

    public function candidateLimit(): int
    {
        return $this->windows + 1;
    }

    public function reserveWindows(int $count): void
    {
        if ($count > $this->windows || $this->occurrences <= 0) {
            throw new RecurrenceLimitException(RecurrenceBudget::ERROR);
        }
        $this->windows -= $count;
    }

    public function chargeSchedule(RRuleInterface $rule, Carbon $through): void
    {
        $this->occurrences -= RecurrenceBudget::check($rule, $through, min($this->occurrences, RecurrenceBudget::MAX_OCCURRENCES));
    }

    public function checkResultCount(int $count): void
    {
        if ($count > self::MAX_RESULTS) {
            throw new RecurrenceLimitException(RecurrenceBudget::ERROR);
        }
    }
}
