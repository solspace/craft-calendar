<?php

namespace Solspace\Tests\Unit\Calendar\Library\Scheduling;

use craft\db\Connection;
use craft\helpers\Db;
use craft\i18n\Locale;
use craft\models\FieldLayout;
use craft\services\Elements;
use craft\web\Request;
use craft\web\Response;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Controllers\BookingsController;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Jobs\PurgeExpiredBookings;
use Solspace\Calendar\Library\Scheduling\BookingActivity;
use Solspace\Calendar\Library\Scheduling\BookingConflictException;
use Solspace\Calendar\Library\Scheduling\BookingData;
use Solspace\Calendar\Library\Scheduling\BookingManagement;
use Solspace\Calendar\Library\Scheduling\BookingRateLimit;
use Solspace\Calendar\Library\Scheduling\BookingRetention;
use Solspace\Calendar\Library\Scheduling\RequestQueue;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\SchedulingSettings;
use Solspace\Calendar\Models\SettingsModel;
use Solspace\Calendar\Services\BookingsService;
use Solspace\Calendar\Services\CalendarsService;
use Solspace\Calendar\Services\SettingsService;
use Solspace\Tests\Unit\Calendar\Support\BookingNotificationView;
use yii\mutex\FileMutex;
use yii\mutex\Mutex;

require_once __DIR__.'/../../_support/BookingNotificationView.php';

/**
 * Uses SQLite by default. Set CALENDAR_TEST_DSN (and optional CALENDAR_TEST_USER/
 * CALENDAR_TEST_PASSWORD) to an empty, disposable MySQL/PostgreSQL database.
 *
 * @coversNothing
 */
class BookingStorageTest extends TestCase
{
    private Connection $db;
    private BookingsService $service;
    private mixed $previousApp;
    private mixed $previousPlugin;
    private mixed $previousDb;
    private object $queue;
    private array $tables = ['calendar_booking_activity', 'calendar_bookings', 'calendar_events', 'calendar_calendars', 'elements', 'calendar_booking_rate_limits'];

    protected function setUp(): void
    {
        if (!getenv('CALENDAR_TEST_DSN') && !\extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Requires PDO SQLite or CALENDAR_TEST_DSN.');
        }
        $this->previousApp = \Craft::$app;
        $this->previousPlugin = Calendar::getInstance();
        $property = new \ReflectionProperty(Db::class, '_db');
        $this->previousDb = $property->getValue();
        $property->setValue(null, null);
        $this->queue = new class {
            public array $jobs = [];
            public ?int $lastDelay = null;

            public function priority($value): self
            {
                return $this;
            }

            public function delay($value): self
            {
                $this->lastDelay = $value;

                return $this;
            }

            public function ttr($value): self
            {
                return $this;
            }

            public function push($job): string
            {
                $this->jobs[] = $job;

                return (string) \count($this->jobs);
            }
        };
        $this->connect();
        foreach ($this->tables as $table) {
            $this->db->createCommand('DROP TABLE IF EXISTS '.$table)->execute();
        }
        $this->db->createCommand()->createTable('elements', ['id' => 'integer PRIMARY KEY', 'dateDeleted' => 'datetime', 'dateUpdated' => 'datetime'])->execute();
        $this->db->createCommand()->createTable('calendar_events', ['id' => 'integer PRIMARY KEY', 'calendarId' => 'integer'])->execute();
        $this->db->createCommand()->createTable('calendar_calendars', ['id' => 'integer PRIMARY KEY', 'name' => 'string', 'handle' => 'string', 'type' => 'string', 'scheduling' => 'text'])->execute();
        $this->db->createCommand()->createTable('calendar_bookings', [
            'id' => 'integer PRIMARY KEY', 'calendarId' => 'integer',
            'customerSiteId' => 'integer', 'startDate' => 'datetime', 'endDate' => 'datetime',
            'customerName' => 'string', 'customerEmail' => 'string', 'notes' => 'text', 'bookingStatus' => 'string', 'buffer' => 'integer',
            'declineReasonLabel' => 'text', 'declineReasonMessage' => 'text', 'declineReasonIcon' => 'text',
            'cancellationReasonLabel' => 'text', 'cancellationReasonMessage' => 'text', 'cancellationReasonIcon' => 'text',
            'statusChangedAt' => 'datetime', 'statusChangedById' => 'integer', 'statusChangedByName' => 'string', 'statusChangeSource' => 'string',
            'notificationUid' => 'string', 'dateCreated' => 'datetime', 'dateUpdated' => 'datetime', 'uid' => 'string',
        ])->execute();
        $this->db->createCommand()->createTable('calendar_booking_rate_limits', [
            'id' => 'varchar(64) PRIMARY KEY', 'attempts' => 'integer NOT NULL DEFAULT 0', 'expiresAt' => 'datetime',
            'dateCreated' => 'datetime', 'dateUpdated' => 'datetime', 'uid' => 'string',
        ])->execute();
        $this->db->createCommand()->createTable('calendar_booking_activity', [
            'id' => 'pk',
            'bookingId' => 'integer', 'type' => 'string', 'data' => 'text',
            'dateCreated' => 'datetime', 'dateUpdated' => 'datetime', 'uid' => 'string',
        ])->execute();
        $calendar = new CalendarModel(['id' => 1, 'name' => 'Room', 'type' => CalendarModel::TYPE_BOOKING, 'scheduling' => ['timezone' => 'UTC']]);
        $this->db->createCommand()->insert('calendar_calendars', ['id' => 1, 'name' => 'Room', 'handle' => 'room', 'type' => 'booking', 'scheduling' => json_encode($calendar->getSchedulingSettings()->toArray())])->execute();
        $calendars = $this->createMock(CalendarsService::class);
        $calendars->method('getCalendarById')->willReturn($calendar);
        $this->service = new class extends BookingsService {
            public function assertSaveAllowed(Booking $booking, bool $restoring = false, ?\DateTimeImmutable $now = null): void
            {
                parent::assertSaveAllowed($booking, $restoring, $now ?? new \DateTimeImmutable('2026-10-01T00:00:00Z'));
            }
        };
        $plugin = (new \ReflectionClass(Calendar::class))->newInstanceWithoutConstructor();
        $plugin->edition = Calendar::EDITION_PRO;
        $plugin->setComponents(['calendars' => $calendars, 'bookings' => $this->service]);
        Calendar::setInstance($plugin);
        foreach ([1, 2] as $id) {
            $this->db->createCommand()->insert('elements', ['id' => $id])->execute();
            $booking = $this->booking($id);
            $this->db->createCommand()->insert('calendar_bookings', $booking->getRecordData())->execute();
        }
    }

    protected function tearDown(): void
    {
        if (!isset($this->db)) {
            return;
        }
        foreach ($this->tables as $table) {
            $this->db->createCommand('DROP TABLE IF EXISTS '.$table)->execute();
        }
        $this->db->close();
        \Craft::$app = $this->previousApp;
        Calendar::setInstance($this->previousPlugin);
        (new \ReflectionProperty(Db::class, '_db'))->setValue(null, $this->previousDb);
    }

