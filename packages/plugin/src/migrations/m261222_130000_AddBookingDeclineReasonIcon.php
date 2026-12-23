<?php

namespace Solspace\Calendar\migrations;

use craft\db\Migration;
use Solspace\Calendar\Elements\Booking;

class m261222_130000_AddBookingDeclineReasonIcon extends Migration
{
    public function safeUp(): bool
    {
        if (!$this->db->columnExists(Booking::TABLE, 'declineReasonIcon')) {
            $this->addColumn(Booking::TABLE, 'declineReasonIcon', $this->text());
        }

        return true;
    }

    public function safeDown(): bool
    {
        return false;
    }
}
