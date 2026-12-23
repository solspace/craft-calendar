<?php

namespace Solspace\Calendar\Controllers;

use craft\web\Controller;
use craft\web\Response;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Resources\Bundles\ActionConfirmationBundle;
use Solspace\Calendar\Services\CalendarSitesService;
use Solspace\Calendar\Services\CalendarsService;
use Solspace\Calendar\Services\EventsService;
use Solspace\Calendar\Services\ExceptionsService;
use Solspace\Calendar\Services\SettingsService;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;

class BaseController extends Controller
{
    protected function asCalendarSlideout(?callable $prepare = null, ?string $description = null, ?string $dirtySelector = null): Response
    {
        return $this->asCpScreen()->prepareScreen(static function (Response $response, string $containerId) use ($prepare, $description, $dirtySelector): void {
            if ($prepare) {
                $prepare($response, $containerId);
            }
            if (!\Craft::$app->getRequest()->getAcceptsJson()) {
                return;
            }

            $view = \Craft::$app->getView();
            $view->registerAssetBundle(ActionConfirmationBundle::class);
            $view->registerJsWithVars(
                static fn (string $id, string $options) => "Craft.Calendar.confirmSlideoutDiscard($(document.getElementById({$id})).data('cpScreen'), {$options});",
                [$containerId, [
                    'title' => \Craft::t('app', 'Discard changes'),
                    'description' => $description ?? Calendar::t('Unsaved changes will be lost.'),
                    'confirmLabel' => Calendar::t('Discard'),
                    'dirtySelector' => $dirtySelector,
                ]],
            );
        });
    }

    protected function getCalendarService(): CalendarsService
    {
        return Calendar::getInstance()->calendars;
    }

    protected function getCalendarSitesService(): CalendarSitesService
    {
        return Calendar::getInstance()->calendarSites;
    }

    protected function getEventsService(): EventsService
    {
        return Calendar::getInstance()->events;
    }

    protected function getExceptionsService(): ExceptionsService
    {
        return Calendar::getInstance()->exceptions;
    }

    protected function getSettingsService(): SettingsService
    {
        return Calendar::getInstance()->settings;
    }

    protected function resolveEventSiteId(mixed $siteId, bool $requireEditable = false): int
    {
        if (!$siteId) {
            $siteId = \Craft::$app->sites->currentSite->id;
        }

        $siteId = filter_var($siteId, \FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if (false === $siteId) {
            throw new BadRequestHttpException(Calendar::t('Site ID is invalid'));
        }

        if (!\Craft::$app->sites->getSiteById($siteId)) {
            throw new BadRequestHttpException(Calendar::t(
                'Site with ID "{id}" could not be found',
                ['id' => $siteId],
            ));
        }

        if (($requireEditable || \Craft::$app->getRequest()->getIsCpRequest())
            && \Craft::$app->getIsMultiSite()
            && !\in_array($siteId, \Craft::$app->getSites()->getEditableSiteIds(), true)
        ) {
            throw new ForbiddenHttpException(Calendar::t('User not authorized to edit content for this site.'));
        }

        return $siteId;
    }

    protected function resolveEventSubmissionSiteId(mixed $siteId): int
    {
        $siteId = $this->resolveEventSiteId($siteId);
        if (!\Craft::$app->getRequest()->getIsCpRequest() && $siteId !== \Craft::$app->getSites()->getCurrentSite()->id) {
            throw new ForbiddenHttpException(Calendar::t('User not authorized to edit content for this site.'));
        }

        return $siteId;
    }

    protected function resolveEventCalendar(mixed $calendarId, int $siteId): CalendarModel
    {
        if (!$calendarId) {
            $calendars = \Craft::$app->getRequest()->getIsCpRequest()
                ? $this->getCalendarService()->getEventEditorCalendars()
                : $this->getCalendarService()->getAllAllowedCalendars();
            foreach ($calendars as $calendar) {
                if ($calendar->getSiteSettingsForSite($siteId)) {
                    return $calendar;
                }
            }

            throw new BadRequestHttpException(Calendar::t('No calendars are available for the selected site'));
        }

        $calendarId = filter_var($calendarId, \FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if (false === $calendarId) {
            throw new BadRequestHttpException(Calendar::t('Calendar ID is invalid'));
        }

        $calendar = $this->getCalendarService()->getCalendarById($calendarId);
        if (!$calendar) {
            throw new BadRequestHttpException(Calendar::t(
                'Calendar with ID "{id}" could not be found',
                ['id' => $calendarId],
            ));
        }

        if ($calendar->getIsScheduling()) {
            throw new BadRequestHttpException(Calendar::t('Use Bookings to manage booking calendars.'));
        }

        if (!$calendar->getSiteSettingsForSite($siteId)) {
            throw new BadRequestHttpException(Calendar::t(
                'Calendar "{calendar}" does not support the selected site',
                ['calendar' => $calendar->name],
            ));
        }

        return $calendar;
    }
}
