<?php

namespace Solspace\Calendar\Controllers;

use Carbon\Carbon;
use craft\helpers\Cp;
use craft\helpers\UrlHelper;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Helpers\DateFormatHelper;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Library\Helpers\PermissionHelper;
use Solspace\Calendar\Library\Helpers\SitesHelper;
use Solspace\Calendar\Resources\Bundles\OverviewBundle;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

class OverviewController extends BaseController
{
    private bool $isCraft5 = true;

    public function init(): void
    {
        $this->isCraft5 = version_compare(\Craft::$app->getVersion(), '5.0.0', '>=');

        parent::init();
    }

    public function actionIndex(?string $year = null, ?string $month = null, ?string $day = null): Response
    {
        if (!PermissionHelper::canAccessEvents()) {
            throw new ForbiddenHttpException(Calendar::t('User is not permitted to perform this action'));
        }

        $site = SitesHelper::getCurrentCpSite();
        $sites = SitesHelper::getEditableSites();

        $crumbs = [];

        if ($this->isCraft5 && $site && \Craft::$app->getIsMultiSite()) {
            $crumbs[] = [
                'id' => 'site-crumb',
                'icon' => Cp::earthIcon(),
                'label' => \Craft::t('site', $site->name),
                'menu' => [
                    'label' => \Craft::t('site', 'Select site'),
                    'items' => Cp::siteMenuItems($sites, $site),
                ],
            ];
        }

        $crumbs[] = [
            'label' => Calendar::t(Calendar::getInstance()->name),
            'url' => UrlHelper::cpUrl('calendar'),
        ];

        $crumbs[] = [
            'label' => Calendar::t('Events'),
            'url' => UrlHelper::cpUrl('calendar/overview'),
            'current' => true,
        ];

        $enabledSiteIds = Calendar::getInstance()->calendarSites->getAllEnabledSiteIds();

        $currentSiteId = $site?->id;

        $language = str_replace('_', '-', strtolower(\Craft::$app->language));

        $selectableSiteIds = [];
        foreach ($sites as $editableSite) {
            if (\in_array($editableSite->id, $enabledSiteIds)) {
                $selectableSiteIds[] = $editableSite->id;
            }
        }

        $selectedSiteId = $currentSiteId;
        if (!empty($selectableSiteIds) && !\in_array($currentSiteId, $selectableSiteIds)) {
            $selectedSiteId = reset($selectableSiteIds);
        }

        $currentDay = Carbon::createFromDate($year, $month, $day, DateHelper::UTC);

        $calendarOptions = $this->getCalendarService()->getAllAllowedCalendarTitles($selectedSiteId);
        $calendarColors = [];
        $calendarHandles = [];
        $calendarAllowRepeating = [];
        $quickCreateFields = [];
        $quickCreateRequiredFields = [];
        foreach ($this->getCalendarService()->getAllAllowedCalendars() as $calendar) {
            if (isset($calendarOptions[$calendar->id])) {
                $calendarColors[$calendar->id] = $calendar->color;
                $calendarHandles[$calendar->id] = $calendar->handle;
                $calendarAllowRepeating[$calendar->id] = Calendar::getInstance()->isPro() && (bool) $calendar->allowRepeatingEvents;
            }
        }
        $creatableCalendars = array_intersect_key($this->getCalendarService()->getEventEditorCalendars(), $calendarOptions);
        foreach ($creatableCalendars as $calendar) {
            $quickCreateFields[$calendar->id] = $calendar->getQuickCreateFieldHandles();
            $quickCreateRequiredFields[$calendar->id] = $calendar->getQuickCreateRequiredFields();
        }

        $actionIcons = ['clone-dashed', 'pencil', 'calendar-pen', 'ban', 'rotate-left', 'trash'];
        $configuration = [
            'calendars' => array_intersect_key($calendarOptions, $creatableCalendars),
            'calendarColors' => $calendarColors,
            'calendarHandles' => $calendarHandles,
            'calendarAllowRepeating' => $calendarAllowRepeating,
            'quickCreateFields' => $quickCreateFields,
            'quickCreateRequiredFields' => $quickCreateRequiredFields,
            'eventActionIcons' => array_combine(
                $actionIcons,
                array_map(static fn (string $icon) => Cp::iconSvg($icon), $actionIcons),
            ),
            'formats' => DateFormatHelper::toConfig(),
            'timezone' => \Craft::$app->getTimeZone() ?: 'UTC',
            'language' => $language,
            'currentDay' => $currentDay->toDateString(),
            'defaultCalendarView' => $this->getSettingsService()->getSettingsModel()->getDefaultCalendarView(),
            'enabledCalendarViews' => $this->getSettingsService()->getSettingsModel()->getEnabledCalendarViews(),
            'currentSiteId' => $selectedSiteId,
            'canEditEvents' => [] !== $creatableCalendars,
            'isMultiSite' => \Craft::$app->getIsMultiSite(),
            'isQuickCreateEnabled' => $this->getSettingsService()->isQuickCreateEnabled(),
            'isDragAndDropEnabled' => $this->getSettingsService()->isDragAndDropEnabled(),
            'isSolspaceAiConnected' => Calendar::getInstance()->isPro()
                && Calendar::getInstance()->solspaceAi->isConnected(),
            'weekStartDay' => $this->getSettingsService()->getFirstDayOfWeek(),
            'showOverlapWarnings' => $this->getSettingsService()->showOverlapWarnings(),
            'overlapThreshold' => $this->getSettingsService()->getOverlapThreshold(),
            'timeInterval' => $this->getSettingsService()->getTimeInterval(),
            'eventDuration' => $this->getSettingsService()->getEventDuration(),
            'allDayDefault' => $this->getSettingsService()->isAllDayDefault(),
        ];

        $this->view->registerAssetBundle(OverviewBundle::class);

        return $this->renderTemplate('calendar/overview', [
            'isCraft5' => $this->isCraft5,
            'crumbs' => $crumbs,
            'configuration' => $configuration,
            'creatableCalendars' => $creatableCalendars,
        ]);
    }
}
