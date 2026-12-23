<?php

namespace Solspace\Calendar\Bundles\GraphQL;

use craft\elements\User;
use craft\helpers\Gql;
use GraphQL\Error\UserError;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Models\CalendarModel;

final class BookingPermissions
{
    private const CATEGORY = 'Bookings';
    private const DETAILS = 'BookingDetails';

    public static function components(?CalendarModel $resource = null): array
    {
        $uid = $resource?->uid ?? 'all';
        $name = $resource?->name;
        $read = $write = [];
        $permissions = [
            'read' => [Calendar::t('View Bookings'), ['view']],
            'details' => [Calendar::t('View Booking Customer Details'), ['view']],
            'create' => [Calendar::t('Create Bookings'), ['create']],
            'save' => [Calendar::t('Update Bookings'), ['edit', 'status', 'reschedule']],
            'delete' => [Calendar::t('Delete Bookings'), ['delete']],
            'restore' => [Calendar::t('Restore Bookings'), ['restore']],
        ];
        foreach ($permissions as $action => [$label, $staffActions]) {
            $component = self::component($uid, $action).':'.self::scopeAction($action);
            $config = ['label' => $name === null ? $label : $label.' ('.$name.')'];
            // Authenticated user schemas use the resource-specific control panel permissions.
            if ($resource) {
                $config['authenticated'] = static fn (User $user): bool => self::userCan($user, $resource, $staffActions);
            }
            if (\in_array($action, ['read', 'details'], true)) {
                $read[$component] = $config;
            } else {
                $write[$component] = $config;
            }
        }

        return [$read, $write];
    }

    public static function exposes(string $action): bool
    {
        if (!self::privateSchema()) {
            return false;
        }

        foreach (Calendar::getInstance()->calendars->getAllCalendars() as $resource) {
            if ($resource->getIsScheduling() && self::allows($resource, $action)) {
                return true;
            }
        }

        return false;
    }

    public static function resource(string $handle, int $siteId, string $action = 'read'): CalendarModel
    {
        $resource = Calendar::getInstance()->calendars->getCalendarByHandle($handle);
        $allowedSites = array_column(Gql::getAllowedSites(), 'id');
        if (!$resource?->getIsScheduling() || !self::privateSchema() || !\in_array($siteId, $allowedSites, true) || !$resource->getSiteSettingsForSite($siteId) || !self::allows($resource, $action)) {
            throw new UserError('Booking resource is unavailable for this site and schema.');
        }

        // A booking change affects availability across every site sharing the resource.
        if ('read' !== $action && array_diff(array_keys($resource->getSiteSettings()), $allowedSites)) {
            throw new UserError('The schema must have access to every site configured for the booking resource.');
        }

        return $resource;
    }

    public static function details(CalendarModel $resource, ?int $customerSiteId): bool
    {
        if (!self::privateSchema() || !self::allows($resource, 'details')) {
            return false;
        }

        $allowedSites = array_column(Gql::getAllowedSites(), 'id');

        // Older bookings have no recorded customer site.
        return $customerSiteId === null
            ? !array_diff(array_keys($resource->getSiteSettings()), $allowedSites)
            : \in_array($customerSiteId, $allowedSites, true);
    }

    private static function privateSchema(): bool
    {
        return Calendar::getInstance()->isPro() && !\Craft::$app->getGql()->getActiveSchema()->isPublic;
    }

    private static function allows(CalendarModel $resource, string $action): bool
    {
        $verb = self::scopeAction($action);
        $scoped = Gql::canSchema(self::component('all', $action), $verb)
            || Gql::canSchema(self::component($resource->uid, $action), $verb);
        if (!$scoped || ('read' !== $action && !self::allows($resource, 'read'))) {
            return false;
        }

        $user = Gql::getSchemaUser();
        if (!$user) {
            return true;
        }
        $staffActions = match ($action) {
            'read', 'details' => ['view'],
            'save' => ['edit', 'status', 'reschedule'],
            default => [$action],
        };

        return self::userCan($user, $resource, $staffActions);
    }

    private static function userCan(User $user, CalendarModel $resource, array $actions): bool
    {
        if (!$user->can('accessCp') || !$user->can('accessPlugin-calendar')) {
            return false;
        }
        foreach ($actions as $action) {
            if (Calendar::getInstance()->bookings->can($resource, $action, $user)) {
                return true;
            }
        }

        return false;
    }

    private static function component(string $uid, string $action): string
    {
        return ('details' === $action ? self::DETAILS : self::CATEGORY).'.'.$uid;
    }

    private static function scopeAction(string $action): string
    {
        return 'details' === $action ? 'read' : $action;
    }
}
