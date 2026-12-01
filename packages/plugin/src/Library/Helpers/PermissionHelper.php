<?php

namespace Solspace\Calendar\Library\Helpers;

use craft\db\Query;
use craft\db\Table;
use craft\elements\User;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Models\CalendarModel;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;

class PermissionHelper
{
    /**
     * Checks a given permission for the currently logged in user.
     */
    public static function checkPermission(string $permissionName, bool $checkForNested = false): bool
    {
        if (self::isAdmin()) {
            return true;
        }

        $user = \Craft::$app->getUser();
        $permissionName = strtolower($permissionName);
        $permissionNames = self::permissionAliases($permissionName);

        if (self::permissionsEnabled()) {
            if ($checkForNested) {
                if (!$user->getId()) {
                    return false;
                }

                $permissionList = \Craft::$app->userPermissions->getPermissionsByUserId($user->getId());
                foreach ($permissionList as $permission) {
                    foreach ($permissionNames as $name) {
                        if ($permission === $name || str_starts_with($permission, $name.':')) {
                            return true;
                        }
                    }
                }
            }

            foreach ($permissionNames as $name) {
                if ($user->checkPermission($name)) {
                    return true;
                }
            }

            return false;
        }

        return false;
    }

    public static function requirePermission(string $permissionName): void
    {
        if (self::isAdmin()) {
            return;
        }

        $user = \Craft::$app->getUser();
        $permissionName = strtolower($permissionName);

        foreach (self::permissionAliases($permissionName) as $name) {
            if ($user->checkPermission($name)) {
                return;
            }
        }

        throw new ForbiddenHttpException(Calendar::t('User is not permitted to perform this action'));
    }

    public static function getNestedPermissionIds(string $permissionName): array|bool
    {
        if (self::isAdmin()) {
            return true;
        }

        $user = \Craft::$app->getUser();
        $permissionName = strtolower($permissionName);
        $idList = [];

        if (self::permissionsEnabled()) {
            if (!$user->getId()) {
                return [];
            }

            $permissionNames = self::permissionAliases($permissionName);
            $permissionList = \Craft::$app->userPermissions->getPermissionsByUserId($user->getId());
            foreach ($permissionList as $permission) {
                foreach ($permissionNames as $name) {
                    if (!str_starts_with($permission, $name.':')) {
                        continue;
                    }

                    [, $id] = explode(':', $permission);
                    $idList[] = $id;
                }
            }

            return array_values(array_unique($idList));
        }

        return self::isAdmin();
    }

    /**
     * Combines a nested permission with ID.
     */
    public static function prepareNestedPermission(string $permissionName, int|string $id): string
    {
        return $permissionName.':'.$id;
    }

    /**
     * Returns true if the currently logged in user is an admin.
     */
    public static function isAdmin(): bool
    {
        if (self::isConsole()) {
            return true;
        }

        return \Craft::$app->getUser()->getIsAdmin();
    }

    public static function requireCalendarEditPermissions(CalendarModel $calendar): void
    {
        if (!self::canManageCalendar($calendar)) {
            throw new HttpException(403);
        }
    }

    public static function canAccessCalendars(): bool
    {
        return self::checkPermission(Calendar::PERMISSION_CALENDARS)
            || self::checkPermission(Calendar::PERMISSION_CREATE_CALENDARS)
            || self::checkPermission(Calendar::PERMISSION_DELETE_CALENDARS)
            || self::checkPermission(Calendar::PERMISSION_EDIT_CALENDARS)
            || self::checkPermission(Calendar::PERMISSION_EDIT_CALENDARS_INDIVIDUAL, true);
    }

    public static function canManageCalendar(?CalendarModel $calendar = null): bool
    {
        if (self::checkPermission(Calendar::PERMISSION_EDIT_CALENDARS)) {
            return true;
        }

        if (null === $calendar) {
            return false;
        }

        return self::checkPermission(
            self::prepareNestedPermission(
                Calendar::PERMISSION_EDIT_CALENDARS_INDIVIDUAL,
                $calendar->uid
            )
        );
    }

    public static function canAccessEvents(?CalendarModel $calendar = null, ?User $user = null): bool
    {
        $check = static fn (string $permission) => $user ? self::userHasPermission($user, $permission) : self::checkPermission($permission);
        if ($check(Calendar::PERMISSION_EVENTS_READ) || $check(Calendar::PERMISSION_EVENTS_FOR_ALL)) {
            return true;
        }
        if (null === $calendar) {
            return $check(Calendar::PERMISSION_EVENTS)
                || self::checkPermission(Calendar::PERMISSION_EVENTS_READ_INDIVIDUAL, true)
                || self::checkPermission(Calendar::PERMISSION_EVENTS_FOR, true);
        }

        return $check(self::prepareNestedPermission(Calendar::PERMISSION_EVENTS_READ_INDIVIDUAL, $calendar->uid))
            || $check(self::prepareNestedPermission(Calendar::PERMISSION_EVENTS_FOR, $calendar->uid));
    }

    /** Check the supplied element user rather than the current session identity. */
    public static function userHasPermission(User $user, string $permission): bool
    {
        if ($user->admin) {
            return true;
        }
        foreach (self::permissionAliases($permission) as $name) {
            if ($user->can($name)) {
                return true;
            }
        }

        return false;
    }

