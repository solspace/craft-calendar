<?php

namespace Solspace\Calendar\Library\Scheduling;

use craft\db\Query;
use craft\helpers\App;
use craft\helpers\Db;
use yii\db\IntegrityException;

final class BookingEmailWebhook
{
    public const MAILGUN_TOKENS = '{{%calendar_booking_mailgun_tokens}}';

    // Mailgun retries for up to eight hours. Keep signed tokens for the full acceptance window.
    private const MAILGUN_MAX_AGE = 9 * 3600;

    public static function enabled(): bool
    {
        return null !== self::credential('sendgrid')
            || null !== self::credential('postmark')
            || null !== self::credential('mailgun');
    }

    public static function credential(string $provider): ?string
    {
        $value = App::env(match ($provider) {
            'sendgrid' => 'CALENDAR_SENDGRID_WEBHOOK_PUBLIC_KEY',
            'postmark' => 'CALENDAR_POSTMARK_WEBHOOK_TOKEN',
            'mailgun' => 'CALENDAR_MAILGUN_WEBHOOK_SIGNING_KEY',
        });
        if (!\is_string($value) || '' === trim($value)) {
            return null;
        }
        $value = trim($value);

        return match ($provider) {
            'sendgrid' => \extension_loaded('openssl')
                ? "-----BEGIN PUBLIC KEY-----\n".chunk_split($value, 64, "\n")."-----END PUBLIC KEY-----\n"
                : null,
            'postmark' => \strlen($value) >= 32 ? $value : null,
            'mailgun' => $value,
        };
    }

    public static function verifySendgrid(string $key, string $timestamp, string $signature, string $body): bool
    {
        $decoded = base64_decode($signature, true);
        if (!$decoded || !preg_match('/^\d{1,12}$/D', $timestamp)) {
            return false;
        }

        $publicKey = openssl_pkey_get_public($key);

        return false !== $publicKey && 1 === openssl_verify($timestamp.$body, $decoded, $publicKey, \OPENSSL_ALGO_SHA256);
    }

    /** @return null|array{digest: string, expiresAt: int} */
    public static function verifyMailgun(string $key, array $signature, int $now): ?array
    {
        $timestamp = $signature['timestamp'] ?? null;
        $token = $signature['token'] ?? null;
        $hmac = $signature['signature'] ?? null;
        if ((!\is_string($timestamp) && !\is_int($timestamp)) || !preg_match('/^\d{1,12}$/D', (string) $timestamp)
            || !\is_string($token) || !preg_match('/^[a-zA-Z0-9]{1,128}$/D', $token)
            || !\is_string($hmac) || !hash_equals(hash_hmac('sha256', $timestamp.$token, $key), $hmac)) {
            return null;
        }

        $expiresAt = (int) $timestamp + self::MAILGUN_MAX_AGE;
        if ($expiresAt < $now || (int) $timestamp > $now + 300) {
            return null;
        }

        return ['digest' => hash('sha256', $token), 'expiresAt' => $expiresAt];
    }

    public static function recordSendgrid(array $event): void
    {
        $outcome = match ($event['event'] ?? null) {
            'delivered' => 'delivered',
            'bounce' => 'block' === ($event['type'] ?? null) ? null : 'bounced',
            default => null,
        };
        BookingEmailDelivery::record('sendgrid', $event[BookingEmailDelivery::ARGUMENT] ?? null, $event['email'] ?? null, $outcome);
    }

    public static function recordPostmark(array $event): void
    {
        [$outcome, $recipient] = match ($event['RecordType'] ?? null) {
            'Delivery' => ['delivered', $event['Recipient'] ?? null],
            'Bounce' => [\in_array($event['Type'] ?? null, ['HardBounce', 'BadEmailAddress'], true) ? 'bounced' : null, $event['Email'] ?? null],
            default => [null, null],
        };
        BookingEmailDelivery::record('postmark', $event['Metadata'][BookingEmailDelivery::ARGUMENT] ?? null, $recipient, $outcome);
    }

    public static function recordMailgun(array $event, array $token): void
    {
        $db = \Craft::$app->getDb();

        try {
            $db->transaction(static function () use ($db, $token, $event): void {
                // The provider signs the token, not the payload. Consume it atomically with the Activity write.
                Db::insert(self::MAILGUN_TOKENS, $token, $db);
                $outcome = match ($event['event'] ?? null) {
                    'delivered' => 650 === (int) ($event['delivery-status']['code'] ?? 0) ? null : 'delivered',
                    'failed' => 'permanent' === ($event['severity'] ?? null) ? 'bounced' : null,
                    default => null,
                };
                BookingEmailDelivery::record('mailgun', $event['user-variables'][BookingEmailDelivery::ARGUMENT] ?? null, $event['recipient'] ?? null, $outcome);
            });
        } catch (IntegrityException $exception) {
            if (!(new Query())->from(self::MAILGUN_TOKENS)->where(['digest' => $token['digest']])->exists($db)) {
                throw $exception;
            }
        }

        if (1 === random_int(1, 100)) {
            $db->createCommand()->delete(self::MAILGUN_TOKENS, ['<', 'expiresAt', time()])->execute();
        }
    }
}
