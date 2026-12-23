<?php

namespace Solspace\Calendar\migrations;

use craft\db\Migration;
use Solspace\Calendar\Elements\Booking;

class m261222_140000_AddBookingCancellationReasons extends Migration
{
    public function safeUp(): bool
    {
        foreach (['cancellationReasonLabel', 'cancellationReasonMessage', 'cancellationReasonIcon'] as $column) {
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
