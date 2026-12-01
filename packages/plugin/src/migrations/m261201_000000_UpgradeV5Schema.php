<?php

namespace Solspace\Calendar\migrations;

use Solspace\Calendar\Library\Migrations\Calendar6Schema;
use Solspace\Calendar\Library\Migrations\Table;

class m261201_000000_UpgradeV5Schema extends Calendar6Schema
{
    private const EXISTING_TABLE_COLUMNS = [
        'calendar_calendars' => ['type', 'scheduling', 'defaultTimezone'],
        'calendar_events' => ['seriesId', 'timezone', 'repeatType', 'repeatEndType', 'expiryDate'],
    ];

    protected function beforeInstall(): bool
    {
        foreach (parent::defineTableData() as $table) {
            $name = $table->getDatabaseName();
            $fields = $table->getFieldArray();
            foreach (self::EXISTING_TABLE_COLUMNS[$table->getName()] ?? [] as $column) {
                if (!$this->db->columnExists($name, $column)) {
                    $this->addColumn($name, $column, $fields[$column]);
                }
            }
        }

        $this->alterColumn('{{%calendar_events}}', 'rrule', $this->longText());
        $this->createIndexIfMissing('{{%calendar_events}}', ['seriesId']);
        $this->createIndexIfMissing('{{%calendar_events}}', ['expiryDate']);

        return true;
    }

    protected function defineTableData(): array
    {
        $legacyTables = ['calendar_calendars', 'calendar_calendar_sites', 'calendar_events', 'calendar_exceptions', 'calendar_select_dates'];

        return array_filter(
            parent::defineTableData(),
            static fn (Table $table): bool => !\in_array($table->getName(), $legacyTables, true),
        );
    }

    protected function beforeUninstall(): bool
    {
        return false;
    }
}