    public function testCalendarTypeChangesRemainBlockedForTrashedContentAndEveryBookingStatus(): void
    {
        $service = new CalendarsService();
        self::assertFalse($service->hasCalendarContent(2));
        $this->db->createCommand()->insert('elements', ['id' => 99, 'dateDeleted' => '2026-10-11 00:00:00'])->execute();
        $this->db->createCommand()->insert('calendar_events', ['id' => 99, 'calendarId' => 2])->execute();
        self::assertTrue($service->hasCalendarContent(2));
        self::assertFalse($service->hasCalendarContent(3));
        $this->db->createCommand()->delete('calendar_events', ['id' => 99])->execute();
        self::assertFalse($service->hasCalendarContent(2));

        $this->db->createCommand()->update('elements', ['dateDeleted' => '2026-10-11 00:00:00'], ['id' => 1])->execute();
        foreach ([Booking::REQUESTED, Booking::CONFIRMED, Booking::DECLINED, Booking::CANCELLED] as $status) {
            $this->db->createCommand()->update('calendar_bookings', ['bookingStatus' => $status], ['calendarId' => 1])->execute();
            self::assertTrue($service->hasCalendarContent(1));
            $calendar = new CalendarModel(['id' => 1, 'type' => CalendarModel::TYPE_EVENTS]);
            self::assertFalse($service->saveCalendar($calendar, false));
            self::assertTrue($calendar->hasErrors('type'));
            self::assertSame('booking', $this->db->createCommand('SELECT type FROM calendar_calendars WHERE id=1')->queryScalar());
        }
    }

    public function testCustomerRescheduleUsesTheCalendarsApprovalRule(): void
    {
        $pluginSettings = $this->createMock(SettingsService::class);
        $pluginSettings->method('getSettingsModel')->willReturn(new SettingsModel());
        Calendar::getInstance()->set('settings', $pluginSettings);
        $elements = $this->createMock(Elements::class);
        $elements->method('saveElement')->willReturnCallback(static function (Booking $booking): bool {
            $booking->afterSave(false);

            return true;
        });
        \Craft::$app->elements = $elements;
        \Craft::$app->notificationTemplates = ['requester' => ['enabled' => false], 'admin' => ['enabled' => false]];
        $start = (new \DateTimeImmutable('tomorrow', new \DateTimeZone('UTC')))->setTime(9, 0);

        foreach ([Booking::REQUESTED => true, Booking::CONFIRMED => false] as $expectedStatus => $requireApproval) {
            $settings = new SchedulingSettings(['requireApproval' => $requireApproval, 'allowCustomerRescheduling' => true]);
            $this->db->createCommand()->update('calendar_calendars', ['scheduling' => json_encode($settings->toArray())], ['id' => 1])->execute();
            $booking = $this->booking($requireApproval ? 1 : 2);
            $booking->startDate = $start;
            $booking->endDate = $start->modify('+30 minutes');
            $booking->bookingStatus = Booking::CONFIRMED;
            Db::update(Booking::TABLE, $booking->getRecordData(), ['id' => $booking->id]);
            $service = $this->getMockBuilder(BookingsService::class)->onlyMethods(['customerBooking'])->getMock();
            $service->method('customerBooking')->willReturn($booking);

            $newStart = $start->modify($requireApproval ? '+1 hour' : '+2 hours');
            $updated = $service->manageCustomerBooking('test', 'reschedule', BookingManagement::snapshot($booking), '', $newStart);

            self::assertSame($expectedStatus, $updated->bookingStatus);
            $stored = $this->db->createCommand('SELECT * FROM calendar_bookings WHERE id = :id', [':id' => $booking->id])->queryOne();
            self::assertSame($expectedStatus, $stored['bookingStatus']);
            self::assertSame(Db::prepareDateForDb($newStart), $stored['startDate']);
            $activity = BookingActivity::forBooking($booking->id);
            self::assertCount(1, $activity);
            self::assertSame($requireApproval ? 'requestedNewTime' : 'rescheduled', $activity[0]['type']);
            self::assertSame('customer', $activity[0]['data']['source']);
            self::assertSame($start->format(\DATE_ATOM), $activity[0]['data']['previous']['start']);
            self::assertSame($newStart->format(\DATE_ATOM), $activity[0]['data']['current']['start']);

            if ($requireApproval) {
                \Craft::$app->notificationTemplates['requester'] = ['events' => [Booking::REQUESTED]];
                $service->manageCustomerBooking('test', 'reschedule', BookingManagement::snapshot($updated), '', $newStart->modify('+30 minutes'));
                self::assertCount(1, $this->queue->jobs);
                self::assertSame($booking->id, $this->queue->jobs[0]->bookingId);
                self::assertSame('requested', $this->queue->jobs[0]->activityNotification);
                self::assertStringContainsString('Status: Requested', $this->queue->jobs[0]->body);
                \Craft::$app->notificationTemplates['requester'] = ['enabled' => false];
            }
        }
    }

    public function testInactiveAndSeasonalRulesBlockNewBookingsAndMovesButAllowExistingMetadataAndCancellation(): void
    {
        foreach ([['active' => false], ['availableFrom' => '2026-10-13'], ['availableUntil' => '2026-10-11']] as $rules) {
            $settings = (new SchedulingSettings($rules))->toArray();
            $this->db->createCommand()->update('calendar_calendars', ['scheduling' => json_encode($settings)], ['id' => 1])->execute();
            $existing = $this->booking(1);
            $existing->notes = 'Updated notes';
            $this->service->assertSaveAllowed($existing);
            self::assertSame('Updated notes', $existing->notes);
            foreach (['create', 'create_cancelled', 'move', 'confirm', 'restore'] as $change) {
                $booking = $this->booking(1);
                if (str_starts_with($change, 'create')) {
                    $booking->id = 99;
                }
                if ('create_cancelled' === $change) {
                    $booking->bookingStatus = Booking::CANCELLED;
                }
                if ('move' === $change) {
                    $booking->startDate = $booking->startDate->modify('+15 minutes');
                    $booking->endDate = $booking->endDate->modify('+15 minutes');
                }
                if ('confirm' === $change) {
                    $booking->bookingStatus = Booking::CONFIRMED;
                }

                try {
                    $this->service->assertSaveAllowed($booking, 'restore' === $change);
                    self::fail('Unavailable calendar accepted '.$change);
                } catch (BookingConflictException) {
                    self::assertTrue(true);
                }
            }
            $cancelled = $this->booking(1);
            $cancelled->bookingStatus = Booking::CANCELLED;
            $this->service->assertSaveAllowed($cancelled);
            self::assertSame(Booking::CANCELLED, $cancelled->bookingStatus);
        }
    }

    public function testPastSlotsRejectNewTimesButKeepExistingHistoricalBookingsEditable(): void
    {
        $now = new \DateTimeImmutable('2026-10-13T00:00:00Z');
        $booking = $this->booking(1);
        $booking->notes = 'Updated historical notes';
        $this->service->assertSaveAllowed($booking, now: $now);

        $booking->startDate = $booking->startDate->modify('+1 hour');
        $booking->endDate = $booking->endDate->modify('+1 hour');
        $this->expectException(BookingConflictException::class);
        $this->expectExceptionMessage('Choose a time that hasn’t already started.');
        $this->service->assertSaveAllowed($booking, now: $now);
    }

