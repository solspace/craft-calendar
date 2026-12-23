<?php

namespace Solspace\Tests\Calendar\Migrations;

use craft\db\Connection;
use craft\fieldlayoutelements\TitleField;
use craft\models\FieldLayout;
use craft\services\Fields;
use craft\services\Plugins;
use craft\services\ProjectConfig;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Bundles\FieldLayouts\Elements\EventFieldElement\EventFieldElement;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\migrations\m261201_020000_UpgradeV5Layouts;

/** @coversNothing */
class UpgradeV5LayoutsTest extends TestCase
{
    public function testCalendarConfigRetainsSitesAddedInV5WithoutProjectConfig(): void
    {
        $db = new Connection(['dsn' => 'sqlite::memory:', 'tablePrefix' => 'fixture_', 'schemaCache' => null]);
        foreach ([
            'CREATE TABLE {{%calendar_calendars}} (id INTEGER PRIMARY KEY, uid TEXT, fieldLayoutId INTEGER, hasTitleField INTEGER, titleLabel TEXT)',
            'CREATE TABLE {{%calendar_calendar_sites}} (id INTEGER PRIMARY KEY, uid TEXT, calendarId INTEGER, siteId INTEGER, enabledByDefault INTEGER, hasUrls INTEGER, uriFormat TEXT, template TEXT)',
            'CREATE TABLE {{%sites}} (id INTEGER PRIMARY KEY, uid TEXT)',
            "INSERT INTO {{%calendar_calendars}} VALUES (1, 'calendar', NULL, 1, 'Event title')",
            "INSERT INTO {{%sites}} VALUES (1, 'primary'), (2, 'secondary')",
            "INSERT INTO {{%calendar_calendar_sites}} VALUES (1, 'calendar-primary', 1, 1, 1, 0, NULL, NULL), (2, 'calendar-secondary', 1, 2, 0, 1, 'events/{slug}', 'events/detail')",
        ] as $sql) {
            $db->createCommand($sql)->execute();
        }

        $path = Calendar::CONFIG_CALENDAR_PATH.'.calendar';
        $primary = ['siteId' => 'primary', 'enabledByDefault' => true, 'hasUrls' => false, 'uriFormat' => null, 'template' => null];
        $secondary = ['siteId' => 'secondary', 'enabledByDefault' => false, 'hasUrls' => true, 'uriFormat' => 'events/{slug}', 'template' => 'events/detail'];
        $projectConfig = $this->createMock(ProjectConfig::class);
        $projectConfig->method('get')->with($path)->willReturn(['siteSettings' => ['calendar-primary' => $primary]]);
        $projectConfig->expects(self::once())->method('set')->with(
            $path,
            self::callback(static function (array $config) use ($primary, $secondary): bool {
                self::assertSame(['calendar-primary' => $primary, 'calendar-secondary' => $secondary], $config['siteSettings']);
                $elements = $config['fieldLayout']['tabs'][0]['elements'];
                self::assertSame([TitleField::class, EventFieldElement::class], array_column($elements, 'type'));
                self::assertSame('Event title', $elements[0]['label']);

                return true;
            }),
        );
        $fields = $this->createMock(Fields::class);
        $fields->method('saveLayout')->willReturnCallback(static function (FieldLayout $layout): bool {
            $layout->id = 3;

            return true;
        });

        $originalApp = \Craft::$app;
        \Craft::$app = new class($db, $fields, $projectConfig, $this->createMock(Plugins::class)) {
            public function __construct(
                private Connection $db,
                private Fields $fields,
                private ProjectConfig $projectConfig,
                private Plugins $plugins,
            ) {}

            public function getDb(): Connection
            {
                return $this->db;
            }

            public function getFields(): Fields
            {
                return $this->fields;
            }

            public function getPlugins(): Plugins
            {
                return $this->plugins;
            }

            public function getProjectConfig(): ProjectConfig
            {
                return $this->projectConfig;
            }
        };

        try {
            self::assertTrue((new m261201_020000_UpgradeV5Layouts(['db' => $db]))->safeUp());
        } finally {
            \Craft::$app = $originalApp;
            $db->close();
        }
    }
}
