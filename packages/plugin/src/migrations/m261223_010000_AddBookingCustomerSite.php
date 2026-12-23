<?php

namespace Solspace\Calendar\migrations;

use craft\db\Migration;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Library\Scheduling\BookingSpam;

class m261223_010000_AddBookingCustomerSite extends Migration
{
    public function safeUp(): bool
    {
        foreach ([Booking::TABLE, BookingSpam::TABLE] as $table) {
            if (!$this->db->columnExists($table, 'customerSiteId')) {
                $this->addColumn($table, 'customerSiteId', $this->integer());
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        return false;
    }
}
