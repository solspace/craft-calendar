<?php

namespace Solspace\Calendar\Library\Scheduling;

use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Models\BookingNotificationSettings;
use Solspace\Calendar\Models\CalendarModel;
use Twig\Environment;
use Twig\Extension\SandboxExtension;
use Twig\Loader\ArrayLoader;
use Twig\Sandbox\SecurityPolicy;
use Twig\TwigFilter;

class BookingNotifications
{
    /** Describe the committed change, independently of an audience's email preferences. */
    public static function events(array $record, ?array $previous, bool $restored = false): array
    {
        $events = $restored ? ['restored'] : [];
        if (null === $previous) {
            $events[] = 'created';
            if (Booking::CONFIRMED === $record['bookingStatus']) {
                $events[] = 'confirmed';
            }
        } else {
            if ($record['bookingStatus'] !== $previous['bookingStatus']) {
                $events[] = $record['bookingStatus'];
            }
            if (array_diff_assoc(array_intersect_key($record, array_flip(['calendarId', 'startDate', 'endDate'])), $previous)) {
                $events[] = 'changed';
            }
        }

        return $events;
    }

    public static function defaults(string $audience): array
    {
        if (!\in_array($audience, BookingNotificationSettings::AUDIENCES, true)) {
            throw new \InvalidArgumentException('Invalid notification audience.');
        }

        return [
            'fromEmail' => '', 'fromName' => '', 'replyTo' => '', 'cc' => '', 'bcc' => '',
            'subject' => '{{ calendar.name }} — {{ status }}',
            'body' => file_get_contents(__DIR__.'/../../templates/bookings/notifications/_'.$audience.'.twig'),
        ];
    }

    public static function variables(Booking $booking, CalendarModel $calendar, string $audience): array
    {
        $timezone = $calendar->getSchedulingSettings()->timezone;
        $zone = new \DateTimeZone($timezone);
        $fields = $booking->getSerializedFieldValues();
        unset($fields['notes']);

        return [
            'booking' => [
                'id' => $booking->id,
                'calendarId' => $booking->calendarId,
                'customerName' => $booking->customerName,
                'customerEmail' => $booking->customerEmail,
                'bookingStatus' => $booking->bookingStatus,
                'startDate' => $booking->startDate->format(\DATE_ATOM),
                'endDate' => $booking->endDate->format(\DATE_ATOM),
            ] + self::templateData($fields),
            'calendar' => [
                'id' => $calendar->id,
                'name' => $calendar->name,
                'handle' => $calendar->handle,
                'description' => $calendar->description,
                'color' => $calendar->color,
            ],
            'status' => Booking::statusOptions()[$booking->bookingStatus],
            'statusHandle' => $booking->bookingStatus,
            'date' => $booking->startDate->setTimezone($zone)->format('Y-m-d'),
            'startTime' => $booking->startDate->setTimezone($zone)->format('H:i'),
            'endTime' => $booking->endDate->setTimezone($zone)->format('H:i'),
            'timezone' => $timezone,
            'cpEditUrl' => 'admin' === $audience ? $booking->getCpEditUrl() : null,
        ];
    }

    public static function sampleVariables(string $audience, string $bookingStatus = Booking::REQUESTED): array
    {
        return [
            'booking' => [
                'id' => 123, 'calendarId' => 1, 'customerName' => 'Alex Morgan', 'customerEmail' => 'alex@example.com', 'bookingStatus' => $bookingStatus,
                'startDate' => (new \DateTimeImmutable('2026-10-13 09:00', new \DateTimeZone(\Craft::$app->getTimeZone())))->format(\DATE_ATOM),
                'endDate' => (new \DateTimeImmutable('2026-10-13 10:00', new \DateTimeZone(\Craft::$app->getTimeZone())))->format(\DATE_ATOM),
            ],
            'calendar' => ['id' => 1, 'name' => Calendar::t('Example Calendar'), 'handle' => 'exampleCalendar', 'description' => '', 'color' => '#248d80'],
            'status' => Booking::statusOptions()[$bookingStatus],
            'statusHandle' => $bookingStatus,
            'date' => '2026-10-13', 'startTime' => '09:00', 'endTime' => '10:00', 'timezone' => \Craft::$app->getTimeZone(),
            'cpEditUrl' => 'admin' === $audience ? '#' : null,
        ];
    }

