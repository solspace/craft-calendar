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
        return $this->screen($this->lookupVariables($this->accessibleCalendars($this->staff())));
    }

    public function actionLookup(): Response
    {
        $user = $this->staff();
        $this->requirePostRequest();
        $email = $this->customerEmail();
        $filter = $this->request->getBodyParam('calendarId');
        $calendars = $this->accessibleCalendars($user);
        $calendarIds = array_keys($calendars);

        if ('all' !== $filter) {
            $id = filter_var($filter, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (false === $id) {
                throw new BadRequestHttpException(Calendar::t('Choose a booking calendar and enter a valid email address.'));
            }
            if (!isset($calendars[$id])) {
                throw new ForbiddenHttpException();
            }
            $calendarIds = [$id];
        }

        $counts = BookingData::lookup($calendarIds, $email);
        $matches = [];
        foreach ($calendars as $id => $calendar) {
            if (isset($counts[$id])) {
                $matches[] = $this->calendarOption($calendar) + $counts[$id];
            }
        }

        return $this->screen($this->lookupVariables($calendars) + [
            'email' => $email,
            'calendarFilter' => $filter,
            'matches' => $matches,
        ]);
    }

    public function actionReview(): Response
    {
        [$resource, $email, $user] = $this->subject();
        $selection = BookingData::selection($resource->id, $email);

        return $this->screen([
            'resource' => $resource,
            'color' => $this->calendarOption($resource)['color'] ?? null,
            'email' => $email,
            'bookingCount' => \count($selection['bookings']),
            'spamCount' => \count($selection['quarantine']),
            'snapshot' => BookingData::snapshot($selection),
            'canErase' => BookingData::canAccess($user, $resource, erase: true),
            'lookupFilter' => match ($this->request->getBodyParam('lookupFilter')) {
                'all' => 'all',
                (string) $resource->id => $resource->id,
                default => null,
            },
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
        if (false === $id) {
            throw new BadRequestHttpException(Calendar::t('Choose a booking calendar and enter a valid email address.'));
        }
        $email = $this->customerEmail();
        $resource = Calendar::getInstance()->calendars->getCalendarById($id);
        if (!$resource || !BookingData::canAccess($user, $resource, $erase)) {
            throw new ForbiddenHttpException();
        }

        return [$resource, $email, $user];
    }

    private function customerEmail(): string
    {
        $email = $this->request->getBodyParam('email');
        if (!\is_string($email) || \strlen($email) > 255 || !filter_var(trim($email), \FILTER_VALIDATE_EMAIL)) {
            throw new BadRequestHttpException(Calendar::t('Choose a booking calendar and enter a valid email address.'));
        }

        return mb_strtolower(trim($email));
    }

    private function accessibleCalendars(User $user): array
    {
        return array_filter(Calendar::getInstance()->calendars->getAllCalendars(), static fn (CalendarModel $calendar) => BookingData::canAccess($user, $calendar));
    }

    private function lookupVariables(array $calendars): array
    {
        return ['calendarOptions' => array_values(array_map($this->calendarOption(...), $calendars))];
    }

    private function calendarOption(CalendarModel $calendar): array
    {
        $option = ['label' => $calendar->name, 'value' => $calendar->id];
        if ($calendar->color && preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/iD', $calendar->color)) {
            $option['color'] = $calendar->color;
        }

        return $option;
    }

    private function screen(array $variables): Response
    {
        \Craft::$app->getResponse()->setNoCacheHeaders();

        return $this->renderTemplate('calendar/bookings/privacy', $variables);
    }
}