    public function testRetentionStartsAfterBothTheBookingEndAndLastUpdate(): void
    {
        $now = new \DateTimeImmutable('2026-12-15T12:00:00Z');
        $old = '2026-10-01 09:00:00';
        $recent = '2026-12-14 09:00:00';
        $this->db->createCommand()->update('calendar_bookings', ['endDate' => $old], ['id' => [1, 2]])->execute();
        $this->db->createCommand()->update('elements', ['dateUpdated' => $old, 'dateDeleted' => $old], ['id' => 1])->execute();
        $this->db->createCommand()->update('elements', ['dateUpdated' => $recent], ['id' => 2])->execute();

        self::assertSame([], BookingData::expiredIds(0, $now));
        self::assertSame([1], BookingData::expiredIds(30, $now));

        $cutoff = new \DateTimeImmutable($old, new \DateTimeZone('UTC'));
        $preview = iterator_to_array(BookingData::preview($cutoff));
        self::assertSame([1], array_map('intval', array_column($preview, 'id')));
        self::assertSame('room', $preview[0]['calendarHandle']);
        self::assertSame($old, $preview[0]['endDate']);
        self::assertSame($old, $preview[0]['dateUpdated']);
        self::assertSame($old, $preview[0]['dateDeleted']);
        self::assertSame(1, BookingData::previewCount($cutoff));
        self::assertSame($preview, BookingData::previewPage($cutoff, 0, 1));
        self::assertArrayNotHasKey('customerEmail', $preview[0]);
        $detailed = BookingData::previewPage($cutoff, 0, 1, includeDetails: true);
        self::assertSame('Room', $detailed[0]['calendarName']);
        self::assertSame($this->booking(1)->customerName, $detailed[0]['customerName']);
        self::assertSame('customer@example.test', $detailed[0]['customerEmail']);
        self::assertNotEmpty($detailed[0]['startDate']);
        self::assertSame($old, $detailed[0]['endDate']);
        self::assertSame([], BookingData::previewPage($cutoff, 1, 1));
        self::assertSame([1], BookingData::expiredIds(30, $now));

        $this->db->createCommand()->update('calendar_bookings', ['endDate' => $recent], ['id' => 1])->execute();
        self::assertSame([], BookingData::expiredIds(30, $now));
        self::assertSame([], iterator_to_array(BookingData::preview($cutoff)));

        self::assertSame(0, (new SettingsModel())->getBookingRetentionDays());
        self::assertSame(30, (new SettingsModel(['bookingRetentionDays' => '0030']))->getBookingRetentionDays());
        self::assertSame(0, (new SettingsModel(['bookingRetentionDays' => '1e3']))->getBookingRetentionDays());
    }

    public function testRetentionPreviewAcceptsOnlyValidUtcCutoffDates(): void
    {
        self::assertSame('2020-02-29T00:00:00+00:00', BookingData::previewCutoff('2020-02-29')?->format(\DATE_ATOM));
        self::assertNull(BookingData::previewCutoff('2021-02-29'));
        self::assertNull(BookingData::previewCutoff('2099-01-01'));
        self::assertNull(BookingData::previewCutoff(['2020-01-01']));
    }

    public function testRetentionPreviewPaginatesOneHundredEligibleBookings(): void
    {
        $now = new \DateTimeImmutable('2026-12-15T06:34:56-06:00');
        $cutoff = BookingData::retentionCutoff(30, $now);
        self::assertSame('2026-11-15T12:34:56+00:00', $cutoff->format(\DATE_ATOM));

        $timestamp = $cutoff->format('Y-m-d H:i:s');
        $this->db->createCommand()->update('elements', ['dateUpdated' => $timestamp], ['id' => [1, 2]])->execute();
        $this->db->createCommand()->batchInsert('elements', ['id', 'dateUpdated'], array_map(static fn (int $id) => [$id, $timestamp], range(3, 100)))->execute();
        $this->db->createCommand()->batchInsert('calendar_bookings', ['id', 'calendarId', 'endDate'], array_map(static fn (int $id) => [$id, 1, $timestamp], range(3, 100)))->execute();

        self::assertSame(100, BookingData::previewCount($cutoff));
        foreach ([0, 25, 50, 75] as $offset) {
            $page = BookingData::previewPage($cutoff, $offset, 25);
            self::assertSame(range($offset + 1, $offset + 25), array_map('intval', array_column($page, 'id')));
        }
        self::assertSame([], BookingData::previewPage($cutoff, 100, 25));

        $this->db->createCommand()->insert('elements', ['id' => 101, 'dateUpdated' => $timestamp])->execute();
        $this->db->createCommand()->insert('calendar_bookings', ['id' => 101, 'calendarId' => 1, 'endDate' => $timestamp])->execute();
        self::assertSame(range(1, 100), BookingData::expiredIds(30, $now));
        self::assertSame([101], BookingData::expiredIds(30, $now, afterId: 100));
    }

    public function testDailyRetentionRecursOnceAndChecksTheSavedSettingInTheWorker(): void
    {
        array_push($this->tables, 'calendar_booking_retention', 'projectconfig');
        foreach (['calendar_booking_retention', 'projectconfig'] as $table) {
            $this->db->createCommand('DROP TABLE IF EXISTS '.$table)->execute();
        }
        $this->db->createCommand()->createTable('calendar_booking_retention', [
            'id' => 'integer PRIMARY KEY', 'runAt' => 'bigint NOT NULL',
            'afterId' => 'integer NOT NULL', 'queuedThrough' => 'bigint NOT NULL',
        ])->execute();
        $this->db->createCommand()->createTable('projectconfig', [
            'path' => 'varchar(255) PRIMARY KEY', 'value' => 'text',
        ])->execute();
        $daysPath = ['path' => 'plugins.calendar.settings.bookingRetentionDays'];
        $this->db->createCommand()->batchInsert('projectconfig', ['path', 'value'], [
            ['plugins.calendar.edition', '"pro"'],
            ['plugins.calendar.enabled', 'true'],
            [$daysPath['path'], '0'],
        ])->execute();
        Calendar::getInstance()->setSettings(['bookingRetentionDays' => 30]);
        BookingRetention::ensureScheduled();
        self::assertSame([], $this->queue->jobs);

        $this->db->createCommand()->update('projectconfig', ['value' => '"30"'], $daysPath)->execute();
        $before = time();
        BookingRetention::ensureScheduled();
        BookingRetention::ensureScheduled();
        self::assertCount(1, $this->queue->jobs);
        $first = $this->queue->jobs[0];
        self::assertInstanceOf(PurgeExpiredBookings::class, $first);
        self::assertGreaterThanOrEqual($before + 86400, $first->runAt);
        self::assertGreaterThan(86390, $this->queue->lastDelay);
        $first->execute($this->queue);
        self::assertCount(1, $this->queue->jobs);

        $first->runAt = time() - 1;
        $this->db->createCommand()->update(BookingRetention::TABLE, ['runAt' => $first->runAt])->execute();
        BookingRetention::ensureScheduled();
        self::assertCount(1, $this->queue->jobs);
        $first->execute($this->queue);
        $first->execute($this->queue);
        self::assertCount(2, $this->queue->jobs);
        $next = $this->queue->jobs[1];
        self::assertGreaterThan(86390, $this->queue->lastDelay);

        $next->runAt = time() - 1;
        $this->db->createCommand()->update(BookingRetention::TABLE, ['runAt' => $next->runAt, 'queuedThrough' => time() - 1])->execute();
        BookingRetention::ensureScheduled();
        self::assertCount(3, $this->queue->jobs);
        self::assertSame($next->runAt, $this->queue->jobs[2]->runAt);
        self::assertSame(0, $this->queue->lastDelay);

        $this->db->createCommand()->update('projectconfig', ['value' => '0'], $daysPath)->execute();
        $next->execute($this->queue);
        self::assertCount(3, $this->queue->jobs);
        self::assertSame(0, (int) $this->db->createCommand('SELECT COUNT(*) FROM calendar_booking_retention')->queryScalar());
        self::assertSame(30, Calendar::getInstance()->getSettings()->getBookingRetentionDays());
    }