    public static function render(array $template, array $variables): array
    {
        $twig = self::twig();
        $subject = $twig->createTemplate(self::source($template['subject'], 'subject'))->render($variables);
        $subject = trim(preg_replace('/[\r\n]+/', ' ', strip_tags($subject)));
        if ('' === $subject) {
            throw new \RuntimeException('The notification subject is empty.');
        }
        // Only the administrator's saved source is Twig. Booking values remain data.
        $html = $twig->createTemplate(self::source($template['body'], 'body'))->render($variables);
        if ('' === trim($html)) {
            throw new \RuntimeException('The notification body is empty.');
        }
        $text = preg_replace_callback('/<a\b[^>]*\bhref=(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is', static fn (array $match) => $match[3].' ('.$match[2].')', $html);
        $text = preg_replace('/<\s*br\s*\/?\s*>|<\/\s*(?:p|div|h[1-6]|tr|table|li)\s*>/i', "\n", $text);
        $text = trim(html_entity_decode(strip_tags($text), \ENT_QUOTES | \ENT_HTML5, 'UTF-8'));

        return ['subject' => $subject, 'body' => $text, 'htmlBody' => $html];
    }

    public static function validateSource(string $source, string $field): void
    {
        $twig = self::twig();
        $twig->createTemplate(self::source($source, $field))->unwrap($twig)->ensureSecurityChecked();
    }

    public static function renderForBooking(Booking $booking, CalendarModel $calendar, string $audience, BookingNotificationSettings $settings): array
    {
        $variables = self::variables($booking, $calendar, $audience);

        try {
            return self::render($settings->getTemplates()[$audience], $variables);
        } catch (\Throwable) {
            // Imported configuration or a removed custom field can invalidate a saved template.
            // Do not include customer data or rendered template contents in the warning.
            \Craft::warning('Could not render the '.$audience.' booking notification template. Using the default template.', __METHOD__);

            return self::render(self::defaults($audience), $variables);
        }
    }

    private static function source(string $source, string $field): string
    {
        // Explicit strategies also prevent Twig's compiled-string cache from reusing
        // an unescaped subject when the body happens to have identical source text.
        return '{% autoescape '.('body' === $field ? "'html'" : 'false').' %}'.$source.'{% endautoescape %}';
    }

    private static function templateData(array $fields): array
    {
        return array_map(static fn (mixed $value) => \is_array($value) ? self::templateData($value) : (\is_scalar($value) ? $value : null), $fields);
    }

    private static function twig(): Environment
    {
        static $twig;
        if (null === $twig) {
            // Email templates can use the supplied data, with no Craft globals or site template loader.
            $twig = new Environment(new ArrayLoader(), ['strict_variables' => true]);
            $translate = static fn (string $message, string $category = 'site', array $params = [], ?string $language = null): string => \Craft::t($category, $message, $params, $language);
            $twig->addFilter(new TwigFilter('t', $translate));
            $twig->addFilter(new TwigFilter('translate', $translate));
            $policy = new SecurityPolicy(
                ['apply', 'autoescape', 'for', 'if', 'set', 'with'],
                ['capitalize', 'date', 'date_modify', 'default', 'e', 'escape', 'first', 'format', 'join', 'json_encode', 'keys', 'last', 'length', 'lower', 'merge', 'nl2br', 'number_format', 'raw', 'replace', 'slice', 'sort', 'split', 'striptags', 't', 'title', 'translate', 'trim', 'upper', 'url_encode'],
                [],
                [],
                ['cycle', 'date', 'max', 'min', 'range'],
                ['defined', 'empty', 'even', 'iterable', 'null', 'odd', 'same as'],
            );
            $policy->setStrict(true);
            $twig->addExtension(new SandboxExtension($policy, true));
        }

        return $twig;
    }
}
