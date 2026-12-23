<?php

namespace Solspace\Calendar\Controllers;

use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Scheduling\BookingEmailWebhook;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class BookingEmailDeliveryController extends BaseController
{
    public $enableCsrfValidation = false;
    protected array|bool|int $allowAnonymous = ['sendgrid', 'postmark', 'mailgun'];

    public function actionSendgrid(): Response
    {
        [$key, $body] = $this->webhook('sendgrid');
        $headers = $this->request->getHeaders();
        if (!BookingEmailWebhook::verifySendgrid(
            $key,
            (string) $headers->get('X-Twilio-Email-Event-Webhook-Timestamp', ''),
            (string) $headers->get('X-Twilio-Email-Event-Webhook-Signature', ''),
            $body,
        )) {
            throw new ForbiddenHttpException();
        }

        $events = $this->decode($body, list: true);
        foreach ($events as $event) {
            if (\is_array($event)) {
                BookingEmailWebhook::recordSendgrid($event);
            }
        }

        $response = \Craft::$app->getResponse();
        $response->setStatusCode(204);

        return $response;
    }

    public function actionPostmark(): Response
    {
        [$token, $body] = $this->webhook('postmark');
        if (!hash_equals($token, (string) $this->request->getHeaders()->get('X-Calendar-Webhook-Token', ''))) {
            throw new ForbiddenHttpException();
        }

        BookingEmailWebhook::recordPostmark($this->decode($body));

        return $this->asJson(['accepted' => true]);
    }

    public function actionMailgun(): Response
    {
        [$key, $body] = $this->webhook('mailgun');
        $payload = $this->decode($body);
        $signature = $payload['signature'] ?? null;
        $event = $payload['event-data'] ?? null;
        $token = \is_array($signature) ? BookingEmailWebhook::verifyMailgun($key, $signature, time()) : null;
        if (null === $token) {
            throw new ForbiddenHttpException();
        }
        if (!\is_array($event)) {
            throw new BadRequestHttpException();
        }

        BookingEmailWebhook::recordMailgun($event, $token);

        return $this->asJson(['accepted' => true]);
    }

    private function webhook(string $provider): array
    {
        $this->requireSiteRequest();
        $this->requirePostRequest();
        Calendar::getInstance()->requirePro();
        $credential = BookingEmailWebhook::credential($provider);
        if (null === $credential) {
            throw new NotFoundHttpException();
        }

        $body = $this->request->getRawBody();
        if (\strlen($body) > 5 * 1024 * 1024) {
            throw new HttpException(413);
        }

        return [$credential, $body];
    }

    private function decode(string $body, bool $list = false): array
    {
        $payload = json_decode($body, true);
        if (!\is_array($payload) || array_is_list($payload) !== $list) {
            throw new BadRequestHttpException();
        }

        return $payload;
    }
}