    public function testPrivacyLookupGroupsBookingsAndQuarantineWithinTheRequestedCalendars(): void
    {
        $this->tables[] = 'calendar_booking_spam';
        $this->db->createCommand('DROP TABLE IF EXISTS calendar_booking_spam')->execute();
        $this->db->createCommand()->createTable('calendar_booking_spam', [
            'id' => 'integer PRIMARY KEY', 'calendarId' => 'integer', 'customerEmail' => 'string',
        ])->execute();
        $this->db->createCommand()->update('calendar_bookings', ['calendarId' => 2, 'customerEmail' => 'Customer@example.test'], ['id' => 2])->execute();
        $this->db->createCommand()->update('elements', ['dateDeleted' => '2026-10-01 09:00:00'], ['id' => 2])->execute();
        $this->db->createCommand()->batchInsert('calendar_booking_spam', ['id', 'calendarId', 'customerEmail'], [
            [1, 1, 'customer@example.test'],
            [2, 3, 'customer@example.test'],
            [3, 4, 'customer@example.test'],
            [4, 1, 'other@example.test'],
        ])->execute();

        self::assertSame([], BookingData::lookup([], 'customer@example.test'));
        self::assertSame([], BookingData::lookup([1, 2, 3], 'missing@example.test'));
        $results = BookingData::lookup([1, 2, 3], 'customer@example.test');
        ksort($results);
        self::assertSame([
            1 => ['bookingCount' => 1, 'spamCount' => 1],
            2 => ['bookingCount' => 1, 'spamCount' => 0],
            3 => ['bookingCount' => 0, 'spamCount' => 1],
        ], $results);
        self::assertSame([2 => $results[2]], BookingData::lookup([2], 'customer@example.test'));
        self::assertSame(['bookings' => [1], 'quarantine' => [1]], BookingData::selection(1, 'customer@example.test'));
    }

    public function testPublicRequestsCannotSaveOrNotifyWithoutCaptchaVerification(): void
    {
        $request = $this->createMock(Request::class);
        $body = ['calendarId' => 1, 'start' => '2026-10-12T09:00:00Z', 'customerName' => 'Visitor', 'customerEmail' => 'visitor@example.test', 'notes' => 'Untrusted staff note'];
        $request->method('getRequiredBodyParam')->willReturnCallback(static fn ($name) => $body[$name]);
        $request->method('getBodyParam')->willReturnCallback(static fn ($name, $default = null) => $body[$name] ?? $default);
        $request->method('getUserIP')->willReturn('192.0.2.99');
        \Craft::$app->request = $request;
        $settings = $this->createMock(SettingsService::class);
        $settings->method('getSettingsModel')->willReturn(new SettingsModel(['bookingCaptchaProvider' => 'turnstile', 'bookingCaptchaSiteKey' => 'public-key', 'bookingCaptchaSecretKey' => 'private-key']));
        $bookings = $this->createMock(BookingsService::class);
        $bookings->method('getPublicCalendars')->willReturn([1 => new CalendarModel(['id' => 1, 'type' => CalendarModel::TYPE_BOOKING, 'scheduling' => ['timezone' => 'UTC']])]);
        $bookings->method('getPublicFields')->willReturn([]);
        $bookings->expects(self::never())->method('availableSlots');
        $bookings->expects(self::never())->method('save');
        Calendar::getInstance()->setComponents(['bookings' => $bookings, 'settings' => $settings]);
        $controller = $this->getMockBuilder(BookingsController::class)->disableOriginalConstructor()->onlyMethods(['requireSiteRequest', 'requirePostRequest', 'asFailure'])->getMock();
        $controller->expects(self::once())->method('asFailure')->willReturnCallback(static function ($message, $data, $routeParams) {
            self::assertArrayHasKey('bookingCaptchaToken', $data['errors']);
            self::assertSame('Visitor', $routeParams['booking']->customerName);
            self::assertSame('visitor@example.test', $routeParams['booking']->customerEmail);
            self::assertSame('', $routeParams['booking']->notes);
            $response = (new \ReflectionClass(Response::class))->newInstanceWithoutConstructor();
            $response->data = $data;

            return $response;
        });
        $controller->actionRequest();
        self::assertSame('private, no-store', \Craft::$app->getResponse()->getHeaders()->get('Cache-Control'));
        self::assertSame('no-referrer', \Craft::$app->getResponse()->getHeaders()->get('Referrer-Policy'));
        self::assertSame(2, (int) $this->db->createCommand('SELECT COUNT(*) FROM calendar_bookings')->queryScalar());
        self::assertSame([], $this->queue->jobs);
    }

    public function testCompetingConfirmationInvalidatesARequestButAllowsAnAlternativeOrRelease(): void
    {
        $this->db->createCommand()->update('calendar_bookings', ['bookingStatus' => Booking::CONFIRMED], ['id' => 2])->execute();
        foreach ([Booking::REQUESTED, Booking::CONFIRMED] as $status) {
            $booking = $this->booking(1);
            $booking->bookingStatus = $status;

            try {
                $this->service->assertSaveAllowed($booking);
                self::fail('An occupied request time was accepted.');
            } catch (BookingConflictException $exception) {
                self::assertStringContainsString('unavailable', $exception->getMessage());
            }
            $booking->startDate = $booking->startDate->modify('+1 hour');
            $booking->endDate = $booking->endDate->modify('+1 hour');
            $this->service->assertSaveAllowed($booking);
            self::assertSame($status, $booking->bookingStatus);
        }
        foreach ([Booking::DECLINED, Booking::CANCELLED] as $status) {
            $booking = $this->booking(1);
            $booking->bookingStatus = $status;
            $this->service->assertSaveAllowed($booking);
            self::assertSame('2026-10-12T09:00:00+00:00', $booking->startDate->format(\DATE_ATOM));
        }
        self::assertSame(Booking::REQUESTED, $this->db->createCommand('SELECT [[bookingStatus]] FROM calendar_bookings WHERE id=1')->queryScalar());
        self::assertSame([], $this->queue->jobs);
    }

