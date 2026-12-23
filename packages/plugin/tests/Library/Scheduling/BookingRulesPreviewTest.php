<?php

namespace Solspace\Tests\Unit\Calendar\Library\Scheduling;

use craft\web\Request;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Controllers\BookingRulesPreviewController;
use Solspace\Calendar\Library\Scheduling\BookingRulesPreview;
use Solspace\Calendar\Models\SchedulingSettings;
use yii\web\Response;

/** @coversNothing */
class BookingRulesPreviewTest extends TestCase
{
    public function testPreviewRendersWithoutCustomerChangeNotices(): void
    {
        $previousApp = \Craft::$app;
        $previousPlugin = Calendar::getInstance();
        $payload = ['duration' => 60, 'increment' => 3, 'allowOverlap' => 1, 'minimumNotice' => 24, 'maximumAdvance' => 60];
        $request = $this->createMock(Request::class);
        $request->method('getBodyParam')->willReturnCallback(static fn ($key, $default = null) => $payload[$key] ?? $default);
        \Craft::$app = new class($request) {
            public array $loadedModules = [];
            public string $language = 'en';

            public function __construct(private Request $request) {}

            public function getRequest(): Request
            {
                return $this->request;
            }

            public function getTimeZone(): string
            {
                return 'UTC';
            }

            public function getI18n(): object
            {
                return new class {
                    public function translate($category, $message, $params, $language): string
                    {
                        return $message;
                    }
                };
            }
        };
        $plugin = (new \ReflectionClass(Calendar::class))->newInstanceWithoutConstructor();
        $plugin->edition = Calendar::EDITION_PRO;
        Calendar::setInstance($plugin);

        try {
            $controller = $this->getMockBuilder(BookingRulesPreviewController::class)
                ->disableOriginalConstructor()
                ->onlyMethods(['requireCpRequest', 'requireLogin', 'requirePostRequest', 'asJson'])
                ->getMock()
            ;
            $response = $this->createMock(Response::class);
            $controller->expects(self::once())->method('asJson')
                ->with(self::callback(static fn (array $data) => ($data['overlaps'] ?? false) && !empty($data['example']['bookings'])))
                ->willReturn($response)
            ;

            self::assertSame($response, $controller->actionIndex());
        } finally {
            Calendar::setInstance($previousPlugin);
            \Craft::$app = $previousApp;
        }
    }

    public function testPreviewUsesDurationSpacingGapAndOverlapTogether(): void
    {
        $now = new \DateTimeImmutable('2025-11-30T08:00:00-06:00');
        $rules = new SchedulingSettings([
            'timezone' => 'America/Winnipeg',
            'duration' => 60,
            'increment' => 30,
            'buffer' => 15,
        ]);

        $example = BookingRulesPreview::build($rules, $now)['example'];
        self::assertSame([
            '2025-11-30T09:00:00-06:00', '2025-11-30T12:00:00-06:00',
            '2025-11-30T13:30:00-06:00', '2025-11-30T15:00:00-06:00',
        ], array_column($example['bookings'], 'start'));
        self::assertSame('2025-11-30T10:00:00-06:00', $example['bookings'][0]['end']);
        self::assertSame('2025-11-30T10:15:00-06:00', $example['bookings'][0]['gapEnd']);
        self::assertSame(15, $example['suggestedSpacing']);
        self::assertSame('2025-11-30T10:30:00-06:00', $example['bookings'][1]['firstOfferedStart']);

        $rules->increment = 15;
        $example = BookingRulesPreview::build($rules, $now)['example'];
        self::assertNull($example['suggestedSpacing']);
        self::assertSame($example['bookings'][1]['gapEnd'], $example['bookings'][2]['start']);
        $rules->increment = 30;

        $rules->allowOverlap = true;
        $example = BookingRulesPreview::build($rules, $now)['example'];
        self::assertSame([
            '2025-11-30T09:00:00-06:00', '2025-11-30T09:30:00-06:00',
            '2025-11-30T10:30:00-06:00', '2025-11-30T11:00:00-06:00',
            '2025-11-30T12:30:00-06:00', '2025-11-30T13:00:00-06:00',
            '2025-11-30T14:00:00-06:00', '2025-11-30T15:30:00-06:00',
        ], array_column($example['bookings'], 'start'));

        $rules->increment = 120;
        $example = BookingRulesPreview::build($rules, $now)['example'];
        self::assertSame([
            '2025-11-30T09:00:00-06:00', '2025-11-30T09:00:00-06:00', '2025-11-30T11:00:00-06:00',
            '2025-11-30T13:00:00-06:00', '2025-11-30T15:00:00-06:00',
        ], array_column($example['bookings'], 'start'));
        self::assertSame([null, null, null, null, null], array_column($example['bookings'], 'firstOfferedStart'));

        $rules->increment = 30;
        $rules->allowOverlap = false;
        $rules->buffer = 0;
        $example = BookingRulesPreview::build($rules, $now)['example'];
        self::assertSame('2025-11-30T12:00:00-06:00', $example['bookings'][2]['start']);
        self::assertNull($example['bookings'][0]['gapEnd']);
    }

