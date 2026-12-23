<?php

namespace Solspace\Calendar\Library\Migrations;

use craft\base\Field;
use Solspace\Calendar\Bundles\Occurrences\OccurrenceCodeGenerator;
use Solspace\Calendar\Library\Scheduling\BookingActivity;

abstract class Calendar6Schema extends StreamlinedInstallMigration
{
    protected function defineTableData(): array
    {
        return [
            (new Table('calendar_calendars'))
                ->addField('id', $this->primaryKey())
                ->addField('type', $this->string(32)->notNull()->defaultValue('events'))
                ->addField('scheduling', $this->text())
                ->addField('name', $this->string(100)->notNull())
                ->addField('handle', $this->string(100)->notNull()->unique())
                ->addField('description', $this->text())
                ->addField('defaultTimezone', $this->string()->null())
                ->addField('color', $this->string(10)->notNull())
                ->addField('fieldLayoutId', $this->integer())
                ->addField('titleFormat', $this->string())
                ->addField('titleLabel', $this->string()->defaultValue('Title'))
                ->addField('hasTitleField', $this->boolean()->notNull()->defaultValue(true))
                ->addField('titleTranslationMethod', $this->string()->notNull()->defaultValue(Field::TRANSLATION_METHOD_SITE))
                ->addField('titleTranslationKeyFormat', $this->text())
                ->addField('descriptionFieldHandle', $this->string())
                ->addField('locationFieldHandle', $this->string())
                ->addField('icsHash', $this->string())
                ->addField('icsTimezone', $this->string()->null())
                ->addField('allowRepeatingEvents', $this->boolean()->notNull()->defaultValue(true))
                ->addForeignKey('fieldLayoutId', 'fieldlayouts', 'id', ForeignKey::SET_NULL)
                ->addIndex(['name'], true)
                ->addIndex(['handle'], true)
                ->addIndex(['icsHash'], true),

            (new Table('calendar_bookings'))
                ->setPrimaryKey('id')
                ->addField('id', $this->integer()->notNull())
                ->addField('calendarId', $this->integer()->notNull())
                ->addField('customerSiteId', $this->integer())
                ->addField('startDate', $this->dateTime()->notNull())
                ->addField('endDate', $this->dateTime()->notNull())
                ->addField('customerName', $this->string()->notNull())
                ->addField('customerEmail', $this->string()->notNull())
                ->addField('notes', $this->text())
                ->addField('bookingStatus', $this->string(32)->notNull()->defaultValue('requested'))
                ->addField('declineReasonLabel', $this->text())
                ->addField('declineReasonMessage', $this->text())
                ->addField('declineReasonIcon', $this->text())
                ->addField('cancellationReasonLabel', $this->text())
                ->addField('cancellationReasonMessage', $this->text())
                ->addField('cancellationReasonIcon', $this->text())
                ->addField('statusChangedAt', $this->dateTime())
                ->addField('statusChangedById', $this->integer())
                ->addField('statusChangedByName', $this->string())
                ->addField('statusChangeSource', $this->string(32))
                ->addField('notificationUid', $this->string(40))
                ->addField('buffer', $this->integer()->notNull()->defaultValue(0))
                ->addForeignKey('id', 'elements', 'id', ForeignKey::CASCADE)
                ->addForeignKey('calendarId', 'calendar_calendars', 'id', ForeignKey::CASCADE)
                ->addForeignKey('statusChangedById', 'users', 'id', ForeignKey::SET_NULL)
                ->addIndex(['calendarId', 'bookingStatus', 'startDate']),

            $this->bookingActivityTable(),
            $this->bookingEmailDeliveryTable(),
            $this->bookingMailgunTokensTable(),
            $this->bookingRetentionTable(),

            (new Table('calendar_booking_spam'))
                ->addField('id', $this->primaryKey())
                ->addField('calendarId', $this->integer()->notNull())
                ->addField('customerSiteId', $this->integer())
                ->addField('startDate', $this->dateTime()->notNull())
                ->addField('endDate', $this->dateTime()->notNull())
                ->addField('customerName', $this->string()->notNull())
                ->addField('customerEmail', $this->string()->notNull())
                ->addField('notes', $this->text()->notNull())
                ->addField('fields', $this->text()->notNull())
                ->addField('reason', $this->string(32)->notNull())
                ->addForeignKey('calendarId', 'calendar_calendars', 'id', ForeignKey::CASCADE)
                ->addIndex(['calendarId', 'dateCreated'])
                ->addIndex(['dateCreated']),

            (new Table('calendar_booking_rate_limits'))
                ->addField('id', $this->string(64)->notNull()->append('PRIMARY KEY'))
                ->addField('attempts', $this->integer()->notNull()->defaultValue(0))
                ->addField('expiresAt', $this->dateTime()->notNull())
                ->addIndex(['expiresAt']),

            (new Table('calendar_calendar_sites'))
                ->addField('id', $this->primaryKey())
                ->addField('calendarId', $this->integer())
                ->addField('siteId', $this->integer())
                ->addField('enabledByDefault', $this->boolean()->defaultValue(true))
                ->addField('hasUrls', $this->boolean()->defaultValue(false))
                ->addField('uriFormat', $this->string())
                ->addField('template', $this->string())
                ->addForeignKey('siteId', 'sites', 'id', ForeignKey::CASCADE)
                ->addForeignKey('calendarId', 'calendar_calendars', 'id', ForeignKey::CASCADE)
                ->addIndex(['calendarId', 'siteId'], true),

            (new Table('calendar_events'))
                ->addField('internalId', $this->primaryKey())
                ->addField('id', $this->integer()->notNull())
                ->addField('calendarId', $this->integer())
                ->addField('seriesId', $this->integer())
                ->addField('authorId', $this->integer())
                ->addField('timezone', $this->string()->null())
                ->addField('startDate', $this->dateTime()->notNull())
                ->addField('endDate', $this->dateTime()->notNull())
                ->addField('allDay', $this->boolean())
                ->addField('rrule', $this->longText())
                ->addField('repeatType', $this->string(10)->defaultValue('NEVER'))
                ->addField('repeatEndType', $this->string(10)->defaultValue('NEVER'))
                ->addField('freq', $this->string())
                ->addField('interval', $this->integer())
                ->addField('count', $this->integer())
                ->addField('until', $this->dateTime())
                ->addField('byMonth', $this->string())
                ->addField('byYearDay', $this->string())
                ->addField('byMonthDay', $this->string())
                ->addField('byDay', $this->string())
                ->addField('postDate', $this->dateTime())
                ->addField('expiryDate', $this->dateTime())
                ->addForeignKey('id', 'elements', 'id', ForeignKey::CASCADE)
                ->addForeignKey('calendarId', 'calendar_calendars', 'id', ForeignKey::CASCADE)
                ->addForeignKey('authorId', 'users', 'id', ForeignKey::SET_NULL)
                ->addIndex(['id'], true)
                ->addIndex(['postDate'])
                ->addIndex(['expiryDate'])
                ->addIndex(['calendarId'])
                ->addIndex(['seriesId'])
                ->addIndex(['authorId'])
                ->addIndex(['startDate'])
                ->addIndex(['endDate'])
                ->addIndex(['startDate', 'endDate'])
                ->addIndex(['until']),

            (new Table('calendar_exceptions'))
                ->addField('id', $this->primaryKey())
                ->addField('date', $this->dateTime()->notNull())
                ->addField('eventId', $this->integer()->notNull())
                ->addForeignKey('eventId', 'calendar_events', 'id', ForeignKey::CASCADE)
                ->addIndex(['eventId', 'date']),

            (new Table('calendar_select_dates'))
                ->addField('id', $this->primaryKey())
                ->addField('date', $this->dateTime()->notNull())
                ->addField('eventId', $this->integer()->notNull())
                ->addForeignKey('eventId', 'calendar_events', 'id', ForeignKey::CASCADE)
                ->addIndex(['eventId', 'date']),

            (new Table('calendar_events_occurrences'))
                ->setPrimaryKey('eventId', 'recurrenceId')
                ->addField('eventId', $this->integer()->notNull())
                ->addField('calendarId', $this->integer()->notNull())
                ->addField('recurrenceId', $this->dateTime()->notNull())
                ->addField('code', $this->string(OccurrenceCodeGenerator::LENGTH)->notNull())
                ->addField('startDate', $this->dateTime()->notNull())
                ->addField('endDate', $this->dateTime())
                ->addField('allDay', $this->boolean())
                ->addField('cancelled', $this->boolean()->notNull()->defaultValue(false))
                ->addField('overrideId', $this->integer())
                ->addForeignKey(
                    'eventId',
                    'calendar_events',
                    'id',
                    ForeignKey::CASCADE,
                )
                ->addForeignKey(
                    'calendarId',
                    'calendar_calendars',
                    'id',
                    ForeignKey::CASCADE,
                )
                ->addIndex(['calendarId', 'startDate'])
                ->addIndex(['calendarId', 'endDate'])
                ->addIndex(['calendarId', 'startDate', 'endDate'])
                ->addIndex(['calendarId', 'endDate', 'startDate'])
                ->addIndex(['eventId', 'endDate'])
                ->addIndex(['startDate'])
                ->addIndex(['endDate'])
                ->addIndex(['startDate', 'endDate'])
                ->addIndex(['endDate', 'startDate'])
                ->addIndex(['overrideId'])
                ->addIndex(['code'], true),

            (new Table('calendar_occurrence_codes'))
                ->setPrimaryKey('eventId', 'recurrenceId')
                ->addField('eventId', $this->integer()->notNull())
                ->addField('recurrenceId', $this->dateTime()->notNull())
                ->addField('code', $this->string(OccurrenceCodeGenerator::LENGTH)->notNull())
                ->addForeignKey(
                    'eventId',
                    'calendar_events',
                    'id',
                    ForeignKey::CASCADE,
                )
                ->addIndex(['code'], true),

            (new Table('calendar_occurrence_overrides'))
                ->setPrimaryKey('id')
                ->addField('id', $this->integer()->notNull())
                ->addField('primaryOwnerId', $this->integer()->notNull())
                ->addField('recurrenceId', $this->dateTime()->notNull())
                ->addField('startDate', $this->dateTime())
                ->addField('endDate', $this->dateTime())
                ->addField('allDay', $this->boolean())
                ->addField('cancelled', $this->boolean()->notNull()->defaultValue(false))
                ->addField('orphaned', $this->boolean()->notNull()->defaultValue(false))
                ->addForeignKey('id', 'elements', 'id', ForeignKey::CASCADE)
                ->addForeignKey('primaryOwnerId', 'elements', 'id', ForeignKey::CASCADE)
                ->addIndex(['primaryOwnerId', 'recurrenceId']),

            (new Table('calendar_occurrence_overrides_sites'))
                ->setPrimaryKey('id', 'siteId')
                ->addField('id', $this->integer()->notNull())
                ->addField('siteId', $this->integer()->notNull())
                ->addField('overriddenFields', $this->json())
                ->addForeignKey('id', 'elements', 'id', ForeignKey::CASCADE)
                ->addForeignKey('siteId', 'sites', 'id', ForeignKey::CASCADE),

            (new Table('calendar_events_occurrence_windows'))
                ->setPrimaryKey('eventId')
                ->addField('eventId', $this->integer()->notNull())
                ->addField('generatedThrough', $this->dateTime()->notNull())
                ->addForeignKey(
                    'eventId',
                    'calendar_events',
                    'id',
                    ForeignKey::CASCADE,
                )
                ->addIndex(['generatedThrough']),

            (new Table('calendar_event_splits'))
                ->setPrimaryKey('eventId')
                ->addField('eventId', $this->integer()->notNull())
                ->addField('splitAt', $this->dateTime()->notNull())
                ->addForeignKey(
                    'eventId',
                    'calendar_events',
                    'id',
                    ForeignKey::CASCADE,
                ),
        ];
    }

