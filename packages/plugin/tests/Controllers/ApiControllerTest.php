<?php

namespace Solspace\Tests\Unit\Calendar\Controllers;

use craft\models\Site;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Bundles\Occurrences\OccurrenceList;
use Solspace\Calendar\Bundles\Occurrences\OccurrenceProvider;
use Solspace\Calendar\Bundles\Occurrences\OccurrenceReadBudget;
use Solspace\Calendar\Controllers\ApiController;
use Solspace\Calendar\Elements\Db\OccurrenceQuery;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\CalendarSiteSettingsModel;
use Solspace\Calendar\Models\SettingsModel;
use Solspace\Calendar\Services\CalendarsService;
use Solspace\Calendar\Services\SettingsService;
use yii\web\BadRequestHttpException;
use yii\web\Response;

/**
 * @internal
 *
 * @covers \Solspace\Calendar\Controllers\ApiController
 */
class ApiControllerTest extends TestCase
{
    public function testOversizedFeedRangeIsRejectedBeforePreparingAQuery(): void
    {
        $previousApp = \Craft::$app;
        \Craft::$app = new class {
            public string $language = 'en-US';
            public object $request;

            public function __construct()
            {
                $this->request = new class {
                    public function getIsCpRequest(): bool
                    {
                        return true;
                    }

                    public function getQueryParam(string $name): string
                    {
                        return 'start' === $name ? '2026-01-01' : '2028-01-01';
                    }
                };
            }

            public function getI18n(): object
            {
                return new class {
                    public function translate(string $category, string $message): string
                    {
                        return $message;
                    }
                };
            }
        };

        try {
            $controller = (new \ReflectionClass(ApiController::class))->newInstanceWithoutConstructor();
            $provider = $this->createMock(OccurrenceProvider::class);
            $provider->expects(self::never())->method('createQuery');
            (new \ReflectionProperty(ApiController::class, 'occurrenceProvider'))->setValue($controller, $provider);
            $this->expectException(BadRequestHttpException::class);
            $controller->actionEvents();
        } finally {
            \Craft::$app = $previousApp;
        }
    }

    public function testIcsTokensAreSpecificToTheirSiteAndCurrentSharingSecret(): void
    {
        $previousApp = \Craft::$app;
        \Craft::$app = new class {
            public function getConfig(): object
            {
                return new class {
                    public function getGeneral(): object
                    {
                        return (object) ['securityKey' => 'test-site-security-key'];
                    }
                };
            }
        };

        try {
            $calendar = new CalendarModel(['uid' => 'cf53038a-fe15-4b3b-90f4-9f648d5d7c90', 'icsHash' => 'legacy-secret']);
            $calendar->setSiteSettings([new CalendarSiteSettingsModel(['siteId' => 1]), new CalendarSiteSettingsModel(['siteId' => 2])]);
            $firstSite = new Site(['id' => 1, 'uid' => 'first-site']);
            $secondSite = new Site(['id' => 2, 'uid' => 'second-site']);
            $firstToken = $calendar->getIcsToken($firstSite);
            self::assertMatchesRegularExpression('/^[a-f0-9-]{36}\.[a-f0-9]{64}$/D', $firstToken);
            self::assertSame($firstToken, $calendar->getIcsToken($firstSite));
            self::assertNotSame($firstToken, $calendar->getIcsToken($secondSite));
            self::assertNull($calendar->getIcsToken(new Site(['id' => 3, 'uid' => 'unsupported-site'])));

            $calendar->regenerateIcsHash();
            self::assertNotSame($firstToken, $calendar->getIcsToken($firstSite));
            $calendar->icsHash = null;
            self::assertNull($calendar->getIcsToken($firstSite));
        } finally {
            \Craft::$app = $previousApp;
        }
    }

