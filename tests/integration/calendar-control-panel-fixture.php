<?php

use craft\elements\User;
use craft\enums\CmsEdition;
use craft\fieldlayoutelements\TitleField;
use craft\helpers\StringHelper;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use craft\models\Site;
use craft\models\UserGroup;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\CalendarSiteSettingsModel;

$basePath = realpath($argv[1] ?? '');
if (!$basePath || !is_file($basePath.'/vendor/autoload.php') || getenv('CRAFT_ENVIRONMENT') !== 'test') {
    throw new RuntimeException('Use a disposable Craft project with CRAFT_ENVIRONMENT=test.');
}

\define('CRAFT_BASE_PATH', $basePath);
\define('CRAFT_VENDOR_PATH', $basePath.'/vendor');

require CRAFT_VENDOR_PATH.'/autoload.php';
$app = require CRAFT_VENDOR_PATH.'/craftcms/cms/bootstrap/console.php';
if (!$app->getIsInstalled() || !Calendar::getInstance() || \count($app->getSites()->getAllSites()) !== 1) {
    throw new RuntimeException('Start with a fresh single-site Craft installation with Calendar installed.');
}

$app->requireEdition(CmsEdition::Pro);
$plugin = Calendar::getInstance();
$settings = $plugin->getSettings();
$settings->authoredEventEditOnly = true;
if (!$app->getPlugins()->savePluginSettings($plugin, $settings->getAttributes())) {
    throw new RuntimeException('Could not enable the ownership restriction.');
}

$check = static function (bool $ok, object $model): void {
    if (!$ok) {
        throw new RuntimeException(json_encode($model->getErrors(), \JSON_THROW_ON_ERROR));
    }
};

$primary = $app->getSites()->getPrimarySite();
$other = new Site(['groupId' => $primary->groupId, 'handle' => 'restricted', 'name' => 'Restricted site', 'language' => 'en-US']);
$check($app->getSites()->saveSite($other), $other);

$makeCalendar = static function (string $handle, string $name, bool $shared = true) use ($plugin, $primary, $other, $check): CalendarModel {
    $calendar = CalendarModel::create();
    $calendar->name = $name;
    $calendar->handle = $handle;
    $layout = new FieldLayout(['type' => Event::class, 'uid' => StringHelper::UUID()]);
    $tab = new FieldLayoutTab(['name' => 'Content', 'uid' => StringHelper::UUID()]);
    $tab->setLayout($layout);
    $tab->setElements([new TitleField(['uid' => StringHelper::UUID()])]);
    $layout->setTabs([$tab]);
    $calendar->setFieldLayout($layout);
    $calendar->setSiteSettings(array_map(
        static fn (Site $site) => new CalendarSiteSettingsModel(['uid' => StringHelper::UUID(), 'siteId' => $site->id, 'enabledByDefault' => true]),
        $shared ? [$primary, $other] : [$primary],
    ));
    $check($plugin->calendars->saveCalendar($calendar), $calendar);

    return $calendar;
};

$managed = $makeCalendar('managed', 'Calendar A', false);
$readOnly = $makeCalendar('readOnly', 'Calendar B');
$hidden = $makeCalendar('hidden', 'Calendar C');
$shared = $makeCalendar('shared', 'Calendar D');
$plugin->calendars->clearCaches();
$group = new UserGroup(['name' => 'Calendar staff', 'handle' => 'calendarStaff']);
$check($app->getUserGroups()->saveGroup($group), $group);
$password = bin2hex(random_bytes(18));
$staff = new User(['username' => 'calendar-staff', 'email' => 'calendar-staff@example.test', 'newPassword' => $password, 'active' => true]);
$check($app->getElements()->saveElement($staff), $staff);
$permissions = $app->getUserPermissions();
$permissions->reset();
$manageGrant = Calendar::PERMISSION_EVENTS_MANAGE_INDIVIDUAL.':'.$managed->uid;
$readGrant = Calendar::PERMISSION_EVENTS_READ_INDIVIDUAL.':'.$readOnly->uid;
if (!$app->getUsers()->assignUserToGroups($staff->id, [$group->id])
    || !$permissions->saveGroupPermissions($group->id, [
        'accessCp', 'accessPlugin-calendar', 'editSite:'.$primary->uid,
        Calendar::PERMISSION_EVENTS_ACCESS, Calendar::PERMISSION_EVENTS_MANAGE_INDIVIDUAL, $manageGrant,
        Calendar::PERMISSION_EVENTS_MANAGE_INDIVIDUAL.':'.$shared->uid,
        Calendar::PERMISSION_CALENDARS_ACCESS, Calendar::PERMISSION_EDIT_CALENDARS_INDIVIDUAL,
        Calendar::PERMISSION_EDIT_CALENDARS_INDIVIDUAL.':'.$managed->uid,
    ])
    || !$permissions->saveUserPermissions($staff->id, [Calendar::PERMISSION_EVENTS_READ_INDIVIDUAL, $readGrant])
    || !$staff->can($manageGrant)
    || !$staff->can($readGrant)
) {
    throw new RuntimeException('Could not assign the test grants.');
}

$admin = User::find()->admin()->one();
$makeEvent = static function (CalendarModel $calendar, User $author, string $slug) use ($app, $primary, $check): int {
    $event = new Event([
        'calendarId' => $calendar->id, 'siteId' => $primary->id, 'authorId' => $author->id,
        'title' => $slug, 'slug' => $slug, 'enabled' => true,
        'startDate' => '2030-05-01 12:00:00', 'endDate' => '2030-05-01 13:00:00',
    ]);
    $check($app->getElements()->saveElement($event), $event);

    return $event->id;
};

$fixture = [
    'username' => $staff->username, 'password' => $password, 'userId' => $staff->id,
    'site' => $primary->handle, 'siteId' => $primary->id,
    'otherSite' => $other->handle, 'otherSiteId' => $other->id,
    'calendarIds' => [$managed->id, $readOnly->id, $hidden->id, $shared->id],
    'ownEvent' => $makeEvent($managed, $staff, 'staff-event'),
    'otherAuthorEvent' => $makeEvent($managed, $admin, 'colleague-event'),
    'readOnlyEvent' => $makeEvent($readOnly, $staff, 'read-only-event'),
    'hiddenEvent' => $makeEvent($hidden, $admin, 'hidden-event'),
    'sharedEvent' => $makeEvent($shared, $staff, 'shared-event'),
];
$app->getProjectConfig()->regenerateExternalConfig();
echo json_encode($fixture, \JSON_THROW_ON_ERROR);