    protected function bookingRetentionTable(): Table
    {
        return (new Table('calendar_booking_retention'))
            ->setPrimaryKey('id')
            ->addField('id', $this->integer()->notNull())
            ->addField('runAt', $this->bigInteger()->notNull())
            ->addField('afterId', $this->integer()->notNull())
            ->addField('queuedThrough', $this->bigInteger()->notNull())
        ;
    }

    protected function bookingActivityTable(): Table
    {
        return (new Table(BookingActivity::TABLE_NAME))
            ->addField('id', $this->primaryKey())
            ->addField('bookingId', $this->integer()->notNull())
            ->addField('type', $this->string(32)->notNull())
            ->addField('data', $this->text()->notNull())
            ->addForeignKey('bookingId', 'calendar_bookings', 'id', ForeignKey::CASCADE)
            ->addIndex(['bookingId', 'id'])
        ;
    }

    protected function bookingEmailDeliveryTable(): Table
    {
        return (new Table('calendar_booking_email_delivery'))
            ->setPrimaryKey('reference')
            ->addField('reference', $this->string(32)->notNull())
            ->addField('provider', $this->string(16)->notNull())
            ->addField('bookingId', $this->integer()->notNull())
            ->addField('notification', $this->string(32)->notNull())
            ->addField('recipientDigest', $this->string(64)->notNull())
            ->addField('delivered', $this->boolean()->notNull()->defaultValue(false))
            ->addField('bounced', $this->boolean()->notNull()->defaultValue(false))
            ->addForeignKey('bookingId', 'calendar_bookings', 'id', ForeignKey::CASCADE)
        ;
    }

    protected function bookingMailgunTokensTable(): Table
    {
        return (new Table('calendar_booking_mailgun_tokens'))
            ->setPrimaryKey('digest')
            ->addField('digest', $this->string(64)->notNull())
            ->addField('expiresAt', $this->bigInteger()->notNull())
            ->addIndex(['expiresAt'])
        ;
    }
}
