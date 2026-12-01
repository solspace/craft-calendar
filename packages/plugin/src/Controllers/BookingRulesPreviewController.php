<?php

namespace Solspace\Calendar\Controllers;

use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Scheduling\BookingRulesPreview;
use Solspace\Calendar\Models\SchedulingSettings;
use yii\web\Response;

class BookingRulesPreviewController extends BaseController
{
    public function actionIndex(): Response
    {
        $this->requireCpRequest();
        $this->requireLogin();
        $this->requirePostRequest();
        Calendar::getInstance()->requirePro();

        $request = \Craft::$app->getRequest();
        $timezoneError = Calendar::t('Select a valid Booking Timezone to see the preview.');
        $timezone = $request->getBodyParam('timezone', \Craft::$app->getTimeZone());
        if (!\is_string($timezone)) {
            return $this->asJson(['error' => $timezoneError]);
        }
        $rules = new SchedulingSettings([
            'timezone' => $timezone,
            'allowOverlap' => (bool) $request->getBodyParam('allowOverlap'),
        ]);
        foreach (array_keys(SchedulingSettings::BOOKING_RULE_LIMITS) as $key) {
            if ('buffer' === $key && $rules->allowOverlap) {
                continue;
            }
            $value = filter_var($request->getBodyParam($key), \FILTER_VALIDATE_INT);
            if (false === $value) {
                return $this->asJson(['invalidRule' => $key]);
            }
            $rules->{$key} = $value;
        }

        if (!$rules->validate()) {
            $key = array_key_first($rules->getFirstErrors());
            if (isset(SchedulingSettings::BOOKING_RULE_LIMITS[$key])) {
                return $this->asJson(['invalidRule' => $key]);
            }

            return $this->asJson(['error' => 'timezone' === $key ? $timezoneError : $rules->getFirstError($key)]);
        }

        return $this->asJson(BookingRulesPreview::build($rules, new \DateTimeImmutable()));
    }
}
