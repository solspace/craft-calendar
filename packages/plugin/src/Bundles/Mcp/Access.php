<?php

namespace Solspace\Calendar\Bundles\Mcp;

use craft\elements\User;
use craft\models\Site;
use Mcp\Exception\ToolCallException;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Helpers\PermissionHelper;
use Solspace\Calendar\Models\CalendarModel;

final class Access
{
    public static function user(): User
    {
        $user = \Craft::$app->getUser()->getIdentity();
        if (!$user instanceof User || !$user->can('accessCp') || !$user->can('accessPlugin-calendar')) {
            throw new ToolCallException('You do not have access to Calendar tools.');
        }

        return $user;
    }

    /** @return Site[] */
    public static function sites(User $user, bool $includeDisabled = false): array
    {
        $singleSite = !\Craft::$app->getIsMultiSite();

        // Craft's editable-site cache may have been populated before a stdio MCP user was attached.
        return array_filter(
            \Craft::$app->getSites()->getAllSites($includeDisabled),
            static fn (Site $site): bool => $singleSite || $user->can('editSite:'.$site->uid),
        );
    }

    public static function site(User $user, string $handle): Site
    {
        foreach (self::sites($user) as $site) {
            if ($site->handle === $handle) {
                return $site;
            }
        }

        throw new ToolCallException('Choose an editable site from calendar.sites.list.');
    }

    public static function canViewCalendar(User $user, Site $site, CalendarModel $calendar): bool
    {
        if (!$calendar->getSiteSettingsForSite($site->id)) {
            return false;
        }

        return $calendar->getIsScheduling()
            ? Calendar::getInstance()->bookings->can($calendar, 'view', $user)
            : PermissionHelper::canAccessEvents($calendar, $user);
    }

    public static function calendar(User $user, Site $site, string $handle, bool $scheduling = false): CalendarModel
    {
        $calendar = Calendar::getInstance()->calendars->getCalendarByHandle($handle);
        if (!$calendar || $calendar->getIsScheduling() !== $scheduling || !self::canViewCalendar($user, $site, $calendar)) {
            throw new ToolCallException('Calendar is unavailable for this site and account. Use calendar.calendars.list.');
        }

        return $calendar;
    }

    public static function requireAllSites(User $user, CalendarModel $calendar): void
    {
        $editableIds = array_map(static fn (Site $site) => $site->id, self::sites($user, true));
        if (array_diff(array_keys($calendar->getSiteSettings()), $editableIds)) {
            throw new ToolCallException('Saving events requires edit access to every site configured for the calendar.');
        }
    }
}
