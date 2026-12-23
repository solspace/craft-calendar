<?php

use craft\helpers\UrlHelper;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Helpers\PermissionHelper;

$subnav = [];
$plugin = Calendar::getInstance();
$settings = $plugin->settings->getSettingsModel();
$isPro = $plugin->isPro();

if ($settings->isCpFeatureEnabled('events', $isPro) && PermissionHelper::canAccessEvents()) {
    $subnav['overview'] = [
        'label' => Calendar::t('Events'),
        // Craft checks both the selected subnav key and the URL. Dated views share the Calendar prefix.
        'url' => 'calendar',
        'linkAttributes' => ['href' => UrlHelper::cpUrl('calendar/overview')],
    ];

    $subnav['events'] = [
        'label' => Calendar::t('Event List'),
        'url' => 'calendar/events',
    ];
}

if ($settings->isCpFeatureEnabled('bookings', $isPro) && $plugin->bookings->getManageableCalendars()) {
    $subnav['bookings'] = [
        'label' => $settings->getBookingLabel(),
        // Craft matches the subnav URL against the current path to determine selection.
        'url' => 'calendar/bookings',
        'linkAttributes' => ['href' => UrlHelper::cpUrl($settings->getBookingDefaultPath())],
    ];
}

$isAllowAdminChanges = true;
if (version_compare(Craft::$app->getVersion(), '3.1', '>=')) {
    $isAllowAdminChanges = Craft::$app->getConfig()->getGeneral()->allowAdminChanges;
}

if (PermissionHelper::canAccessCalendars() && $isAllowAdminChanges) {
    $subnav['calendars'] = [
        'label' => Calendar::t('Calendars'),
        'url' => 'calendar/calendars',
    ];
}

if (PermissionHelper::checkPermission(Calendar::PERMISSION_SETTINGS) && $isAllowAdminChanges) {
    $subnav['settings'] = [
        'label' => Calendar::t('Settings'),
        'url' => 'calendar/settings',
    ];
}

if (PermissionHelper::checkPermission(Calendar::PERMISSION_SETTINGS) && !$isAllowAdminChanges) {
    $subnav['settings'] = [
        'label' => Calendar::t('Diagnostics'),
        'url' => 'calendar/settings/diagnostics',
    ];
}

return $subnav;
