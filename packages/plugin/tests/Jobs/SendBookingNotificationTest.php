<?php

namespace Solspace\Tests\Unit\Calendar\Jobs;

use craft\config\GeneralConfig;
use craft\db\Connection;
use craft\mail\Mailer;
use craft\mail\Message;
use craft\mail\transportadapters\Smtp;
use craft\mailgun\MailgunAdapter;
use craft\models\MailSettings;
use craft\web\View;
use craftcms\postmark\Adapter as PostmarkAdapter;
use PHPUnit\Framework\TestCase;
use putyourlightson\sendgrid\mail\SendgridAdapter;
use Solspace\Calendar\Jobs\SendBookingNotification;
use Solspace\Calendar\Library\Scheduling\BookingActivity;
use Solspace\Calendar\Library\Scheduling\BookingEmailDelivery;
use Solspace\Calendar\Library\Scheduling\BookingEmailWebhook;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Header\MetadataHeader;
use yii\console\ErrorHandler;
use yii\log\Logger;
use yii\mail\MailEvent;

/**
 * @internal
 *
 * @covers \Solspace\Calendar\Jobs\SendBookingNotification
 */
class SendBookingNotificationTest extends TestCase
{
    private mixed $previousApp;
    private Logger $previousLogger;
    private Mailer $mailer;
    private GeneralConfig $config;

    protected function setUp(): void
    {
        $this->previousApp = \Craft::$app;
        $this->previousLogger = \Craft::getLogger();
        \Craft::setLogger(new Logger(['flushInterval' => 0, 'traceLevel' => 0]));
        $this->config = new GeneralConfig();
        $this->mailer = new class extends Mailer {
            public ?\Throwable $failure = null;
            public ?Message $sent = null;

            protected function sendMessage($message): bool
            {
                if ($this->failure) {
                    throw $this->failure;
                }
                $this->sent = $message;

                return true;
            }
        };
        $this->mailer->messageClass = Message::class;
        $this->mailer->from = ['sender@example.com' => 'Bookings'];
        $this->mailer->replyTo = 'replies@example.com';
        $view = new class {
            private string $mode = View::TEMPLATE_MODE_CP;

            public function getTemplateMode(): string
            {
                return $this->mode;
            }

            public function setTemplateMode(string $mode): void
            {
                $this->mode = $mode;
            }
        };
        \Craft::$app = new class($this->mailer, $this->config, $view) {
            public string $language = 'en-US';
            public array $loadedModules = [];
            public ?Connection $db = null;

            public function __construct(private $mailer, private $general, private $view) {}

            public function getMailer()
            {
                return $this->mailer;
            }

            public function getDb(): ?Connection
            {
                return $this->db;
            }

            public function getConfig()
            {
                return new class($this->general) {
                    public function __construct(private $general) {}

                    public function getGeneral()
                    {
                        return $this->general;
                    }
                };
            }

            public function getSites()
            {
                return new class {
                    public function getCurrentSite()
                    {
                        return (object) ['uid' => 'primary'];
                    }
                };
            }

            public function getView()
            {
                return $this->view;
            }

            public function getErrorHandler()
            {
                return new ErrorHandler();
            }

            public function getI18n()
            {
                return new class {
                    public function translate($category, $message, $params, $language)
                    {
                        return $message;
                    }
                };
            }
        };
    }

    protected function tearDown(): void
    {
        \Craft::$app = $this->previousApp;
        \Craft::setLogger($this->previousLogger);
    }

    public function testUsesCraftSenderReplyToAndTestRecipient(): void
    {
        $this->config->testToEmailAddress = 'developer@example.com';
        $this->job()->execute(null);
        self::assertSame(['sender@example.com' => 'Bookings'], $this->mailer->sent->getFrom());
        self::assertSame(['replies@example.com' => ''], $this->mailer->sent->getReplyTo());
        self::assertSame(['developer@example.com'], array_keys($this->mailer->sent->getTo()));
        self::assertSame('Booking Room — Requested', $this->mailer->sent->getSubject());
        self::assertSame("Booking request\nDate: 2026-10-13", $this->mailer->sent->getSymfonyEmail()->getTextBody());
    }

