<?php

namespace Solspace\Calendar\migrations;

use Solspace\Calendar\Library\Migrations\Calendar6Schema;

class m261223_000000_AddBookingActivity extends Calendar6Schema
{
    protected function defineTableData(): array
    {
        return [$this->bookingActivityTable()];
    }

    protected function beforeUninstall(): bool
    {
        return false;
    }
}
