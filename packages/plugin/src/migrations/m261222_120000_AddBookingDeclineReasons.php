<?php

namespace Solspace\Calendar\migrations;

use craft\db\Migration;
use Solspace\Calendar\Elements\Booking;

class m261222_120000_AddBookingDeclineReasons extends Migration
{
    public function safeUp(): bool
    {
        foreach (['declineReasonLabel', 'declineReasonMessage'] as $column) {
            if (!$this->db->columnExists(Booking::TABLE, $column)) {
                $this->addColumn(Booking::TABLE, $column, $this->text());
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        return false;
    }
}
