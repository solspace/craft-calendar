<?php

namespace Solspace\Calendar\migrations;

use Solspace\Calendar\Library\Migrations\Calendar6Schema;

class m261223_020000_AddBookingEmailDelivery extends Calendar6Schema
{
    protected function defineTableData(): array
    {
        return [$this->bookingEmailDeliveryTable(), $this->bookingMailgunTokensTable()];
    }

    protected function beforeUninstall(): bool
    {
        return false;
    }
}
