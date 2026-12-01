<?php

namespace Solspace\Calendar\migrations;

use craft\db\Migration;
use Solspace\Calendar\Library\Scheduling\BookingSpam;
use Solspace\Calendar\Records\CalendarRecord;

class m261130_000000_AddBookingSpam extends Migration
{
    public function safeUp(): bool
    {
        if ($this->db->tableExists(BookingSpam::TABLE)) {
            return true;
        }

        $this->createTable(BookingSpam::TABLE, [
            'id' => $this->primaryKey(),
            'calendarId' => $this->integer()->notNull(),
            'startDate' => $this->dateTime()->notNull(),
            'endDate' => $this->dateTime()->notNull(),
            'customerName' => $this->string()->notNull(),
            'customerEmail' => $this->string()->notNull(),
            'notes' => $this->text()->notNull(),
            'fields' => $this->text()->notNull(),
            'reason' => $this->string(32)->notNull(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);
        $this->addForeignKey(null, BookingSpam::TABLE, ['calendarId'], CalendarRecord::TABLE, ['id'], 'CASCADE');
        $this->createIndex(null, BookingSpam::TABLE, ['calendarId', 'dateCreated']);
        $this->createIndex(null, BookingSpam::TABLE, ['dateCreated']);

        return true;
    }

    public function safeDown(): bool
    {
        return false;
    }
}