    public function testRestoreRejectsAnOccupiedSlotAndRollsBackItsElementRestoration(): void
    {
        $this->db->createCommand()->update('calendar_bookings', ['bookingStatus' => Booking::CONFIRMED], ['id' => [1, 2]])->execute();
        $this->db->createCommand()->update('elements', ['dateDeleted' => '2026-10-11 00:00:00'], ['id' => 1])->execute();
        $booking = $this->booking(1);
        $booking->bookingStatus = Booking::CONFIRMED;
        $transaction = $this->db->beginTransaction();

        try {
            $this->db->createCommand()->update('elements', ['dateDeleted' => null], ['id' => 1])->execute();
            $booking->afterRestore();
            self::fail('A conflicting confirmed booking was restored.');
        } catch (BookingConflictException $exception) {
            $transaction->rollBack();
        }
        self::assertNotNull($this->db->createCommand('SELECT [[dateDeleted]] FROM elements WHERE id=1')->queryScalar());
        self::assertSame([], $this->queue->jobs);
        $this->db->createCommand()->update('calendar_bookings', ['bookingStatus' => Booking::CANCELLED], ['id' => 2])->execute();
        $transaction = $this->db->beginTransaction();
        $this->db->createCommand()->update('elements', ['dateDeleted' => null], ['id' => 1])->execute();
        $booking->afterRestore();
        self::assertSame([], $this->queue->jobs);
        $transaction->commit();
        self::assertCount(1, $this->queue->jobs);
    }

    public function testNativeElementSavesNotifyAfterOuterCommitAndOnlyForTheFinalChange(): void
    {
        $booking = $this->booking(1);
        $transaction = $this->db->beginTransaction();
        $booking->bookingStatus = Booking::CONFIRMED;
        $booking->afterSave(false);
        $inner = $this->db->beginTransaction();
        $booking->startDate = $booking->startDate->modify('+1 hour');
        $booking->endDate = $booking->endDate->modify('+1 hour');
        $booking->afterSave(false);
        $inner->commit();
        self::assertSame([], $this->queue->jobs);
        $transaction->commit();
        self::assertCount(1, $this->queue->jobs);
        self::assertStringContainsString('10:00', $this->queue->jobs[0]->body);
        $booking->notes = 'Unrelated edit';
        $transaction = $this->db->beginTransaction();
        $booking->afterSave(false);
        $transaction->commit();
        self::assertCount(1, $this->queue->jobs);
    }

    public function testCancellationReasonIsPersistedAndUsedForTheCommittedEmail(): void
    {
        $booking = $this->booking(1);
        $booking->bookingStatus = Booking::CANCELLED;
        $booking->cancellationReasonLabel = 'Maintenance';
        $booking->cancellationReasonMessage = 'Room needs maintenance.';
        $booking->cancellationReasonIcon = 'wrench';
        $transaction = $this->db->beginTransaction();
        $booking->afterSave(false);
        self::assertSame([], $this->queue->jobs);
        $transaction->commit();

        self::assertCount(1, $this->queue->jobs);
        self::assertStringContainsString('Room needs maintenance.', $this->queue->jobs[0]->body);
        $booking->cancellationReasonLabel = $booking->cancellationReasonMessage = $booking->cancellationReasonIcon = null;
        $transaction = $this->db->beginTransaction();
        $booking->afterSave(false);
        $transaction->commit();

        self::assertSame('Maintenance', $booking->cancellationReasonLabel);
        self::assertSame('Room needs maintenance.', $booking->cancellationReasonMessage);
        self::assertSame('wrench', $booking->cancellationReasonIcon);
        self::assertCount(1, $this->queue->jobs);
    }

    public function testOuterRollbackAndRolledBackSavepointsNeverNotify(): void
    {
        $booking = $this->booking(1);
        $transaction = $this->db->beginTransaction();
        $booking->bookingStatus = Booking::CONFIRMED;
        $booking->afterSave(false);
        $transaction->rollBack();
        self::assertSame([], $this->queue->jobs);
        self::assertSame([], BookingActivity::forBooking(1));
        $transaction = $this->db->beginTransaction();
        $inner = $this->db->beginTransaction();
        $booking->afterSave(false);
        $inner->rollBack();
        $transaction->commit();
        self::assertSame([], $this->queue->jobs);

        $transaction = $this->db->beginTransaction();
        $booking->afterSave(false);
        $inner = $this->db->beginTransaction();
        $booking->bookingStatus = Booking::CANCELLED;
        $booking->afterSave(false);
        $inner->rollBack();
        $transaction->commit();
        self::assertCount(1, $this->queue->jobs);
        self::assertStringContainsString('Status: Confirmed', $this->queue->jobs[0]->body);
        self::assertSame(['confirmed'], array_column(BookingActivity::forBooking(1), 'type'));
        self::assertSame([], BookingActivity::forBooking(2));
    }

    public function testSeparateAudienceTemplatesAreRenderedAndQueuedOnlyAfterCommit(): void
    {
        $calendar = Calendar::getInstance()->calendars->getCalendarById(1);
        $calendar->scheduling['notificationEmail'] = 'customer@example.test';
        \Craft::$app->notificationTemplates = [
            'requester' => ['fromName' => 'Customer care', 'cc' => 'customer-copy@example.test', 'subject' => 'Requester: {{ status }}', 'body' => '<p>{{ booking.customerName }}</p>'],
            'admin' => ['fromEmail' => 'staff@example.test', 'replyTo' => 'help@example.test', 'bcc' => 'archive@example.test', 'subject' => 'Admin: {{ status }}', 'body' => '<p>{{ booking.customerEmail }}</p>{{ booking.notes ?? "" }}'],
        ];
        $booking = $this->booking(1);
        $booking->customerName = '<b>{{ 7 * 7 }}</b>';
        $booking->notes = 'Staff-only appointment note';
        $booking->bookingStatus = Booking::CONFIRMED;
        $transaction = $this->db->beginTransaction();
        $booking->afterSave(false);
        self::assertSame([], $this->queue->jobs);
        $transaction->commit();
        self::assertCount(2, $this->queue->jobs);
        self::assertSame('Requester: Confirmed', $this->queue->jobs[0]->subject);
        self::assertSame('<p>&lt;b&gt;{{ 7 * 7 }}&lt;/b&gt;</p>', $this->queue->jobs[0]->htmlBody);
        self::assertSame('Customer care', $this->queue->jobs[0]->fromName);
        self::assertSame(['customer-copy@example.test'], $this->queue->jobs[0]->cc);
        self::assertSame([], $this->queue->jobs[0]->bcc);
        self::assertSame('staff@example.test', $this->queue->jobs[1]->fromEmail);
        self::assertSame('help@example.test', $this->queue->jobs[1]->replyTo);
        self::assertSame(['archive@example.test'], $this->queue->jobs[1]->bcc);
        self::assertSame([], $this->queue->jobs[1]->cc);
        self::assertSame('Admin: Confirmed', $this->queue->jobs[1]->subject);
        self::assertSame('customer@example.test', $this->queue->jobs[1]->recipient);
        self::assertSame('<p>customer@example.test</p>', $this->queue->jobs[1]->htmlBody);
        self::assertTrue($this->queue->jobs[0]->staffNotesExcluded);
        self::assertTrue($this->queue->jobs[1]->staffNotesExcluded);
    }