    public static function canEditCalendar(?CalendarModel $calendar = null): bool
    {
        $canManageAll = self::checkPermission(Calendar::PERMISSION_EVENTS_FOR_ALL);

        if ($canManageAll) {
            return true;
        }

        if (null === $calendar) {
            return false;
        }

        return self::checkPermission(
            self::prepareNestedPermission(
                Calendar::PERMISSION_EVENTS_FOR,
                $calendar->uid
            )
        );
    }

    public static function canEditEvent(Event $event, ?User $user = null): bool
    {
        $canEditCalendar = $user
            ? self::userHasPermission($user, Calendar::PERMISSION_EVENTS_FOR_ALL)
                || self::userHasPermission($user, self::prepareNestedPermission(Calendar::PERMISSION_EVENTS_FOR, $event->getCalendar()->uid))
            : self::canEditCalendar($event->getCalendar());

        if (!$canEditCalendar || !self::canWriteEventSites($event->getCalendar(), $event, $user)) {
            return false;
        }

        if (($user ? $user->admin : self::isAdmin()) || !Calendar::getInstance()->settings->isAuthoredEventEditOnly()) {
            return true;
        }

        return (int) $event->authorId === (int) ($user?->id ?? \Craft::$app->getUser()->getId());
    }

    public static function canWriteEventSites(CalendarModel $calendar, ?Event $event = null, ?User $user = null): bool
    {
        if (($user ? $user->admin : self::isAdmin()) || !\Craft::$app->getIsMultiSite()) {
            return true;
        }

        $sites = \Craft::$app->getSites()->getAllSites(true);
        $allowedIds = [];
        foreach ($sites as $site) {
            $permission = 'editSite:'.$site->uid;
            if ($user ? $user->can($permission) : \Craft::$app->getUser()->checkPermission($permission)) {
                $allowedIds[] = $site->id;
            }
        }

        return \count($allowedIds) === \count($sites) || !array_diff(self::eventWriteSiteIds($calendar, $event), $allowedIds);
    }

    /** Include existing variants, even after the calendar's configured sites have changed. */
    public static function eventWriteSiteIds(CalendarModel $calendar, ?Event $event = null): array
    {
        $siteIds = array_keys($calendar->getSiteSettings());
        if ($event?->siteId) {
            $siteIds[] = $event->siteId;
        }
        if ($event?->id && \Craft::$app->getIsMultiSite()) {
            $elementIds = array_unique([$event->id, $event->getCanonicalId() ?? $event->id]);
            $storedSites = (new Query())->select('siteId')->distinct()
                ->from(Table::ELEMENTS_SITES)->where(['elementId' => $elementIds])->column()
            ;
            $siteIds = array_merge($siteIds, array_map('intval', $storedSites));
        }

        return array_values(array_unique($siteIds));
    }

    private static function isConsole(): bool
    {
        return \Craft::$app->request->getIsConsoleRequest();
    }

    private static function permissionsEnabled(): bool
    {
        return \Craft::Solo !== \Craft::$app->getEdition();
    }

    private static function permissionAliases(string $permissionName): array
    {
        $permissionName = strtolower($permissionName);
        $suffix = '';
        $basePermissionName = $permissionName;
        if (str_contains($permissionName, ':')) {
            [$basePermissionName, $suffix] = explode(':', $permissionName, 2);
            $suffix = ':'.$suffix;
        }

        $aliases = [
            strtolower(Calendar::PERMISSION_CALENDARS_ACCESS) => Calendar::LEGACY_PERMISSION_CALENDARS,
            strtolower(Calendar::PERMISSION_CALENDARS_CREATE) => Calendar::LEGACY_PERMISSION_CREATE_CALENDARS,
            strtolower(Calendar::PERMISSION_CALENDARS_DELETE) => Calendar::LEGACY_PERMISSION_DELETE_CALENDARS,
            strtolower(Calendar::PERMISSION_CALENDARS_MANAGE) => Calendar::LEGACY_PERMISSION_EDIT_CALENDARS,
            strtolower(Calendar::PERMISSION_CALENDARS_MANAGE_INDIVIDUAL) => Calendar::LEGACY_PERMISSION_EDIT_CALENDARS_INDIVIDUAL,
            strtolower(Calendar::PERMISSION_EVENTS_ACCESS) => Calendar::LEGACY_PERMISSION_EVENTS,
            strtolower(Calendar::PERMISSION_EVENTS_READ) => Calendar::LEGACY_PERMISSION_EVENTS_READ,
            strtolower(Calendar::PERMISSION_EVENTS_READ_INDIVIDUAL) => Calendar::LEGACY_PERMISSION_EVENTS_READ_INDIVIDUAL,
            strtolower(Calendar::PERMISSION_EVENTS_MANAGE) => Calendar::LEGACY_PERMISSION_EVENTS_FOR_ALL,
            strtolower(Calendar::PERMISSION_EVENTS_MANAGE_INDIVIDUAL) => Calendar::LEGACY_PERMISSION_EVENTS_FOR,
        ];

        $permissionNames = [$permissionName];
        if (isset($aliases[$basePermissionName])) {
            $permissionNames[] = strtolower($aliases[$basePermissionName].$suffix);
        }

        return array_values(array_unique($permissionNames));
    }
}
