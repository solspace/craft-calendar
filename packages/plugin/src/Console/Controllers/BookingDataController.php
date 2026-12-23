<?php

namespace Solspace\Calendar\Console\Controllers;

use craft\console\Controller;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Scheduling\BookingData;
use yii\console\ExitCode;

class BookingDataController extends Controller
{
    public bool $dryRun = false;

    /** One-time preview cutoff in YYYY-MM-DD format (UTC). */
    public string $cutoff = '';

    public function options($actionID): array
    {
        return [...parent::options($actionID), 'preview' === $actionID ? 'cutoff' : 'dryRun'];
    }

    /** List bookings eligible at a one-time cutoff (YYYY-MM-DD, midnight UTC). */
    public function actionPreview(): int
    {
        if (!Calendar::getInstance()->isPro()) {
            $this->stderr("Booking retention previews require Calendar Pro.\n");

            return ExitCode::UNAVAILABLE;
        }

        $cutoff = \DateTimeImmutable::createFromFormat('!Y-m-d', $this->cutoff, new \DateTimeZone('UTC'));
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        if (!$cutoff || $cutoff->format('Y-m-d') !== $this->cutoff || $cutoff > $now) {
            $this->stderr("Pass a valid cutoff date in YYYY-MM-DD format, no later than today (UTC).\n");

            return ExitCode::USAGE;
        }

        $this->stdout('Retention preview through '.$cutoff->format('Y-m-d H:i:s').' UTC'.\PHP_EOL);
        $this->stdout("ID\tCalendar\tStatus\tEnds (UTC)\tLast updated (UTC)\tIn Trash\n");

        $count = 0;
        foreach (BookingData::preview($cutoff) as $booking) {
            $this->stdout(implode("\t", [
                $booking['id'],
                $booking['calendarHandle'] ?? '#'.$booking['calendarId'],
                $booking['bookingStatus'],
                $booking['endDate'],
                $booking['dateUpdated'],
                null !== $booking['dateDeleted'] ? 'Yes' : 'No',
            ]).\PHP_EOL);
            ++$count;
        }
        $this->stdout("Eligible bookings: {$count}\n");

        return ExitCode::OK;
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