    /** @dataProvider trashEmailChoices */
    public function testTrashPersistsTheDecisionAndQueuesOnlyAnOptedInRequesterEmail(bool $emailConfirmed, ?string $status): void
    {
        $calendar = Calendar::getInstance()->calendars->getCalendarById(1);
        $calendar->scheduling['notificationEmail'] = 'staff@example.test';
        \Craft::$app->notificationTemplates = [
            'requester' => ['events' => null === $status ? ['declined'] : ['cancelled', 'declined'], 'subject' => '{{ status }}'],
            'admin' => ['events' => ['cancelled', 'declined'], 'subject' => 'Staff: {{ status }}'],
        ];
        $elements = $this->createMock(Elements::class);
        \Craft::$app->elements = $elements;
        $elements->expects(self::exactly(2))->method('deleteElement')->willReturnCallback(function (Booking $booking, bool $hardDelete): bool {
            self::assertFalse($hardDelete);
            $this->db->createCommand()->update('elements', ['dateDeleted' => '2026-10-12 12:00:00'], ['id' => $booking->id])->execute();

            return true;
        });
        $confirmed = $this->booking(1);
        $confirmed->bookingStatus = Booking::CONFIRMED;
        $this->db->createCommand()->update('calendar_bookings', ['bookingStatus' => Booking::CONFIRMED], ['id' => 1])->execute();
        $requested = $this->booking(2);
        $reason = ['label' => '{resource} is closed', 'message' => '{resource} is closed for maintenance.', 'icon' => 'lock'];
        $transaction = $this->db->beginTransaction();
        self::assertTrue($this->service->moveToTrash($confirmed, $reason, $emailConfirmed));
        self::assertTrue($this->service->moveToTrash($requested, $reason, !$emailConfirmed));
        self::assertSame([], $this->queue->jobs);
        $transaction->commit();

        $cancelled = $this->db->createCommand('SELECT * FROM calendar_bookings WHERE id = 1')->queryOne();
        $declined = $this->db->createCommand('SELECT * FROM calendar_bookings WHERE id = 2')->queryOne();
        self::assertSame(Booking::CANCELLED, $cancelled['bookingStatus']);
        self::assertSame('Room is closed', $cancelled['cancellationReasonLabel']);
        self::assertSame('lock', $cancelled['cancellationReasonIcon']);
        self::assertSame(Booking::DECLINED, $declined['bookingStatus']);
        self::assertSame('Room is closed', $declined['declineReasonLabel']);
        if (null === $status) {
            self::assertSame([], $this->queue->jobs);

            return;
        }
        self::assertCount(1, $this->queue->jobs);
        self::assertSame($status, $this->queue->jobs[0]->subject);
        self::assertSame('customer@example.test', $this->queue->jobs[0]->recipient);
        self::assertStringContainsString('Room is closed for maintenance.', $this->queue->jobs[0]->body);
    }

    public static function trashEmailChoices(): array
    {
        return [
            'confirmed only' => [true, 'Cancelled'],
            'requested only' => [false, 'Declined'],
            'cancellation notifications disabled' => [true, null],
        ];
    }

    public function testRollingBackTrashKeepsTheRequestAndSuppressesTheOptedInEmail(): void
    {
        $elements = $this->createMock(Elements::class);
        \Craft::$app->elements = $elements;
        $elements->expects(self::once())->method('deleteElement')->willReturnCallback(function (): bool {
            $this->db->createCommand()->update('elements', ['dateDeleted' => '2026-10-12 12:00:00'], ['id' => 1])->execute();

            return true;
        });

        $transaction = $this->db->beginTransaction();
        self::assertTrue($this->service->moveToTrash($this->booking(1), null, true));
        $transaction->rollBack();

        self::assertNull($this->db->createCommand('SELECT [[dateDeleted]] FROM elements WHERE id = 1')->queryScalar());
        self::assertSame(Booking::REQUESTED, $this->db->createCommand('SELECT [[bookingStatus]] FROM calendar_bookings WHERE id = 1')->queryScalar());
        self::assertSame([], $this->queue->jobs);
    }

    public function testAudienceTriggersSelectOneEmailPerCommittedChangeAndSupportDisablingCopies(): void
    {
        Calendar::getInstance()->calendars->getCalendarById(1)->scheduling['notificationEmail'] = ['staff@example.test', 'desk@example.test', 'STAFF@example.test'];
        \Craft::$app->notificationTemplates = [
            'admin' => ['enabled' => true, 'events' => ['created']],
            'requester' => ['enabled' => true, 'events' => ['confirmed', 'changed', 'cancelled']],
        ];
        $booking = $this->booking(1);
        $booking->id = 3;
        $this->db->createCommand()->insert('elements', ['id' => 3])->execute();
        $transaction = $this->db->beginTransaction();
        $booking->afterSave(true);
        self::assertSame([], $this->queue->jobs);
        $transaction->commit();
        self::assertCount(1, $this->queue->jobs);
        self::assertSame(['staff@example.test', 'desk@example.test'], $this->queue->jobs[0]->recipient);

        // Confirmation followed by another save retains the original status transition.
        $transaction = $this->db->beginTransaction();
        $booking->bookingStatus = Booking::CONFIRMED;
        $booking->afterSave(false);
        $booking->startDate = $booking->startDate->modify('+1 hour');
        $booking->endDate = $booking->endDate->modify('+1 hour');
        $booking->afterSave(false);
        $transaction->commit();
        self::assertCount(2, $this->queue->jobs);
        self::assertSame('customer@example.test', $this->queue->jobs[1]->recipient);
        self::assertSame('Room — Confirmed', $this->queue->jobs[1]->subject);
        self::assertStringContainsString('10:00', $this->queue->jobs[1]->body);

        // A subsequent time change has its own email and compares the committed times.
        $transaction = $this->db->beginTransaction();
        $booking->startDate = $booking->startDate->modify('+2 hours');
        $booking->endDate = $booking->endDate->modify('+2 hours');
        $booking->afterSave(false);
        self::assertCount(2, $this->queue->jobs);
        $transaction->commit();
        self::assertCount(3, $this->queue->jobs);
        self::assertSame('Booking rescheduled — Room', $this->queue->jobs[2]->subject);
        self::assertMatchesRegularExpression('/New date and time.*12:00–12:30pm.*Previous date and time.*10:00–10:30am/s', $this->queue->jobs[2]->body);

        \Craft::$app->notificationTemplates['requester'] = ['enabled' => false, 'events' => ['cancelled'], 'cc' => 'copy@example.test', 'bcc' => 'hidden@example.test'];
        $transaction = $this->db->beginTransaction();
        $booking->bookingStatus = Booking::CANCELLED;
        $booking->afterSave(false);
        $transaction->commit();
        self::assertCount(3, $this->queue->jobs);
    }

    public function testNewBookingTriggerSurvivesAnotherSaveInTheCreationTransaction(): void
    {
        \Craft::$app->notificationTemplates = ['requester' => ['events' => ['created']]];
        $booking = $this->booking(1);
        $booking->id = 3;
        $this->db->createCommand()->insert('elements', ['id' => 3])->execute();
        $transaction = $this->db->beginTransaction();
        $booking->afterSave(true);
        $booking->bookingStatus = Booking::CONFIRMED;
        $booking->afterSave(false);
        self::assertSame([], $this->queue->jobs);
        $transaction->commit();
        self::assertCount(1, $this->queue->jobs);
        self::assertStringContainsString('Status: Confirmed', $this->queue->jobs[0]->body);
        self::assertSame(['confirmed', 'createdRequest'], array_column(BookingActivity::forBooking(3), 'type'));
    }

