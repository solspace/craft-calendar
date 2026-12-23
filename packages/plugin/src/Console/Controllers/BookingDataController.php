<?php

namespace Solspace\Calendar\Console\Controllers;

use craft\console\Controller;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Scheduling\BookingData;
use yii\console\ExitCode;

class BookingDataController extends Controller
{
    public bool $dryRun = false;

    public function options($actionID): array
    {
        return [...parent::options($actionID), 'dryRun'];
    }

    /** Permanently erase a batch of bookings that have reached the configured retention limit. */
    public function actionPrune(): int
    {
        $plugin = Calendar::getInstance();
        $days = $plugin->getSettings()->getBookingRetentionDays();
        if (!$plugin->isPro() || 0 === $days) {
            $this->stdout("Booking retention is disabled.\n");

            return ExitCode::OK;
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        if ($this->dryRun) {
            $eligible = \count(BookingData::expiredIds($days, $now));
            $this->stdout("Bookings eligible in this batch: {$eligible}\n");

            return ExitCode::OK;
        }

        $result = BookingData::purge($days, $now);
        $this->stdout("Bookings erased: {$result['erased']}. Bookings skipped: {$result['skipped']}.\n");

        return ExitCode::OK;
    }
}
