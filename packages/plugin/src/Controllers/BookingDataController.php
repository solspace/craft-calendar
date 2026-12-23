<?php

namespace Solspace\Calendar\Controllers;

use craft\elements\User;
use craft\helpers\UrlHelper;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Scheduling\BookingData;
use Solspace\Calendar\Models\CalendarModel;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

class BookingDataController extends BaseController
{
    public function actionIndex(): Response
    {
        $user = $this->staff();
        $calendars = array_filter(Calendar::getInstance()->calendars->getAllCalendars(), static fn (CalendarModel $calendar) => BookingData::canAccess($user, $calendar));

        return $this->screen([
            'calendarOptions' => array_values(array_map(static fn (CalendarModel $calendar): array => ['label' => $calendar->name, 'value' => $calendar->id], $calendars)),
        ]);
    }

    public function actionReview(): Response
    {
        [$resource, $email, $user] = $this->subject();
        $selection = BookingData::selection($resource->id, $email);

        return $this->screen([
            'resource' => $resource,
            'email' => $email,
            'bookingCount' => \count($selection['bookings']),
            'spamCount' => \count($selection['quarantine']),
            'snapshot' => BookingData::snapshot($selection),
            'canErase' => BookingData::canAccess($user, $resource, erase: true),
        ]);
    }

    public function actionExport(): Response
    {
        [$resource, $email] = $this->subject();
        $response = \Craft::$app->getResponse();
        $response->setNoCacheHeaders();

        return $response->sendContentAsFile(
            json_encode(BookingData::export($resource, $email), \JSON_PRETTY_PRINT | \JSON_INVALID_UTF8_SUBSTITUTE | \JSON_THROW_ON_ERROR),
            'calendar-booking-data.json',
            ['mimeType' => 'application/json'],
        );
    }

    public function actionErase(): Response
    {
        [$resource, $email] = $this->subject(erase: true);
        $snapshot = $this->request->getBodyParam('snapshot');
        if ('1' !== $this->request->getBodyParam('confirmErase') || !\is_string($snapshot) || !preg_match('/^[a-f0-9]{64}$/D', $snapshot)) {
            throw new BadRequestHttpException();
        }

        BookingData::erase($resource, $email, $snapshot);
        \Craft::$app->getSession()->setNotice(Calendar::t('The reviewed booking data was permanently erased.'));

        return $this->redirect(UrlHelper::cpUrl('calendar/bookings/privacy'), 303);
    }

    private function staff(): User
    {
        $this->requireCpRequest();
        $user = \Craft::$app->getUser()->getIdentity();
        if (!$user instanceof User || !BookingData::canUse($user)) {
            throw new ForbiddenHttpException();
        }

        return $user;
    }

    private function subject(bool $erase = false): array
    {
        $user = $this->staff();
        $this->requirePostRequest();
        $id = filter_var($this->request->getBodyParam('calendarId'), \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $email = $this->request->getBodyParam('email');
        if (false === $id || !\is_string($email) || \strlen($email) > 255 || !filter_var(trim($email), \FILTER_VALIDATE_EMAIL)) {
            throw new BadRequestHttpException(Calendar::t('Choose a booking calendar and enter a valid email address.'));
        }
        $resource = Calendar::getInstance()->calendars->getCalendarById($id);
        if (!$resource || !BookingData::canAccess($user, $resource, $erase)) {
            throw new ForbiddenHttpException();
        }

        return [$resource, mb_strtolower(trim($email)), $user];
    }

    private function screen(array $variables): Response
    {
        \Craft::$app->getResponse()->setNoCacheHeaders();

        return $this->renderTemplate('calendar/bookings/privacy', $variables);
    }
}