    public function testPreviouslyRenderedMessagesAreHeldBeforeMailerDelivery(): void
    {
        $job = new SendBookingNotification([
            'recipient' => 'customer@example.com',
            'subject' => 'Booking request',
            'body' => 'A pre-rendered message whose contents cannot be verified.',
        ]);

        try {
            $job->execute(null);
            self::fail('Legacy notification should be held.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('queued before staff notes were excluded', $exception->getMessage());
        }
        self::assertNull($this->mailer->sent);
    }

    public function testSendsCustomSenderReplyToCcAndBccWithoutChangingCraftDefaults(): void
    {
        $job = $this->job();
        $job->fromEmail = 'rooms@example.com';
        $job->fromName = 'Room reservations';
        $job->replyTo = 'support@example.com';
        $job->cc = ['manager@example.com', 'assistant@example.com'];
        $job->bcc = ['archive@example.com'];
        $job->execute(null);
        self::assertSame(['rooms@example.com' => 'Room reservations'], $this->mailer->sent->getFrom());
        self::assertSame(['support@example.com' => ''], $this->mailer->sent->getReplyTo());
        self::assertSame($job->cc, array_keys($this->mailer->sent->getCc()));
        self::assertSame($job->bcc, array_keys($this->mailer->sent->getBcc()));
        $this->job()->execute(null);
        self::assertSame(['sender@example.com' => 'Bookings'], $this->mailer->sent->getFrom());
        self::assertSame(['replies@example.com' => ''], $this->mailer->sent->getReplyTo());
        self::assertEmpty($this->mailer->sent->getCc());
        self::assertEmpty($this->mailer->sent->getBcc());
    }

    public function testIndividualSenderOverridesRetainCraftSiteDefaults(): void
    {
        $this->mailer->siteOverrides = ['primary' => ['fromEmail' => 'site@example.com', 'fromName' => 'Site sender']];
        $job = $this->job();
        $job->fromName = 'Reservations';
        $job->execute(null);
        self::assertSame(['site@example.com' => 'Reservations'], $this->mailer->sent->getFrom());
        $job = $this->job();
        $job->fromEmail = 'rooms@example.com';
        $job->execute(null);
        self::assertSame(['rooms@example.com' => 'Site sender'], $this->mailer->sent->getFrom());
        self::assertSame(['sender@example.com' => 'Bookings'], $this->mailer->from);
    }

    public function testTestRecipientClearsAllAdditionalRecipientsEvenWithCustomDeliverySettings(): void
    {
        $this->config->testToEmailAddress = 'developer@example.com';
        $job = $this->job();
        $job->fromName = 'Reservations';
        $job->cc = ['manager@example.com'];
        $job->bcc = ['archive@example.com'];
        $job->execute(null);
        self::assertSame(['developer@example.com'], array_keys($this->mailer->sent->getTo()));
        self::assertEmpty($this->mailer->sent->getCc());
        self::assertEmpty($this->mailer->sent->getBcc());
    }

    public function testFailedSendDoesNotLeaveASenderOverrideOnTheSharedMailer(): void
    {
        $this->mailer->failure = new TransportException('Connection refused');
        $job = $this->job();
        $job->fromName = 'Reservations';

        try {
            $job->execute(null);
            self::fail('Delivery should fail.');
        } catch (\RuntimeException) {
            self::assertFalse($this->mailer->hasEventHandlers(Mailer::EVENT_BEFORE_SEND));
        }
        $this->mailer->failure = null;
        $this->job()->execute(null);
        self::assertSame(['sender@example.com' => 'Bookings'], $this->mailer->sent->getFrom());
    }

    public function testReportsTransportExceptionSwallowedByCraftMailer(): void
    {
        $error = new TransportException('Connection could not be established with host localhost:1025: Connection refused.');
        $this->mailer->failure = $error;

        try {
            $this->job()->execute(null);
            self::fail('Failed delivery must remain a failed queue job.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('localhost:1025: Connection refused', $exception->getMessage());
            self::assertSame($error, $exception->getPrevious());
        }
    }

    public function testSendsHtmlAndPlainTextTogether(): void
    {
        $job = $this->job();
        $job->htmlBody = '<p>Booking request</p>';
        $job->execute(null);
        self::assertSame('<p>Booking request</p>', $this->mailer->sent->getSymfonyEmail()->getHtmlBody());
        self::assertSame("Booking request\nDate: 2026-10-13", $this->mailer->sent->getSymfonyEmail()->getTextBody());
    }

    public function testFailedAndSuccessfulAttemptsAreRecordedOnTheBooking(): void
    {
        if (!\extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Requires PDO SQLite.');
        }
        $db = new Connection(['dsn' => 'sqlite::memory:']);
        \Craft::$app->db = $db;
        $db->createCommand('CREATE TABLE calendar_bookings (id INTEGER PRIMARY KEY)')->execute();
        $db->createCommand()->insert('calendar_bookings', ['id' => 42])->execute();
        $db->createCommand('CREATE TABLE calendar_booking_activity (id INTEGER PRIMARY KEY, bookingId INTEGER, type TEXT, data TEXT, dateCreated TEXT, dateUpdated TEXT, uid TEXT)')->execute();
        $job = $this->job();
        $job->bookingId = 42;
        $job->activityAudience = 'requester';
        $job->activityNotification = 'requested';
        $this->mailer->failure = new TransportException('Private transport diagnostics');

        try {
            $job->execute(null);
            self::fail('Failed delivery must remain a failed queue job.');
        } catch (\RuntimeException) {
            self::assertSame('failed', BookingActivity::forBooking(42)[0]['data']['outcome']);
        }

        $this->mailer->failure = null;
        $job->execute(null);
        $rows = BookingActivity::forBooking(42);
        self::assertSame(['sent', 'failed'], array_column(array_column($rows, 'data'), 'outcome'));
        self::assertSame(['audience' => 'requester', 'notification' => 'requested', 'outcome' => 'sent'], $rows[0]['data']);
        self::assertSame([], BookingActivity::forBooking(43));

        $db->createCommand()->delete('calendar_bookings', ['id' => 42])->execute();
        $sent = $this->mailer->sent;
        $job->execute(null);
        self::assertSame($sent, $this->mailer->sent);
        self::assertCount(2, BookingActivity::forBooking(42));
    }

    public function testCancelledDeliveryDoesNotReuseAnEarlierWorkersError(): void
    {
        \Craft::getLogger()->log(new TransportException('Earlier unrelated SMTP failure'), Logger::LEVEL_ERROR);
        $this->mailer->on(Mailer::EVENT_BEFORE_SEND, static function (MailEvent $event): void {
            $event->isValid = false;
        });
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Craft\'s mailer returned false. Check Settings → Email');
        $this->job()->execute(null);
    }

    public function testSendGridCallbackMustMatchTheSignedBody(): void
    {
        if (!\extension_loaded('openssl')) {
            self::markTestSkipped('Requires OpenSSL.');
        }
        $publicKey = <<<'PEM'
            -----BEGIN PUBLIC KEY-----
            MFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAEj4aQMJ1MaQ7Hliz6ZSJlvJy99hI1
            jUlUjuyln6XYYbW8UV+76ip6HHQviFDPlE+vQEc23A7SgfaOz5mSxIe+cw==
            -----END PUBLIC KEY-----
            PEM;
        $signature = 'MEQCIArxi9vZMDicg9+LSmBAtk/5XdrgbyaYJYqgUlg0i897AiBLdkzrkaTYg6+T3r+T7RnlDhC+enPPVJiGD3pUbs62xg==';
        $timestamp = '1781520000';
        $body = '[{"event":"delivered"}]';
        self::assertTrue(BookingEmailWebhook::verifySendgrid($publicKey, $timestamp, $signature, $body));
        self::assertFalse(BookingEmailWebhook::verifySendgrid($publicKey, $timestamp, $signature, $body."\n"));
        self::assertFalse(BookingEmailWebhook::verifySendgrid($publicKey, '1781520001', $signature, $body));
    }

    public function testUnsupportedTransportDoesNotAttachDeliveryMetadata(): void
    {
        $message = (new Message())->setTo('customer@example.test');
        $settings = new MailSettings(['transportType' => Smtp::class, 'transportSettings' => ['host' => 'smtp.example.test']]);
        BookingEmailDelivery::tag($message, 42, 'confirmed', $settings);

        self::assertFalse($message->getSymfonyEmail()->getHeaders()->has('X-SMTPAPI'));
        self::assertFalse($message->getSymfonyEmail()->getHeaders()->has('X-Metadata-calendar_booking_delivery'));
    }

    /** @dataProvider deliveryTransports */
    public function testProviderFeedbackMatchesCustomerAndRecordsEachOutcomeOnce(string $provider, string $transport, ?string $host, string $headerName, string $credential): void
    {
        if (!\extension_loaded('pdo_sqlite') || ('sendgrid' === $provider && !\extension_loaded('openssl'))) {
            self::markTestSkipped('Requires SQLite and OpenSSL for SendGrid.');
        }
        $db = new Connection(['dsn' => 'sqlite::memory:']);
        \Craft::$app->db = $db;
        $db->createCommand('CREATE TABLE calendar_booking_activity (id INTEGER PRIMARY KEY, bookingId INTEGER, type TEXT, data TEXT, dateCreated TEXT, dateUpdated TEXT, uid TEXT)')->execute();
        $db->createCommand('CREATE TABLE calendar_booking_email_delivery (reference TEXT PRIMARY KEY, provider TEXT, bookingId INTEGER, notification TEXT, recipientDigest TEXT, delivered INTEGER DEFAULT 0, bounced INTEGER DEFAULT 0)')->execute();
        $db->createCommand('CREATE TABLE calendar_booking_mailgun_tokens (digest TEXT PRIMARY KEY, expiresAt INTEGER)')->execute();

        $message = (new Message())->setTo('customer@example.test');
        $settings = new MailSettings(['transportType' => $transport, 'transportSettings' => ['host' => $host]]);
        $previous = getenv($credential);
        putenv($credential.'='.str_repeat('a', 64));

        try {
            BookingEmailDelivery::tag($message, 42, 'confirmed', $settings);
        } finally {
            putenv(false === $previous ? $credential : $credential.'='.$previous);
        }

        $header = $message->getSymfonyEmail()->getHeaders()->get($headerName);
        self::assertNotNull($header);
        if (!$host) {
            self::assertInstanceOf(MetadataHeader::class, $header);
        }
        $reference = match ($headerName) {
            'X-SMTPAPI' => json_decode($header->getBody(), true)['unique_args'][BookingEmailDelivery::ARGUMENT],
            'X-Mailgun-Variables' => json_decode($header->getBody(), true)[BookingEmailDelivery::ARGUMENT],
            default => $header->getBody(),
        };

        BookingEmailDelivery::record($provider, $reference, 'staff@example.test', 'delivered');
        BookingEmailDelivery::record('another-provider', $reference, 'customer@example.test', 'delivered');
        self::assertSame([], BookingActivity::forBooking(42));

        $metadata = [BookingEmailDelivery::ARGUMENT => $reference];
        for ($i = 0; $i < 2; ++$i) {
            match ($provider) {
                'sendgrid' => BookingEmailWebhook::recordSendgrid($metadata + ['event' => 'delivered', 'email' => 'CUSTOMER@example.test']),
                'postmark' => BookingEmailWebhook::recordPostmark(['RecordType' => 'Delivery', 'Recipient' => 'CUSTOMER@example.test', 'Metadata' => $metadata]),
                'mailgun' => BookingEmailWebhook::recordMailgun(['event' => 'delivered', 'recipient' => 'CUSTOMER@example.test', 'user-variables' => $metadata], ['digest' => 'delivery', 'expiresAt' => time() + 60]),
            };
            match ($provider) {
                'sendgrid' => BookingEmailWebhook::recordSendgrid($metadata + ['event' => 'bounce', 'type' => 'bounce', 'email' => 'customer@example.test']),
                'postmark' => BookingEmailWebhook::recordPostmark(['RecordType' => 'Bounce', 'Type' => 'HardBounce', 'Email' => 'customer@example.test', 'Metadata' => $metadata]),
                'mailgun' => BookingEmailWebhook::recordMailgun(['event' => 'failed', 'severity' => 'permanent', 'recipient' => 'customer@example.test', 'user-variables' => $metadata], ['digest' => 'bounce', 'expiresAt' => time() + 60]),
            };
        }
        self::assertSame([
            ['audience' => 'requester', 'notification' => 'confirmed', 'outcome' => 'bounced'],
            ['audience' => 'requester', 'notification' => 'confirmed', 'outcome' => 'delivered'],
        ], array_column(BookingActivity::forBooking(42), 'data'));
    }

    public static function deliveryTransports(): array
    {
        return [
            ['sendgrid', Smtp::class, 'smtp.sendgrid.net', 'X-SMTPAPI', 'CALENDAR_SENDGRID_WEBHOOK_PUBLIC_KEY'],
            ['sendgrid', SendgridAdapter::class, null, 'X-Metadata-calendar_booking_delivery', 'CALENDAR_SENDGRID_WEBHOOK_PUBLIC_KEY'],
            ['postmark', Smtp::class, 'smtp.postmarkapp.com', 'X-PM-Metadata-calendar_booking_delivery', 'CALENDAR_POSTMARK_WEBHOOK_TOKEN'],
            ['postmark', PostmarkAdapter::class, null, 'X-Metadata-calendar_booking_delivery', 'CALENDAR_POSTMARK_WEBHOOK_TOKEN'],
            ['mailgun', Smtp::class, 'smtp.eu.mailgun.org', 'X-Mailgun-Variables', 'CALENDAR_MAILGUN_WEBHOOK_SIGNING_KEY'],
            ['mailgun', MailgunAdapter::class, null, 'X-Metadata-calendar_booking_delivery', 'CALENDAR_MAILGUN_WEBHOOK_SIGNING_KEY'],
        ];
    }

    public function testMailgunVerificationRejectsInvalidAndExpiredSignatures(): void
    {
        $key = 'fixture-signing-key';
        $now = 1781520000;
        $token = 'fixtureToken123';
        $signature = ['timestamp' => $now, 'token' => $token, 'signature' => hash_hmac('sha256', $now.$token, $key)];

        self::assertSame(hash('sha256', $token), BookingEmailWebhook::verifyMailgun($key, $signature, $now)['digest']);
        self::assertNull(BookingEmailWebhook::verifyMailgun('wrong-key', $signature, $now));
        self::assertNull(BookingEmailWebhook::verifyMailgun($key, $signature, $now + 10 * 3600));
    }

    public function testReadsMessageErrorWhenAvailable(): void
    {
        $error = new TransportException('SMTP authentication failed.');
        $this->mailer->on(Mailer::EVENT_BEFORE_SEND, static function (MailEvent $event) use ($error): void {
            $event->message->error = $error;
            $event->isValid = false;
        });
        $this->expectExceptionMessage('SMTP authentication failed.');
        $this->job()->execute(null);
    }

    public function testRedactsDsnCredentialsInTheQueueError(): void
    {
        $this->mailer->failure = new TransportException('Connection failed: smtp://username:password@mail.example.com:587');

        try {
            $this->job()->execute(null);
            self::fail('Failed delivery must remain a failed queue job.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('smtp://[redacted]@mail.example.com:587', $exception->getMessage());
            self::assertStringNotContainsString('username:password', $exception->getMessage());
        }
    }

    private function job(): SendBookingNotification
    {
        return new SendBookingNotification([
            'recipient' => 'customer@example.com',
            'subject' => 'Booking Room — Requested',
            'body' => "Booking request\nDate: 2026-10-13",
            'staffNotesExcluded' => true,
        ]);
    }
}
