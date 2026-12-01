<?php

namespace Solspace\Calendar\Controllers;

use craft\base\Element;
use craft\errors\SiteNotFoundException;
use craft\helpers\UrlHelper;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Helpers\PermissionHelper;
use Solspace\Calendar\Resources\Bundles\EventIndexBundle;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\Response;
use yii\web\ServerErrorHttpException;

class EventsController extends BaseController
{
    public const EVENT_FIELD_NAME = 'calendarEvent';
    public const EVENT_PREVIEW_EVENT = 'previewEvent';

    protected array|bool|int $allowAnonymous = ['save-event', 'view-shared-event'];

    public function actionEventsIndex(): Response
    {
        if (!PermissionHelper::canAccessEvents()) {
            throw new ForbiddenHttpException(Calendar::t('User is not permitted to perform this action'));
        }

        \Craft::$app->view->registerAssetBundle(EventIndexBundle::class);

        $isCraft5 = version_compare(\Craft::$app->getVersion(), '5.0.0', '>=');

        $crumbs = [
            [
                'label' => Calendar::t(Calendar::getInstance()->name),
                'url' => UrlHelper::cpUrl('calendar'),
            ],
            [
                'label' => Calendar::t('Event List'),
                'url' => UrlHelper::cpUrl('calendar/events'),
                'current' => true,
            ],
        ];

        $plugin = Calendar::getInstance();
        $creatableCalendars = $plugin->calendars->getEventEditorCalendars();

        return $this->renderTemplate(
            'calendar/events',
            [
                'isCraft5' => $isCraft5,
                'crumbs' => $crumbs,
                'creatableCalendars' => $creatableCalendars,
                'elementType' => Event::class,
                'isSolspaceAiConnected' => $plugin->isPro() && $plugin->solspaceAi->isConnected(),
                'eventsAiCalendars' => array_values(array_map(
                    static fn ($calendar) => [
                        'id' => (int) $calendar->id,
                        'handle' => (string) $calendar->handle,
                    ],
                    $creatableCalendars
                )),
            ]
        );
    }

    /**
     * @throws HttpException
     * @throws SiteNotFoundException
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function actionCreateEvent(?string $handle = null): Response
    {
        $this->requireCpRequest();
        $request = \Craft::$app->getRequest();
        $siteId = (int) $request->getParam('siteId');
        $siteHandle = (string) $request->getParam('site');

        $site = $siteId ? \Craft::$app->sites->getSiteById($siteId) : null;
        if (!$site && $siteHandle) {
            $site = \Craft::$app->sites->getSiteByHandle($siteHandle);
        }

        $site ??= \Craft::$app->sites->currentSite;
        $this->resolveEventSiteId($site->id);

        if ($handle) {
            $calendar = $this->getCalendarService()->getCalendarByHandle($handle);
            if (!$calendar) {
                throw new HttpException(
                    404,
                    Calendar::t('Calendar with a handle "{handle}" could not be found', ['handle' => $handle])
                );
            }
            $calendar = $this->resolveEventCalendar($calendar->id, $site->id);
        } else {
            $calendar = $this->resolveEventCalendar(null, $site->id);
        }

        $this->getEventsService()->requireEventCreatePermissions($calendar);

        $event = Event::create($site->id, $calendar->id);
        $event->setScenario(Element::SCENARIO_ESSENTIALS);
        $success = \Craft::$app->getDrafts()->saveElementAsDraft(
            $event,
            \Craft::$app->getUser()->getIdentity()->id,
            markAsSaved: false
        );

        if (!$success) {
            throw new ServerErrorHttpException(Calendar::t('Couldn’t create event.'));
        }

        $editUrl = $event->getCpEditUrl();

        return $this->redirect(UrlHelper::urlWithParams($editUrl, ['fresh' => 1]));
    }
}
