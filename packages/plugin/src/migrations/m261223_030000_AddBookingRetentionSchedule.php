<?php

namespace Solspace\Calendar\migrations;

use Solspace\Calendar\Library\Migrations\Calendar6Schema;

class m261223_030000_AddBookingRetentionSchedule extends Calendar6Schema
{
    protected function defineTableData(): array
    {
        return [$this->bookingRetentionTable()];
    }

    protected function beforeUninstall(): bool
    {
        return false;
    }
}
