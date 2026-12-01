<?php

namespace Solspace\Calendar\migrations;

use craft\base\Field;
use Solspace\Calendar\Bundles\Occurrences\OccurrenceCodeGenerator;
use Solspace\Calendar\Library\Migrations\ForeignKey;
use Solspace\Calendar\Library\Migrations\StreamlinedInstallMigration;
use Solspace\Calendar\Library\Migrations\Table;

class Install extends StreamlinedInstallMigration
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
                ->addField('id', $this->primaryKey())
                ->addField('calendarId', $this->integer()->notNull())
                ->addField('startDate', $this->dateTime()->notNull())
                ->addField('endDate', $this->dateTime()->notNull())
                ->addField('customerName', $this->string()->notNull())
                ->addField('customerEmail', $this->string()->notNull())
                ->addField('notes', $this->text())
                ->addField('bookingStatus', $this->string(32)->notNull()->defaultValue('requested'))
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

            (new Table('calendar_booking_spam'))
                ->addField('id', $this->primaryKey())
                ->addField('calendarId', $this->integer()->notNull())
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
                ->addIndex(['eventId', 'date'], false, 'exceptions_'),

            (new Table('calendar_select_dates'))
                ->addField('id', $this->primaryKey())
                ->addField('date', $this->dateTime()->notNull())
                ->addField('eventId', $this->integer()->notNull())
                ->addForeignKey('eventId', 'calendar_events', 'id', ForeignKey::CASCADE)
                ->addIndex(['eventId', 'date'], false, 'select_dates_'),

            (new Table('calendar_events_occurrences'))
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
                    name: 'occurrences_event_id_fk',
                )
                ->addForeignKey(
                    'calendarId',
                    'calendar_calendars',
                    'id',
                    ForeignKey::CASCADE,
                    name: 'occurrences_calendar_id_fk',
                )
                ->addIndex(['calendarId', 'startDate'], name: 'occurrences_calendar_start_idx')
                ->addIndex(['calendarId', 'endDate'], name: 'occurrences_calendar_end_idx')
                ->addIndex(['calendarId', 'startDate', 'endDate'], name: 'occurrences_calendar_start_end_idx')
                ->addIndex(['calendarId', 'endDate', 'startDate'], name: 'occurrences_calendar_end_start_idx')
                ->addIndex(['eventId', 'endDate'], name: 'occurrences_event_end_idx')
                ->addIndex(['startDate'], name: 'occurrences_start_date_idx')
                ->addIndex(['endDate'], name: 'occurrences_end_date_idx')
                ->addIndex(['startDate', 'endDate'], name: 'occurrences_start_end_idx')
                ->addIndex(['endDate', 'startDate'], name: 'occurrences_end_start_idx')
                ->addIndex(['overrideId'], name: 'occurrences_override_idx')
                ->addIndex(['code'], true),

            (new Table('calendar_occurrence_codes'))
                ->addField('eventId', $this->integer()->notNull())
                ->addField('recurrenceId', $this->dateTime()->notNull())
                ->addField('code', $this->string(OccurrenceCodeGenerator::LENGTH)->notNull())
                ->addForeignKey(
                    'eventId',
                    'calendar_events',
                    'id',
                    ForeignKey::CASCADE,
                    name: 'occurrence_codes_event_id_fk',
                )
                ->addIndex(['code'], true),

            (new Table('calendar_occurrence_overrides'))
                ->addField('id', $this->integer()->notNull())
                ->addField('primaryOwnerId', $this->integer()->notNull())
                ->addField('recurrenceId', $this->dateTime()->notNull())
                ->addField('startDate', $this->dateTime())
                ->addField('endDate', $this->dateTime())
                ->addField('allDay', $this->boolean())
                ->addField('cancelled', $this->boolean()->notNull()->defaultValue(false))
                ->addField('orphaned', $this->boolean()->notNull()->defaultValue(false))
                ->addForeignKey('id', 'elements', 'id', ForeignKey::CASCADE, name: 'occurrence_overrides_id_fk')
                ->addForeignKey('primaryOwnerId', 'elements', 'id', ForeignKey::CASCADE, name: 'occurrence_overrides_owner_fk')
                ->addIndex(['primaryOwnerId', 'recurrenceId'], name: 'owner_recurrence_idx'),

            (new Table('calendar_occurrence_overrides_sites'))
                ->addField('id', $this->integer()->notNull())
                ->addField('siteId', $this->integer()->notNull())
                ->addField('overriddenFields', $this->json())
                ->addForeignKey('id', 'elements', 'id', ForeignKey::CASCADE, name: 'occurrence_overrides_sites_id_fk')
                ->addForeignKey('siteId', 'sites', 'id', ForeignKey::CASCADE, name: 'occurrence_overrides_sites_site_fk'),

            (new Table('calendar_events_occurrence_windows'))
                ->addField('eventId', $this->integer()->notNull())
                ->addField('generatedThrough', $this->dateTime()->notNull())
                ->addForeignKey(
                    'eventId',
                    'calendar_events',
                    'id',
                    ForeignKey::CASCADE,
                    name: 'occurrence_windows_event_id_fk',
                )
                ->addIndex(['generatedThrough'], name: 'generated_through_idx'),

            (new Table('calendar_event_splits'))
                ->addField('eventId', $this->integer()->notNull())
                ->addField('splitAt', $this->dateTime()->notNull())
                ->addForeignKey(
                    'eventId',
                    'calendar_events',
                    'id',
                    ForeignKey::CASCADE,
                    name: 'event_splits_event_id_fk',
                ),
        ];
    }

    protected function afterUp(): void
    {
        parent::afterUp();

        $this->addPrimaryKey('pk_calendar_events_occurrences', '{{%calendar_events_occurrences}}', ['eventId', 'recurrenceId']);
        $this->addPrimaryKey('pk_calendar_occurrence_codes', '{{%calendar_occurrence_codes}}', ['eventId', 'recurrenceId']);
        $this->addPrimaryKey('pk_calendar_occurrence_overrides', '{{%calendar_occurrence_overrides}}', ['id']);
        $this->addPrimaryKey('pk_calendar_occurrence_overrides_sites', '{{%calendar_occurrence_overrides_sites}}', ['id', 'siteId']);
        $this->addPrimaryKey('pk_calendar_events_occurrence_windows', '{{%calendar_events_occurrence_windows}}', ['eventId']);
        $this->addPrimaryKey('pk_calendar_event_splits', '{{%calendar_event_splits}}', ['eventId']);
    }
}
