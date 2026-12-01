<?php

namespace Solspace\Calendar\migrations;

use craft\db\Migration;
use craft\db\Query;
use craft\db\Table;
use craft\services\ProjectConfig;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Records\CalendarRecord;

class m261201_030000_UpgradeV5Permissions extends Migration
{
    public function safeUp(): bool
    {
        $permissions = $this->getPermissionMap();

        foreach ($permissions as $oldPermission => $newPermission) {
            if ($oldPermission !== $newPermission) {
                $this->migrateUserPermission($oldPermission, $newPermission);
            }
        }

        $projectConfig = \Craft::$app->getProjectConfig();
        foreach ($projectConfig->get(ProjectConfig::PATH_USER_GROUPS) ?? [] as $uid => $group) {
            $changed = false;
            $groupPermissions = [];

            foreach ($group['permissions'] ?? [] as $permission) {
                $newPermission = $permissions[strtolower($permission)] ?? $permission;
                $groupPermissions[$newPermission] = true;
                $changed = $changed || $newPermission !== $permission;
            }

            if ($changed) {
                $projectConfig->set(ProjectConfig::PATH_USER_GROUPS.'.'.$uid.'.permissions', array_keys($groupPermissions));
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        return false;
    }

    private function migrateUserPermission(string $oldPermission, string $newPermission): void
    {
        $userIds = (new Query())
            ->select(['userpermissions_users.userId'])
            ->from(['userpermissions_users' => Table::USERPERMISSIONS_USERS])
            ->innerJoin(['up' => Table::USERPERMISSIONS], '[[up.id]] = [[userpermissions_users.permissionId]]')
            ->where(['up.name' => $oldPermission])
            ->column($this->db)
        ;

        if (empty($userIds)) {
            return;
        }

        $newPermissionId = $this->ensurePermissionId($newPermission);
        $assignedUserIds = (new Query())
            ->select(['userId'])
            ->from(Table::USERPERMISSIONS_USERS)
            ->where(['permissionId' => $newPermissionId])
            ->column($this->db)
        ;

        $insert = [];
        foreach (array_diff($userIds, $assignedUserIds) as $userId) {
            $insert[] = [$newPermissionId, $userId];
        }

        if ($insert) {
            $this->batchInsert(Table::USERPERMISSIONS_USERS, ['permissionId', 'userId'], $insert);
        }
    }

    private function ensurePermissionId(string $permission): int
    {
        $permissionId = (new Query())
            ->select(['id'])
            ->from(Table::USERPERMISSIONS)
            ->where(['name' => $permission])
            ->scalar($this->db)
        ;

        if ($permissionId) {
            return (int) $permissionId;
        }

        $this->insert(Table::USERPERMISSIONS, ['name' => $permission]);

        return (int) (new Query())
            ->select(['id'])
            ->from(Table::USERPERMISSIONS)
            ->where(['name' => $permission])
            ->scalar($this->db)
        ;
    }

    private function getPermissionMap(): array
    {
        $permissions = [
            strtolower(Calendar::LEGACY_PERMISSION_CALENDARS) => strtolower(Calendar::PERMISSION_CALENDARS_ACCESS),
            strtolower(Calendar::LEGACY_PERMISSION_CREATE_CALENDARS) => strtolower(Calendar::PERMISSION_CALENDARS_CREATE),
            strtolower(Calendar::LEGACY_PERMISSION_DELETE_CALENDARS) => strtolower(Calendar::PERMISSION_CALENDARS_DELETE),
            strtolower(Calendar::LEGACY_PERMISSION_EDIT_CALENDARS) => strtolower(Calendar::PERMISSION_CALENDARS_MANAGE),
            strtolower(Calendar::LEGACY_PERMISSION_EDIT_CALENDARS_INDIVIDUAL) => strtolower(Calendar::PERMISSION_CALENDARS_MANAGE_INDIVIDUAL),
            strtolower(Calendar::LEGACY_PERMISSION_EVENTS) => strtolower(Calendar::PERMISSION_EVENTS_ACCESS),
            strtolower(Calendar::LEGACY_PERMISSION_EVENTS_READ) => strtolower(Calendar::PERMISSION_EVENTS_READ),
            strtolower(Calendar::LEGACY_PERMISSION_EVENTS_READ_INDIVIDUAL) => strtolower(Calendar::PERMISSION_EVENTS_READ_INDIVIDUAL),
            strtolower(Calendar::LEGACY_PERMISSION_EVENTS_FOR) => strtolower(Calendar::PERMISSION_EVENTS_MANAGE_INDIVIDUAL),
            strtolower(Calendar::LEGACY_PERMISSION_EVENTS_FOR_ALL) => strtolower(Calendar::PERMISSION_EVENTS_MANAGE),
        ];

        $calendars = (new Query())->select(['id', 'uid'])->from(CalendarRecord::TABLE)->each(100, $this->db);
        foreach ($calendars as ['id' => $id, 'uid' => $uid]) {
            $permissions += [
                strtolower(Calendar::LEGACY_PERMISSION_EDIT_CALENDARS_INDIVIDUAL.':'.$uid) => strtolower(Calendar::PERMISSION_CALENDARS_MANAGE_INDIVIDUAL.':'.$uid),
                strtolower(Calendar::LEGACY_PERMISSION_EVENTS_READ_INDIVIDUAL.':'.$uid) => strtolower(Calendar::PERMISSION_EVENTS_READ_INDIVIDUAL.':'.$uid),
                strtolower(Calendar::LEGACY_PERMISSION_EVENTS_FOR.':'.$uid) => strtolower(Calendar::PERMISSION_EVENTS_MANAGE_INDIVIDUAL.':'.$uid),
                strtolower(Calendar::LEGACY_PERMISSION_EVENTS_FOR.':'.$id) => strtolower(Calendar::PERMISSION_EVENTS_MANAGE_INDIVIDUAL.':'.$uid),
            ];
        }

        return $permissions;
    }
}
