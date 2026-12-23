<?php

namespace Solspace\Calendar\Library\Scheduling;

use craft\db\Query;
use craft\db\Table;
use craft\helpers\Db;
use craft\helpers\Queue;
use craft\queue\Queue as CraftQueue;
use craft\web\Response;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Jobs\PurgeExpiredBookings;
use Solspace\Calendar\Models\SettingsModel;

final class BookingRetention
{
    public const TABLE = '{{%calendar_booking_retention}}';

    private const DAILY = 86400;
    private const QUEUE_GRACE_PERIOD = 3600;
    private const LOCK = 'calendar-booking-retention';
    private const SCHEDULE = ['id' => 1];
    private const DAYS_PATH = 'plugins.calendar.settings.bookingRetentionDays';
    private const ENABLED_PATH = 'plugins.calendar.enabled';
    private const EDITION_PATH = 'plugins.calendar.edition';

    public static function ensureScheduled(): void
    {
        try {
            if (null === \Craft::$app->getDb()->getTableSchema(self::TABLE)) {
                return;
            }

            $now = time();
            $schedule = self::schedule();
            if ($schedule && (int) $schedule['queuedThrough'] > $now) {
                if ((int) $schedule['runAt'] <= $now) {
                    self::startAutomaticWebRunner();
                }

                return;
            }

            $mutex = \Craft::$app->getMutex();
            if (!$mutex->acquire(self::LOCK, 0)) {
                return;
            }

            try {
                $schedule = self::schedule();
                if ((!$schedule || (int) $schedule['queuedThrough'] <= $now) && self::retentionDays() > 0) {
                    self::enqueue((int) ($schedule['runAt'] ?? $now + self::DAILY), (int) ($schedule['afterId'] ?? 0));
                }
            } finally {
                $mutex->release(self::LOCK);
            }
        } catch (\Exception $exception) {
            \Craft::error($exception, __METHOD__);
        }
    }

    public static function runBatch(int $runAt, int $afterId): void
    {
        if (!Calendar::getInstance()?->isPro() || null === \Craft::$app->getDb()->getTableSchema(self::TABLE)) {
            return;
        }

        $mutex = \Craft::$app->getMutex();
        if (!$mutex->acquire(self::LOCK, 5)) {
            throw new \RuntimeException('Could not lock the booking retention schedule.');
        }

        try {
            $schedule = self::schedule();
            if (!$schedule || (int) $schedule['runAt'] !== $runAt || (int) $schedule['afterId'] !== $afterId || $runAt > time()) {
                return;
            }

            $days = self::retentionDays();
            if (0 === $days) {
                Db::delete(self::TABLE, self::SCHEDULE);

                return;
            }

            $asOf = new \DateTimeImmutable('@'.$runAt);
            ['nextAfterId' => $nextAfterId] = BookingData::purgeBatch($days, $asOf, $afterId);

            if (null !== $nextAfterId) {
                self::enqueue($runAt, $nextAfterId);
            } else {
                self::enqueue(time() + self::DAILY, 0);
            }
        } finally {
            $mutex->release(self::LOCK);
        }
    }

    private static function schedule(): ?array
    {
        $db = \Craft::$app->getDb();

        return $db->usePrimary(static fn () => (new Query())->from(self::TABLE)->where(self::SCHEDULE)->one($db)) ?: null;
    }

    private static function enqueue(int $runAt, int $afterId): void
    {
        $now = time();
        $id = Queue::push(new PurgeExpiredBookings(['runAt' => $runAt, 'afterId' => $afterId]), delay: max(0, $runAt - $now));
        if (null === $id) {
            throw new \RuntimeException('Could not queue booking retention.');
        }

        // A bootstrap can replace a cleared or failed job after its scheduled time.
        Db::upsert(self::TABLE, self::SCHEDULE + [
            'runAt' => $runAt,
            'afterId' => $afterId,
            'queuedThrough' => max($runAt, $now) + self::QUEUE_GRACE_PERIOD,
        ]);
    }

    private static function retentionDays(): int
    {
        // Long-running queue workers may still hold the plugin settings they booted with.
        $app = \Craft::$app;
        $db = $app->getDb();
        $values = $db->usePrimary(static fn () => (new Query())->select(['path', 'value'])->from(Table::PROJECTCONFIG)
            ->where(['path' => [self::DAYS_PATH, self::ENABLED_PATH, self::EDITION_PATH]])->pairs($db));
        if (json_decode($values[self::ENABLED_PATH] ?? 'false') !== true
            || json_decode($values[self::EDITION_PATH] ?? 'null') !== Calendar::EDITION_PRO) {
            return 0;
        }

        $overrides = array_replace(
            $app->getConfig()->getConfigFromFile('calendar'),
            $app->getPlugins()->pluginConfigs['calendar']['settings'] ?? [],
        );
        $days = $overrides['bookingRetentionDays'] ?? json_decode($values[self::DAYS_PATH] ?? '0');

        return \is_int($days) || \is_string($days) ? (new SettingsModel(['bookingRetentionDays' => $days]))->getBookingRetentionDays() : 0;
    }

    private static function startAutomaticWebRunner(): void
    {
        $app = \Craft::$app;
        $request = $app->getRequest();
        if ($request->getIsConsoleRequest() || !$request->getIsSiteRequest() || $request->getIsAjax()
            || !$app->getConfig()->getGeneral()->runQueueAutomatically) {
            return;
        }

        $queue = $app->getQueue();
        if ($queue instanceof CraftQueue && $queue->getHasWaitingJobs()) {
            // Delayed jobs becoming due do not go through CraftQueue::push() on this request.
            $app->getResponse()->on(Response::EVENT_AFTER_PREPARE, [$queue, 'handleResponse']);
        }
    }
}
