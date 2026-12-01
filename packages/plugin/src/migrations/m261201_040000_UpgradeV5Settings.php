<?php

namespace Solspace\Calendar\migrations;

use craft\db\Migration;
use craft\services\ProjectConfig;
use Solspace\Calendar\Models\SettingsModel;

class m261201_040000_UpgradeV5Settings extends Migration
{
    public function safeUp(): bool
    {
        $projectConfig = \Craft::$app->getProjectConfig();
        $path = ProjectConfig::PATH_PLUGINS.'.calendar.settings';
        $settings = $projectConfig->get($path) ?? [];
        $migrated = SettingsModel::migrateDefaultView($settings);
        if ($migrated !== $settings) {
            $projectConfig->set($path, $migrated);
        }

        return true;
    }

    public function safeDown(): bool
    {
        return false;
    }
}
