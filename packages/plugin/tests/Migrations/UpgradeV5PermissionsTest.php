<?php

namespace Solspace\Tests\Calendar\Migrations;

use craft\db\Query;
use craft\services\ProjectConfig;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\migrations\m261201_030000_UpgradeV5Permissions;
use yii\db\Connection;

/** @coversNothing */
class UpgradeV5PermissionsTest extends TestCase
{
    public function testScopedGrantsKeepTheParentsRequiredToResaveThem(): void
    {
        $db = new Connection(['dsn' => 'sqlite::memory:', 'tablePrefix' => 'fixture_', 'schemaCache' => null]);
        foreach ([
            'CREATE TABLE {{%calendar_calendars}} (id INTEGER PRIMARY KEY, uid TEXT)',
            'CREATE TABLE {{%userpermissions}} (id INTEGER PRIMARY KEY, name TEXT UNIQUE)',
            'CREATE TABLE {{%userpermissions_users}} (userId INTEGER, permissionId INTEGER, UNIQUE(userId, permissionId))',
            "INSERT INTO {{%calendar_calendars}} VALUES (1, 'first'), (2, 'second')",
            "INSERT INTO {{%userpermissions}} VALUES (1, 'calendar-manageeventsfor:1'), (2, 'calendar-manageeventsfor:first'), (3, 'calendar-readeventsindividual:second'), (4, 'calendar-editcalendarsindividual:first'), (5, 'calendar-manageeventsfor:all'), (6, 'calendar-eventsmanageindividual:first')",
            'INSERT INTO {{%userpermissions_users}} VALUES (7, 1), (7, 2), (7, 3), (7, 4), (7, 6), (8, 5)',
        ] as $sql) {
            $db->createCommand($sql)->execute();
        }

        $projectConfig = new class {
            public array $groups = [
                'staff' => ['permissions' => ['accesscp', 'calendar-manageevents', 'calendar-manageeventsfor:first', 'calendar-readeventsindividual:second', 'calendar-editcalendarsindividual:first']],
                'global' => ['permissions' => ['accesscp', 'calendar-manageevents', 'calendar-manageeventsfor:all']],
            ];

            public function get(string $path): array
            {
                TestCase::assertSame(ProjectConfig::PATH_USER_GROUPS, $path);

                return $this->groups;
            }

            public function set(string $path, array $permissions): void
            {
                $parts = explode('.', $path);
                $this->groups[$parts[2]]['permissions'] = $permissions;
            }
        };
        $app = \Craft::$app;
        \Craft::$app = new class($projectConfig) {
            public function __construct(private object $projectConfig) {}

            public function getProjectConfig(): object
            {
                return $this->projectConfig;
            }
        };

        $migration = new m261201_030000_UpgradeV5Permissions(['db' => $db, 'compact' => true]);
        $grants = static fn (int $userId): array => (new Query())
            ->select(['p.name'])
            ->from(['p' => '{{%userpermissions}}'])
            ->innerJoin(['u' => '{{%userpermissions_users}}'], '[[u.permissionId]] = [[p.id]]')
            ->where(['u.userId' => $userId])
            ->orderBy('p.name')
            ->column($db)
        ;

        try {
            self::assertTrue($migration->safeUp());
            $scoped = [
                'calendar-calendarsaccess',
                'calendar-calendarsmanageindividual',
                'calendar-calendarsmanageindividual:first',
                'calendar-eventsaccess',
                'calendar-eventsmanageindividual',
                'calendar-eventsmanageindividual:first',
                'calendar-eventsreadindividual',
                'calendar-eventsreadindividual:second',
            ];
            self::assertSame([], array_values(array_diff($scoped, $grants(7))));
            self::assertNotContains('calendar-eventsmanage', $grants(7));
            self::assertSame(['calendar-eventsmanage', 'calendar-manageeventsfor:all'], $grants(8));
            self::assertSame(['accesscp', 'calendar-eventsaccess', 'calendar-eventsmanage'], $projectConfig->groups['global']['permissions']);
            self::assertEqualsCanonicalizing(['accesscp', ...$scoped], $projectConfig->groups['staff']['permissions']);

            $direct = $grants(7);
            $groups = $projectConfig->groups;
            self::assertTrue($migration->safeUp());
            self::assertSame($direct, $grants(7));
            self::assertSame($groups, $projectConfig->groups);
        } finally {
            \Craft::$app = $app;
            $db->close();
        }
    }
}