    public function testAutoConfirmationAndRestoreUseTheirOwnTriggersWithoutDuplicateMail(): void
    {
        \Craft::$app->notificationTemplates = ['requester' => ['events' => ['confirmed']]];
        $booking = $this->booking(1);
        $booking->id = 3;
        $booking->bookingStatus = Booking::CONFIRMED;
        $this->db->createCommand()->insert('elements', ['id' => 3])->execute();
        $transaction = $this->db->beginTransaction();
        $booking->afterSave(true);
        $transaction->commit();
        self::assertCount(1, $this->queue->jobs);
        $transaction = $this->db->beginTransaction();
        $booking->afterRestore();
        $transaction->commit();
        self::assertCount(1, $this->queue->jobs);
        \Craft::$app->notificationTemplates['requester']['events'] = ['restored'];
        $transaction = $this->db->beginTransaction();
        $booking->afterRestore();
        $transaction->commit();
        self::assertCount(2, $this->queue->jobs);
    }

    public function testSelectedStatusTriggerSurvivesLaterTimeEditsButNotRolledBackTransitions(): void
    {
        \Craft::$app->notificationTemplates = ['requester' => ['events' => ['confirmed']]];
        $booking = $this->booking(1);
        $transaction = $this->db->beginTransaction();
        $booking->bookingStatus = Booking::CONFIRMED;
        $booking->afterSave(false);
        $booking->startDate = $booking->startDate->modify('+1 hour');
        $booking->endDate = $booking->endDate->modify('+1 hour');
        $booking->afterSave(false);
        $transaction->commit();
        self::assertCount(1, $this->queue->jobs);

        $transaction = $this->db->beginTransaction();
        $booking->startDate = $booking->startDate->modify('+1 hour');
        $booking->endDate = $booking->endDate->modify('+1 hour');
        $booking->afterSave(false);
        $inner = $this->db->beginTransaction();
        $booking->bookingStatus = Booking::CANCELLED;
        $booking->afterSave(false);
        $inner->rollBack();
        $transaction->commit();
        self::assertCount(1, $this->queue->jobs);
        self::assertSame([], (new \ReflectionProperty(BookingsService::class, 'notificationChanges'))->getValue($this->service));
    }

    public function testAtomicRateCounterHasIndependentIpsHourlyResetAndExpiryCleanup(): void
    {
        $limit = new BookingRateLimit();
        $now = 1791792000;
        for ($i = 0; $i < 20; ++$i) {
            self::assertTrue($limit->consume('192.0.2.1', $now));
        }
        self::assertFalse($limit->consume('192.0.2.1', $now));
        self::assertTrue($limit->consume('192.0.2.2', $now));
        self::assertTrue($limit->consume('192.0.2.1', $now + 3600));
        $limit->prune($now + 3600);
        self::assertSame(1, (int) $this->db->createCommand('SELECT COUNT(*) FROM calendar_booking_rate_limits')->queryScalar());
    }

    public function testGuestEventQuotasAreIndependentOfBookingRequests(): void
    {
        $limit = new BookingRateLimit();
        $now = 1791792000;
        for ($origin = 1; $origin <= 10; ++$origin) {
            for ($i = 0; $i < 10; ++$i) {
                self::assertTrue($limit->consumeEventSubmission('192.0.2.'.$origin, $now));
            }
            self::assertFalse($limit->consumeEventSubmission('192.0.2.'.$origin, $now));
        }
        self::assertFalse($limit->consumeEventSubmission('192.0.2.11', $now));
        self::assertTrue($limit->consume('192.0.2.1', $now));
        self::assertTrue($limit->consumeEventSubmission('192.0.2.11', $now + 3600));
    }

    public function testAvailabilityFilteringBoundsTheQueueItEvaluates(): void
    {
        $timestamp = '2027-01-01 12:00:00';
        $ids = range(3, 1007);
        $this->db->createCommand()->batchInsert('elements', ['id'], array_map(static fn (int $id) => [$id], $ids))->execute();
        $this->db->createCommand()->batchInsert(
            'calendar_bookings',
            ['id', 'calendarId', 'bookingStatus', 'startDate', 'endDate'],
            array_map(static fn (int $id) => [$id, 1, Booking::REQUESTED, $timestamp, $timestamp], $ids)
        )->execute();
        $bookings = $this->createMock(BookingsService::class);
        $bookings->expects(self::once())->method('unavailableRequestIds')->with(self::countOf(1000))->willReturn([]);
        $calendar = Calendar::getInstance()->calendars->getCalendarById(1);
        $page = (new RequestQueue($bookings))->page([1 => $calendar], [1], '', 'date-asc', 'available', 1);

        self::assertTrue($page['availabilityScanLimited']);
        self::assertSame(1000, $page['total']);
        self::assertCount(50, $page['ids']);
    }

    public function testConcurrentConfirmationsOnlyReserveTheSlotOnce(): void
    {
        $results = $this->parallel(2, function (int $worker): string {
            $booking = $this->booking($worker + 1);
            $booking->bookingStatus = Booking::CONFIRMED;
            $transaction = $this->db->beginTransaction();
            // Establish a consistent-read snapshot before either worker obtains the resource lock.
            $this->db->createCommand('SELECT COUNT(*) FROM calendar_bookings')->queryScalar();
            $command = $this->db->createCommand('SELECT id FROM elements WHERE id=:id FOR UPDATE', [':id' => $booking->id]);
            $command->queryOne();

            try {
                $booking->afterSave(false);
                usleep(100000);
                $transaction->commit();

                return 'saved';
            } catch (BookingConflictException $exception) {
                $transaction->rollBack();

                return 'conflict';
            }
        });
        sort($results);
        self::assertSame(['conflict', 'saved'], $results);
        self::assertSame(1, (int) $this->db->createCommand("SELECT COUNT(*) FROM calendar_bookings WHERE [[bookingStatus]]='confirmed'")->queryScalar());
    }

    public function testConcurrentRequestsCannotExceedTheRateLimit(): void
    {
        $results = $this->parallel(30, static function (int $worker): string {
            return (new BookingRateLimit())->consume('192.0.2.99', 1791792000) ? 'accepted' : 'limited';
        });
        self::assertCount(20, array_filter($results, static fn ($result) => 'accepted' === $result));
        self::assertCount(10, array_filter($results, static fn ($result) => 'limited' === $result));
        self::assertSame(20, (int) $this->db->createCommand('SELECT attempts FROM calendar_booking_rate_limits')->queryScalar());
    }