    public function testCancelledVisibilityAppliesToControlPanelFeedsOnly(): void
    {
        $previousApp = \Craft::$app;

        try {
            foreach ([
                [true, true, [], null, '*', [1]],
                [true, false, [], false, [1, 2], [1]],
                [true, false, ['cancelled' => 'true'], false, null, [1]],
                [true, true, ['cancelled' => 'false'], false, null, [1]],
                [false, false, [], null, [2], []],
                [false, false, ['cancelled' => 'true', 'status' => null, 'siteId' => 2], true, [1, 2], [1]],
            ] as [$cpRequest, $showCancelled, $requestedCriteria, $expectedCancelled, $requestedCalendars, $expectedCalendars]) {
                \Craft::$app = new class($cpRequest, $requestedCriteria, $requestedCalendars) {
                    public object $request;

                    public function __construct(bool $cpRequest, array $criteria, array|string|null $calendars)
                    {
                        $this->request = new class($cpRequest, $criteria, $calendars) {
                            public function __construct(private bool $cpRequest, private array $criteria, private array|string|null $calendars) {}

                            public function getQueryParam(string $name): mixed
                            {
                                return null;
                            }

                            public function getParam(string $name, mixed $default = null): mixed
                            {
                                return match ($name) {
                                    'criteria' => $this->criteria,
                                    'calendars' => $this->calendars,
                                    'siteId' => 2,
                                    default => $default,
                                };
                            }

                            public function getIsCpRequest(): bool
                            {
                                return $this->cpRequest;
                            }
                        };
                    }

                    public function getSites(): object
                    {
                        return new class {
                            public function getCurrentSite(): object
                            {
                                return (object) ['id' => 1];
                            }
                        };
                    }
                };

                $settings = $this->getMockBuilder(SettingsService::class)->onlyMethods(['getSettingsModel'])->getMock();
                $settings->method('getSettingsModel')->willReturn(new SettingsModel(['showCancelledEvents' => $showCancelled, 'showDisabledEvents' => true]));
                $calendars = $this->createMock(CalendarsService::class);
                $calendars->expects(self::once())->method('getAllAllowedCalendarTitles')->with($cpRequest ? 2 : 1, true)->willReturn([1 => 'Calendar']);
                $query = $this->getMockBuilder(OccurrenceQuery::class)->disableOriginalConstructor()->getMock();
                $query->expects($expectedCalendars ? self::once() : self::never())
                    ->method('limit')->with(OccurrenceReadBudget::MAX_RESULTS + 1)->willReturnSelf()
                ;
                $provider = $this->createMock(OccurrenceProvider::class);
                $provider->expects($expectedCalendars ? self::once() : self::never())->method('createQuery')->willReturnCallback(
                    static function (array $criteria) use ($expectedCancelled, $expectedCalendars, $cpRequest, $query): OccurrenceQuery {
                        self::assertSame($expectedCancelled, $criteria['cancelled'] ?? null);
                        self::assertSame($expectedCalendars, $criteria['calendarId']);
                        self::assertSame($cpRequest ? 2 : 1, $criteria['siteId']);
                        self::assertSame($cpRequest ? null : Event::STATUS_LIVE, $criteria['status']);

                        return $query;
                    },
                );
                $provider->method('getOccurrences')->willReturn(new OccurrenceList());
                $controller = $this->getMockBuilder(ApiController::class)
                    ->disableOriginalConstructor()
                    ->onlyMethods(['getSettingsService', 'getCalendarService', 'asJson', 'requireLogin', 'resolveEventSiteId'])
                    ->getMock()
                ;
                $controller->method('getSettingsService')->willReturn($settings);
                $controller->method('getCalendarService')->willReturn($calendars);
                $controller->expects($cpRequest ? self::never() : self::once())->method('requireLogin');
                $controller->expects($cpRequest ? self::once() : self::never())->method('resolveEventSiteId')->with(2)->willReturn(2);
                $controller->expects(self::once())->method('asJson')->with([])->willReturn($this->createMock(Response::class));
                (new \ReflectionProperty(ApiController::class, 'occurrenceProvider'))->setValue($controller, $provider);
                $controller->actionEvents();
                if ($expectedCalendars) {
                    self::assertInstanceOf(OccurrenceReadBudget::class, $query->readBudget);
                }
            }
        } finally {
            \Craft::$app = $previousApp;
        }
    }
}
