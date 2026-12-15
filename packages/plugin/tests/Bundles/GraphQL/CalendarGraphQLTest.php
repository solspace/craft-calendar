<?php

namespace Solspace\Tests\Unit\Calendar\Bundles\GraphQL;

use craft\config\GeneralConfig;
use craft\console\Application;
use craft\elements\Entry;
use craft\gql\GqlEntityRegistry;
use craft\gql\TypeLoader;
use craft\models\FieldLayout;
use craft\models\GqlSchema;
use craft\services\Config;
use craft\services\Fields;
use craft\services\Gql;
use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Schema;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Bundles\GraphQL\Interfaces\SolspaceCalendarInterface;
use Solspace\Calendar\Bundles\GraphQL\Types\CalendarType;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\FieldTypes\CalendarFieldType;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Services\CalendarsService;
use yii\base\Component;

/**
 * @internal
 *
 * @coversNothing
 */
class CalendarGraphQLTest extends TestCase
{
    private mixed $originalApp;
    private Application $app;

    protected function setUp(): void
    {
        if (!class_exists(\Yii::class)) {
            require \dirname((new \ReflectionClass(Component::class))->getFileName()).'/../Yii.php';
        }

        if (!class_exists(\Craft::class)) {
            require \dirname((new \ReflectionClass(\craft\base\Component::class))->getFileName()).'/../Craft.php';
        }

        $this->originalApp = \Craft::$app;
        $this->app = $this->getMockBuilder(Application::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getGql', 'getConfig'])
            ->getMock()
        ;
        $config = $this->createMock(Config::class);
        $config->method('getGeneral')->willReturn(new GeneralConfig());
        $this->app->method('getConfig')->willReturn($config);
        $fields = $this->createMock(Fields::class);
        $fields->method('getLayoutByType')->willReturn(new FieldLayout());
        $this->app->set('fields', $fields);
        \Craft::$app = $this->app;
    }

    protected function tearDown(): void
    {
        GqlEntityRegistry::flush();
        TypeLoader::flush();
        \Craft::$app = $this->originalApp;
    }

    /** @dataProvider scopeProvider */
    public function testCalendarQueriesRespectScopeAndKeepTheDeprecatedField(array $scope, array $expectedUids): void
    {
        $gql = new Gql();
        $gql->setActiveSchema(new GqlSchema(['scope' => $scope]));
        $this->app->method('getGql')->willReturn($gql);

        $alpha = new CalendarModel(['id' => 1, 'uid' => 'alpha', 'icsHash' => 'sample-ics-hash']);
        $beta = new CalendarModel(['id' => 2, 'uid' => 'beta']);
        $calendars = $this->createMock(CalendarsService::class);
        $calendars->method('getResolvedCalendars')->willReturnCallback(
            static function (array $arguments) use ($alpha, $beta): array {
                $result = [$alpha, $beta];
                if (isset($arguments['uid'])) {
                    $result = array_values(array_filter(
                        $result,
                        static fn (CalendarModel $calendar) => \in_array($calendar->uid, $arguments['uid'], true)
                    ));
                }

                return \array_slice($result, 0, $arguments['limit'] ?? null);
            }
        );
        $calendars->method('getCalendarById')->with(2)->willReturn($beta);

        $plugin = (new \ReflectionClass(Calendar::class))->newInstanceWithoutConstructor();
        $plugin->set('calendars', $calendars);
        $this->app->loadedModules[Calendar::class] = $plugin;

        $calendarFields = SolspaceCalendarInterface::getFieldDefinitions();
        $entry = $this->createMock(Entry::class);
        $entry->method('getFieldValue')->willReturnMap([
            ['primaryCalendar', $alpha],
            ['secondaryCalendar', $beta],
            ['calendarList', [$alpha, ['id' => 2]]],
        ]);
        $entryType = new ObjectType([
            'name' => 'CalendarTestEntry',
            'fields' => [
                'primaryCalendar' => (new CalendarFieldType(['handle' => 'primaryCalendar']))->getContentGqlType(),
                'secondaryCalendar' => (new CalendarFieldType(['handle' => 'secondaryCalendar']))->getContentGqlType(),
                'calendarList' => ['name' => 'calendarList'] + $calendarFields['calendars'],
            ],
        ]);

        $schema = new Schema([
            'query' => new ObjectType([
                'name' => 'Query',
                'fields' => [
                    'calendar' => $calendarFields['calendar'],
                    'calendars' => $calendarFields['calendars'],
                    'entry' => ['type' => $entryType, 'resolve' => static fn () => $entry],
                ],
            ]),
            'types' => [$entryType, GqlEntityRegistry::getEntity(CalendarType::getName())],
            'typeLoader' => [TypeLoader::class, 'loadType'],
        ]);
        $result = GraphQL::executeQuery($schema, <<<'GRAPHQL'
            {
                calendars { ...calendarFields }
                first: calendar { ...calendarFields }
                requested: calendars(uid: ["beta"]) { ...calendarFields }
                requestedOne: calendar(uid: ["beta"]) { ...calendarFields }
                entry {
                    primaryCalendar { ...calendarFields }
                    secondaryCalendar { ...calendarFields }
                    calendarList { ...calendarFields }
                }
            }

            fragment calendarFields on CalendarInterface {
                uid
                icsHash
                icsSharingEnabled
            }
            GRAPHQL)->toArray(DebugFlag::INCLUDE_DEBUG_MESSAGE);

        self::assertArrayNotHasKey('errors', $result, json_encode($result, \JSON_THROW_ON_ERROR));
        $alpha = \in_array('alpha', $expectedUids, true) ? ['uid' => 'alpha', 'icsHash' => null, 'icsSharingEnabled' => true] : null;
        $beta = \in_array('beta', $expectedUids, true) ? ['uid' => 'beta', 'icsHash' => null, 'icsSharingEnabled' => false] : null;
        $expectedCalendars = array_values(array_filter([$alpha, $beta]));

        self::assertSame([
            'calendars' => $expectedCalendars,
            'first' => $expectedCalendars[0] ?? null,
            'requested' => $beta ? [$beta] : [],
            'requestedOne' => $beta,
            'entry' => ['primaryCalendar' => $alpha, 'secondaryCalendar' => $beta, 'calendarList' => $expectedCalendars],
        ], $result['data']);

        self::assertTrue($schema->getType('CalendarInterface')->getField('icsHash')->isDeprecated());
    }

    public static function scopeProvider(): array
    {
        return [
            'no calendar access' => [['Calendars.alpha:write'], []],
            'selected calendar' => [['Calendars.alpha:read'], ['alpha']],
            'all calendars' => [['Calendars.all:read', 'Calendars.alpha:read'], ['alpha', 'beta']],
        ];
    }
}
