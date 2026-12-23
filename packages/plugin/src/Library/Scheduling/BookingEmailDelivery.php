<?php

namespace Solspace\Calendar\Library\Scheduling;

use craft\db\Query;
use craft\helpers\App;
use craft\helpers\Db;
use craft\mail\Message;
use craft\mail\transportadapters\Smtp;
use craft\mailgun\MailgunAdapter;
use craft\models\MailSettings;
use craftcms\postmark\Adapter as PostmarkAdapter;
use putyourlightson\sendgrid\mail\SendgridAdapter;
use Symfony\Component\Mailer\Header\MetadataHeader;

final class BookingEmailDelivery
{
    public const TABLE = '{{%calendar_booking_email_delivery}}';
    public const ARGUMENT = 'calendar_booking_delivery';

    public static function tag(Message $message, int $bookingId, string $notification, MailSettings $settings): void
    {
        $transport = $settings->transportType ?? '';
        $usesSmtp = is_a($transport, Smtp::class, true);
        $provider = $usesSmtp
            ? match (strtolower((string) App::parseEnv($settings->transportSettings['host'] ?? null))) {
                'smtp.sendgrid.net', 'smtp.eu.sendgrid.net' => 'sendgrid',
                'smtp.postmarkapp.com', 'smtp-broadcasts.postmarkapp.com' => 'postmark',
                'smtp.mailgun.org', 'smtp.eu.mailgun.org' => 'mailgun',
                default => null,
            }
        : match (true) {
            SendgridAdapter::class === $transport || is_a($transport, SendgridAdapter::class, true) => 'sendgrid',
            PostmarkAdapter::class === $transport || is_a($transport, PostmarkAdapter::class, true) => 'postmark',
            MailgunAdapter::class === $transport || is_a($transport, MailgunAdapter::class, true) => 'mailgun',
            default => null,
        };
        if (null === $provider || null === BookingEmailWebhook::credential($provider)) {
            return;
        }

        $email = $message->getSymfonyEmail();
        $headers = $email->getHeaders();
        $recipients = $email->getTo();
        $header = $usesSmtp ? match ($provider) {
            'sendgrid' => 'X-SMTPAPI',
            'postmark' => 'X-PM-Metadata-'.self::ARGUMENT,
            'mailgun' => 'X-Mailgun-Variables',
        } : 'X-Metadata-'.self::ARGUMENT;
        if (1 !== \count($recipients) || $headers->has($header)) {
            return;
        }

        $reference = bin2hex(random_bytes(16));
        Db::insert(self::TABLE, [
            'reference' => $reference,
            'provider' => $provider,
            'bookingId' => $bookingId,
            'notification' => $notification,
            'recipientDigest' => self::recipientDigest($reference, $recipients[0]->getAddress()),
        ], \Craft::$app->getDb());
        if (!$usesSmtp) {
            $headers->add(new MetadataHeader(self::ARGUMENT, $reference));

            return;
        }

        $value = match ($provider) {
            'sendgrid' => json_encode(['unique_args' => [self::ARGUMENT => $reference]], \JSON_THROW_ON_ERROR),
            'mailgun' => json_encode([self::ARGUMENT => $reference], \JSON_THROW_ON_ERROR),
            'postmark' => $reference,
        };
        $headers->addTextHeader($header, $value);
    }

    public static function record(string $provider, mixed $reference, mixed $recipient, ?string $outcome): void
    {
        if (!\in_array($outcome, ['delivered', 'bounced'], true)
            || !\is_string($reference) || !preg_match('/^[a-f0-9]{32}$/D', $reference)
            || !\is_string($recipient) || \strlen($recipient) > 320) {
            return;
        }

        $db = \Craft::$app->getDb();
        $db->transaction(static function () use ($db, $provider, $outcome, $reference, $recipient): void {
            $where = [
                'reference' => $reference,
                'provider' => $provider,
                'recipientDigest' => self::recipientDigest($reference, $recipient),
            ];
            // Keep the delivery flag and Activity entry in the same transaction on webhook retries.
            if (!$db->createCommand()->update(self::TABLE, [$outcome => true], $where + [$outcome => false])->execute()) {
                return;
            }
            $message = (new Query())->select(['bookingId', 'notification'])->from(self::TABLE)->where($where)->one($db);
            BookingActivity::recordEmailDelivery((int) $message['bookingId'], $message['notification'], $outcome);
        });
    }

    private static function recipientDigest(string $reference, string $email): string
    {
        return hash('sha256', $reference."\0".mb_strtolower(trim($email)));
    }
}
