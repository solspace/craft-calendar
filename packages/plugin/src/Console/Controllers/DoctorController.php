<?php

namespace Solspace\Calendar\Console\Controllers;

use craft\console\Controller;
use craft\db\Query;
use craft\queue\Queue;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Models\SchedulingSettings;
use yii\console\ExitCode;

class DoctorController extends Controller
{
    /** Check Calendar migrations, Craft's queue, and booking configuration. */
    public function actionIndex(): int
    {
        $plugin = Calendar::getInstance();
        $this->stdout('Calendar diagnostics on Craft '.\Craft::$app->getVersion().\PHP_EOL);

        $migrator = $plugin->getMigrator();
        $pending = $migrator->getNewMigrations();
        $this->stdout('Calendar migrations pending: '.\count($pending).\PHP_EOL);
        foreach ($pending as $migration) {
            $this->stdout("  {$migration}\n");
        }

        $queueNeedsAttention = $this->reportQueue();
        $bookingRulesValid = true;
        if ($plugin->isPro()) {
            $settings = $plugin->getSettings();
            $days = $settings->getBookingRetentionDays();
            $this->stdout('Booking retention: '.($days ? "{$days} days" : 'off').\PHP_EOL);
            if (!$pending) {
                $bookingRulesValid = $this->reportScheduling($plugin);
            } else {
                $this->stdout("Booking configuration: apply pending Calendar migrations before checking booking rules.\n");
            }
        } else {
            $this->stdout("Booking configuration: Calendar Pro required.\n");
        }

        return $pending || $queueNeedsAttention || !$bookingRulesValid ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }

    private function reportQueue(): bool
    {
        $queue = \Craft::$app->getQueue();
        if (!$queue instanceof Queue) {
            $this->stdout('Craft queue: '.get_debug_type($queue).' (job counts unavailable)'.\PHP_EOL);

            return false;
        }
        if (!$queue->db->getTableSchema($queue->tableName)) {
            $this->stderr("Craft queue: jobs table is missing.\n");

            return true;
        }

        $jobs = (new Query())->from($queue->tableName)->where(['channel' => $queue->channel ?? 'queue']);
        $total = (int) $jobs->count('*', $queue->db);
        $failed = (int) $jobs->andWhere(['fail' => true])->count('*', $queue->db);
        $this->stdout("Craft queue: {$total} jobs in the queue table, {$failed} failed.\n");

        return $failed > 0;
    }

    private function reportScheduling(Calendar $plugin): bool
    {
        $valid = $this->reportRules('Booking defaults', $plugin->getSettings()->getBookingDefaults());
        $count = 0;
        foreach ($plugin->calendars->getAllCalendars() as $calendar) {
            if ($calendar->getIsScheduling()) {
                ++$count;
                $valid = $this->reportRules('Booking calendar #'.$calendar->id, $calendar->getSchedulingSettings()) && $valid;
            }
        }
        $this->stdout("Booking calendars checked: {$count}.\n");

        return $valid;
    }

    private function reportRules(string $label, SchedulingSettings $settings): bool
    {
        if ($settings->validate()) {
            return true;
        }

        $this->stderr($label.' has invalid settings: '.implode(', ', array_keys($settings->getErrors())).\PHP_EOL);

        return false;
    }
}