    public function testRequestWarningsFollowCommittedReservationsAndIgnoreTrashAndOtherCalendars(): void
    {
        $now = new \DateTimeImmutable('2026-10-01T00:00:00Z');
        $calendar = new CalendarModel(['id' => 1, 'type' => CalendarModel::TYPE_BOOKING, 'scheduling' => ['timezone' => 'UTC']]);
        $request = $this->booking(1);
        self::assertSame([], $this->service->unavailableRequestIds([$request], [1 => $calendar], now: $now));
        $this->db->createCommand()->update('calendar_bookings', ['bookingStatus' => Booking::CONFIRMED, 'buffer' => 15], ['id' => 2])->execute();
        self::assertSame([1 => true], $this->service->unavailableRequestIds([$request], [1 => $calendar], now: $now));
        $request->startDate = new \DateTimeImmutable('2026-10-12T09:30:00Z');
        $request->endDate = new \DateTimeImmutable('2026-10-12T10:00:00Z');
        self::assertSame([1 => true], $this->service->unavailableRequestIds([$request], [1 => $calendar], now: $now));
        $request->startDate = new \DateTimeImmutable('2026-10-12T09:45:00Z');
        $request->endDate = new \DateTimeImmutable('2026-10-12T10:15:00Z');
        self::assertSame([], $this->service->unavailableRequestIds([$request], [1 => $calendar], now: $now));
        $request = $this->booking(1);
        $this->db->createCommand()->update('elements', ['dateDeleted' => '2026-10-11 00:00:00'], ['id' => 2])->execute();
        self::assertSame([], $this->service->unavailableRequestIds([$request], [1 => $calendar], now: $now));
        $this->db->createCommand()->update('elements', ['dateDeleted' => null], ['id' => 2])->execute();
        $this->db->createCommand()->insert('calendar_calendars', ['id' => 2, 'type' => 'booking', 'scheduling' => json_encode($calendar->getSchedulingSettings()->toArray())])->execute();
        $this->db->createCommand()->update('calendar_bookings', ['calendarId' => 2], ['id' => 2])->execute();
        self::assertSame([], $this->service->unavailableRequestIds([$request], [1 => $calendar], now: $now));
    }

    private function connect(): void
    {
        $plugin = Calendar::getInstance();
        $this->db = new Connection(['dsn' => getenv('CALENDAR_TEST_DSN') ?: 'sqlite::memory:', 'username' => getenv('CALENDAR_TEST_USER') ?: null, 'password' => getenv('CALENDAR_TEST_PASSWORD') ?: null, 'enableSchemaCache' => false, 'enableLogging' => false, 'enableProfiling' => false]);
        \Craft::$app = new class($this->db, $this->queue) {
            public string $language = 'en-US';
            public string $timeZone = 'UTC';
            public array $loadedModules = [];
            public ?Request $request = null;
            private ?Response $response = null;
            public ?Elements $elements = null;
            public array $notificationTemplates = [];

            public function __construct(public $db, private $queue) {}

            public function getDb()
            {
                return $this->db;
            }

            public function getResponse(): Response
            {
                return $this->response ??= (new \ReflectionClass(Response::class))->newInstanceWithoutConstructor();
            }

            public function getQueue()
            {
                return $this->queue;
            }

            public function getConfig(): object
            {
                return new class {
                    public function getConfigFromFile(string $file): array
                    {
                        return [];
                    }
                };
            }

            public function getPlugins(): object
            {
                return (object) ['pluginConfigs' => []];
            }

            public function getMutex(): Mutex
            {
                return new FileMutex(['mutexPath' => sys_get_temp_dir().'/calendar-booking-test-locks']);
            }

            public function getElements(): Elements
            {
                return $this->elements;
            }

            public function getUser(): object
            {
                return new class {
                    public function getIdentity(): null
                    {
                        return null;
                    }
                };
            }

            public function getProjectConfig()
            {
                return new class($this) {
                    public function __construct(private object $app) {}

                    public function get($path)
                    {
                        return $this->app->notificationTemplates;
                    }
                };
            }

            public function getView()
            {
                return new BookingNotificationView();
            }

            public function getFormattingLocale(): Locale
            {
                return new Locale('en-US');
            }

            public function getIsInstalled()
            {
                return false;
            }

            public function getBasePath()
            {
                return \dirname((new \ReflectionClass(\Craft::class))->getFileName());
            }

            public function get($id, $throw = true)
            {
                return null;
            }

            public function getRequest()
            {
                return new class {
                    public function getIsConsoleRequest()
                    {
                        return true;
                    }

                    public function getParams(): array
                    {
                        return [];
                    }
                };
            }

            public function getSites()
            {
                return new class {
                    public function getPrimarySite()
                    {
                        return (object) ['id' => 1, 'language' => 'en-US'];
                    }

                    public function getCurrentSite()
                    {
                        return $this->getPrimarySite();
                    }
                };
            }

            public function getI18n()
            {
                return new class {
                    public function translate($category, $message, $params, $language)
                    {
                        foreach ($params as $key => $value) {
                            $message = str_replace('{'.$key.'}', $value, $message);
                        }

                        return $message;
                    }
                };
            }
        };
        (new \ReflectionProperty(Db::class, '_db'))->setValue(null, null);
        if ($plugin) {
            Calendar::setInstance($plugin);
        }
    }

    private function booking(int $id): Booking
    {
        $class = new class extends Booking {
            public function init(): void {}

            public function getFieldLayout(): ?FieldLayout
            {
                return null;
            }

            public function getCpEditUrl(): ?string
            {
                return 'https://example.test/admin/calendar/bookings/'.$this->id;
            }
        };
        $booking = (new \ReflectionClass($class))->newInstanceWithoutConstructor();
        $booking->id = $id;
        $booking->calendarId = 1;
        $booking->startDate = new \DateTimeImmutable('2026-10-12T09:00:00Z');
        $booking->endDate = new \DateTimeImmutable('2026-10-12T09:30:00Z');
        $booking->customerName = 'Customer';
        $booking->customerEmail = 'customer@example.test';
        $booking->bookingStatus = Booking::REQUESTED;

        return $booking;
    }

    private function parallel(int $workers, callable $action): array
    {
        if (!getenv('CALENDAR_TEST_DSN') || !\function_exists('pcntl_fork')) {
            self::markTestSkipped('Concurrent integration checks require pcntl and a disposable MySQL/PostgreSQL database.');
        }
        $directory = sys_get_temp_dir().'/calendar-booking-test-'.bin2hex(random_bytes(8));
        mkdir($directory);
        $this->db->close();
        $children = [];

        try {
            for ($worker = 0; $worker < $workers; ++$worker) {
                $pid = pcntl_fork();
                if (-1 === $pid) {
                    throw new \RuntimeException('Could not start database test worker.');
                }
                if (0 === $pid) {
                    try {
                        $this->connect();
                        touch($directory.'/ready-'.$worker);
                        $deadline = microtime(true) + 15;
                        while (!is_file($directory.'/start')) {
                            if (microtime(true) > $deadline) {
                                throw new \RuntimeException('Worker start timed out.');
                            }
                            usleep(1000);
                        }
                        file_put_contents($directory.'/result-'.$worker, $action($worker));

                        exit(0);
                    } catch (\Throwable $exception) {
                        file_put_contents($directory.'/result-'.$worker, 'error: '.$exception->getMessage());

                        exit(1);
                    }
                }
                $children[] = $pid;
            }
            $deadline = microtime(true) + 15;
            while (\count(glob($directory.'/ready-*')) < $workers) {
                if (microtime(true) > $deadline) {
                    throw new \RuntimeException('Workers did not become ready.');
                }
                usleep(1000);
            }
            touch($directory.'/start');
            foreach ($children as $pid) {
                pcntl_waitpid($pid, $status);
            }
            $results = [];
            for ($worker = 0; $worker < $workers; ++$worker) {
                $result = file_get_contents($directory.'/result-'.$worker);
                self::assertStringNotContainsString('error:', $result);
                $results[] = $result;
            }

            return $results;
        } finally {
            foreach (glob($directory.'/*') as $file) {
                unlink($file);
            }
            rmdir($directory);
            $this->connect();
        }
    }
}
