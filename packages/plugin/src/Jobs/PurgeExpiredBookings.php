<?php

namespace Solspace\Calendar\Jobs;

use craft\queue\BaseJob;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Scheduling\BookingRetention;

class PurgeExpiredBookings extends BaseJob
{
    public int $runAt;
    public int $afterId;

    public function execute($queue): void
    {
        BookingRetention::runBatch($this->runAt, $this->afterId);
    }

    protected function defaultDescription(): ?string
    {
        return Calendar::t('Purge expired bookings');
    }
}
