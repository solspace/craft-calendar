<?php

namespace Solspace\Calendar\Library\Scheduling;

use craft\helpers\UrlHelper;
use craft\models\Site;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\SchedulingSettings;
use yii\web\Response;

final class BookingManagement
{
    private const PURPOSE = 'calendar-booking-management';

    public static function actions(Booking $booking, SchedulingSettings $settings, ?\DateTimeImmutable $now = null): array
    {
        $seconds = $booking->startDate->getTimestamp() - ($now ?? new \DateTimeImmutable())->getTimestamp();
        $open = $seconds > 0 && \in_array($booking->bookingStatus, [Booking::REQUESTED, Booking::CONFIRMED], true);

        return [
            'cancel' => $open && $settings->allowCustomerCancellation && $seconds >= $settings->cancellationNotice * 3600,
            'reschedule' => $open && $settings->active && $settings->allowCustomerRescheduling && $seconds >= $settings->reschedulingNotice * 3600,
        ];
    }

    public static function protectResponse(Response $response): void
    {
        $response->getHeaders()
            ->set('Cache-Control', 'private, no-store')
            ->set('Referrer-Policy', 'no-referrer')
            ->set('X-Robots-Tag', 'noindex, nofollow')
        ;
    }

    public static function urlForBooking(Booking $booking, CalendarModel $calendar): ?string
    {
        if (!$booking->id || !$booking->uid || !$booking->customerEmail || !\in_array(true, self::actions($booking, $calendar->getSchedulingSettings()), true)) {
            return null;
        }
        $siteId = self::customerSite($booking, $calendar)?->id ?? \Craft::$app->getSites()->getCurrentSite()->id;
        $data = json_encode([$booking->id, $booking->uid, $booking->customerEmail, $siteId], \JSON_THROW_ON_ERROR);
        $encrypted = \Craft::$app->getSecurity()->encryptByKey($data, info: self::PURPOSE);
        $token = rtrim(strtr(base64_encode($encrypted), '+/', '-_'), '=');

        return self::url($calendar, $token, $siteId);
    }

    public static function customerSite(Booking $booking, CalendarModel $calendar): ?Site
    {
        if (null === $booking->customerSiteId || !$calendar->getSiteSettingsForSite($booking->customerSiteId)) {
            return null;
        }

        return \Craft::$app->getSites()->getSiteById($booking->customerSiteId, false);
    }

    public static function url(CalendarModel $calendar, string $token, int $siteId): string
    {
        $path = $calendar->getSchedulingSettings()->bookingManagementPath;
        if ($path && preg_match('~^/?[a-z0-9_-]+(?:/[a-z0-9_-]+)*/?$~iD', $path)) {
            return UrlHelper::siteUrl($path, ['bookingKey' => $token], siteId: $siteId);
        }

        return UrlHelper::siteUrl(self::actionPath('manage'), ['bookingKey' => $token], siteId: $siteId);
    }

    public static function actionPath(string $action): string
    {
        return \Craft::$app->getConfig()->getGeneral()->actionTrigger.'/calendar/bookings/'.$action;
    }

    public static function credentials(mixed $token): ?array
    {
        if (!\is_string($token) || \strlen($token) > 1024 || !preg_match('/^[A-Za-z0-9_-]+$/D', $token)) {
            return null;
        }
        $encoded = base64_decode(strtr($token, '-_', '+/'), true);
        $data = $encoded === false ? false : \Craft::$app->getSecurity()->decryptByKey($encoded, info: self::PURPOSE);
        if ($data === false) {
            return null;
        }
        $credentials = json_decode($data, true);

        return \is_array($credentials) && \count($credentials) === 4 ? $credentials : null;
    }

    public static function matches(Booking $booking, array $credentials): bool
    {
        return $booking->uid === $credentials[1] && $booking->customerEmail === $credentials[2];
    }

    public static function snapshot(Booking $booking): string
    {
        return implode('|', [$booking->calendarId, $booking->bookingStatus, $booking->startDate->getTimestamp(), $booking->endDate->getTimestamp()]);
    }
}
