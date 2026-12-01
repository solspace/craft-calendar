<?php

namespace Solspace\Calendar\Library\Migrations;

use craft\db\Migration;
use craft\helpers\Db;

abstract class StreamlinedInstallMigration extends Migration
{
    final public function safeUp(): bool
    {
        if (!$this->beforeInstall()) {
            return false;
        }

        $tables = $this->defineTableData();
        foreach ($tables as $table) {
            $tableName = $table->getDatabaseName();
            if (!$this->db->tableExists($tableName)) {
                $table->addField('dateCreated', $this->dateTime()->notNull());
                $table->addField('dateUpdated', $this->dateTime()->notNull());
                $table->addField('uid', $this->uid());

                $this->createTable($tableName, $table->getFieldArray(), $table->getOptions());
            }
            foreach ($table->getIndexes() as $index) {
                $this->createIndexIfMissing($tableName, $index->getColumns(), $index->isUnique());
            }
        }

        foreach ($tables as $table) {
            $tableName = $table->getDatabaseName();
            foreach ($table->getForeignKeys() as $foreignKey) {
                if (null !== Db::findForeignKey($tableName, [$foreignKey->getColumn()], $this->db)) {
                    continue;
                }

                $this->addForeignKey(
                    null,
                    $tableName,
                    $foreignKey->getColumn(),
                    $foreignKey->getDatabaseReferenceTableName(),
                    $foreignKey->getReferenceColumn(),
                    $foreignKey->getOnDelete(),
                    $foreignKey->getOnUpdate()
                );
            }
        }

        return $this->afterInstall();
    }

    final public function safeDown(): bool
    {
        if (!$this->beforeUninstall()) {
            return false;
        }

        if ($this instanceof KeepTablesAfterUninstallInterface) {
            return true;
        }

        foreach (array_reverse($this->defineTableData()) as $table) {
            $this->dropTableIfExists($table->getDatabaseName());
        }

        return $this->afterUninstall();
    }

    /**
     * @return Table[]
     */
    abstract protected function defineTableData(): array;

    protected function beforeInstall(): bool
    {
        return true;
    }

    protected function afterInstall(): bool
    {
        return true;
    }

    protected function beforeUninstall(): bool
    {
        return true;
    }

    protected function afterUninstall(): bool
    {
        return true;
    }
}