    public function testOverlapIsVisibleWhenDurationAndSpacingMatch(): void
    {
        $now = new \DateTimeImmutable('2025-11-30T08:00:00-06:00');
        $rules = new SchedulingSettings([
            'timezone' => 'America/Winnipeg',
            'duration' => 60,
            'increment' => 60,
            'allowOverlap' => true,
        ]);

        $bookings = BookingRulesPreview::build($rules, $now)['example']['bookings'];
        self::assertCount(8, $bookings);
        self::assertSame('2025-11-30T09:00:00-06:00', $bookings[0]['start']);
        self::assertSame('2025-11-30T10:00:00-06:00', $bookings[0]['end']);
        self::assertSame($bookings[0], $bookings[1]);

        $rules->allowOverlap = false;
        $bookings = BookingRulesPreview::build($rules, $now)['example']['bookings'];
        self::assertGreaterThanOrEqual($bookings[0]['end'], $bookings[1]['start']);
    }

    public function testOverlappingExamplesUseAtMostThreeLanesAndIgnoreTheSavedGap(): void
    {
        $now = new \DateTimeImmutable('2025-11-30T08:00:00-06:00');
        $rules = new SchedulingSettings([
            'timezone' => 'America/Winnipeg',
            'duration' => 45,
            'increment' => 5,
            'buffer' => 5,
            'allowOverlap' => true,
        ]);

        $bookings = BookingRulesPreview::build($rules, $now)['example']['bookings'];

        self::assertCount(8, $bookings);
        self::assertSame(array_fill(0, 8, null), array_column($bookings, 'gapEnd'));
        self::assertSame(5, $rules->buffer);
        self::assertSame($bookings, BookingRulesPreview::build($rules, $now->modify('+1 minute'))['example']['bookings']);
        self::assertSame('2025-11-30T09:25:00-06:00', $bookings[2]['start']);
        self::assertLessThan($bookings[0]['end'], $bookings[2]['start']);
        foreach (\array_slice($bookings, 3) as $index => $booking) {
            self::assertGreaterThanOrEqual($bookings[$index]['end'], $booking['start']);
        }
    }

    public function testNoticeAndAdvanceWindowCanMoveOrRemoveTheSampleDay(): void
    {
        $now = new \DateTimeImmutable('2025-11-30T16:30:00-06:00');
        $rules = new SchedulingSettings([
            'timezone' => 'America/Winnipeg',
            'duration' => 60,
            'minimumNotice' => 24,
            'maximumAdvance' => 1,
        ]);

        $preview = BookingRulesPreview::build($rules, $now);
        self::assertSame('2025-12-01T16:30:00-06:00', $preview['earliest']);
        self::assertSame('tomorrow', $preview['earliestDay']);
        self::assertSame('2025-12-01T00:00:00-06:00', $preview['lastDay']);
        self::assertNull($preview['example']);

        $rules->maximumAdvance = 2;
        $example = BookingRulesPreview::build($rules, $now)['example'];
        self::assertSame('2025-12-02T09:00:00-06:00', $example['bookings'][0]['start']);

        $rules->minimumNotice = 16;
        $example = BookingRulesPreview::build($rules, $now)['example'];
        self::assertSame('2025-12-01T09:00:00-06:00', $example['bookings'][0]['start']);

        $rules->minimumNotice = 23;
        $rules->maximumAdvance = 1;
        $example = BookingRulesPreview::build($rules, $now)['example'];
        self::assertSame(['2025-12-01T15:30:00-06:00'], array_column($example['bookings'], 'start'));

        $rules->minimumNotice = 48;
        $preview = BookingRulesPreview::build($rules, $now);
        self::assertSame('2025-12-02T16:30:00-06:00', $preview['earliest']);
        self::assertNull($preview['earliestDay']);

        $rules->minimumNotice = 2;
        $preview = BookingRulesPreview::build($rules, $now);
        self::assertSame('2025-11-30T18:30:00-06:00', $preview['earliest']);
        self::assertSame('today', $preview['earliestDay']);
    }
}
