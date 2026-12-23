<?php

namespace Solspace\Calendar\Library\Scheduling;

use craft\helpers\Markdown;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Library\Helpers\DateFormatHelper;
use Solspace\Calendar\Models\BookingNotificationSettings;
use Solspace\Calendar\Models\CalendarModel;
use Twig\Environment;
use Twig\Extension\SandboxExtension;
use Twig\Loader\ArrayLoader;
use Twig\Runtime\EscaperRuntime;
use Twig\Sandbox\SecurityPolicy;
use Twig\TwigFilter;

class BookingNotifications
{
    private const REASON_SLOT = '<!-- calendar:decline-reason -->';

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
            if (!\in_array(Booking::CONFIRMED, $events, true) && self::timingChanged($record, $previous)) {
                $events[] = 'changed';
            }
        }

        return $events;
    }

    public static function timingChanged(array $record, array $previous): bool
    {
        return (bool) array_diff_assoc(array_intersect_key($record, array_flip(['calendarId', 'startDate', 'endDate'])), $previous);
    }

    public static function defaults(string $audience, bool $rescheduled = false): array
    {
        if (!\in_array($audience, BookingNotificationSettings::AUDIENCES, true)) {
            throw new \InvalidArgumentException('Invalid notification audience.');
        }

        return [
            'fromEmail' => '', 'fromName' => '', 'replyTo' => '', 'cc' => '', 'bcc' => '',
            'subject' => $rescheduled ? "{{ 'Booking rescheduled'|t('calendar') }} — {{ calendar.name }}" : '{{ calendar.name }} — {{ status }}',
            'body' => file_get_contents(__DIR__.'/../../templates/bookings/notifications/_'.($rescheduled ? 'rescheduled' : $audience).'.twig'),
            'bodyFormat' => BookingNotificationSettings::FORMAT_HTML,
        ];
    }

    public static function variables(Booking $booking, CalendarModel $calendar, string $audience): array
    {
        $timezone = $calendar->getSchedulingSettings()->timezone;
        $zone = new \DateTimeZone($timezone);
        $start = $booking->startDate->setTimezone($zone);
        $end = $booking->endDate->setTimezone($zone);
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
            'cpEditUrl' => 'admin' === $audience ? $booking->getCpEditUrl() : null,
            'manageUrl' => 'requester' === $audience ? BookingManagement::urlForBooking($booking, $calendar) : null,
        ] + self::statusVariables($booking->bookingStatus, $audience)
            + self::dateTimeVariables($start, $end, self::notificationLocale($booking, $calendar, $audience));
    }

    public static function sampleVariables(string $audience, string $bookingStatus = Booking::REQUESTED, ?string $locale = null, bool $rescheduled = false): array
    {
        $zone = new \DateTimeZone(\Craft::$app->getTimeZone());
        $start = new \DateTimeImmutable('2026-10-13 09:00', $zone);
        $end = new \DateTimeImmutable('2026-10-13 10:00', $zone);
        $locale ??= \Craft::$app->getSites()->getCurrentSite()->language;

        $variables = [
            'booking' => [
                'id' => 123, 'calendarId' => 1, 'customerName' => 'Alex Morgan', 'customerEmail' => 'alex@example.com', 'bookingStatus' => $bookingStatus,
                'startDate' => $start->format(\DATE_ATOM),
                'endDate' => $end->format(\DATE_ATOM),
            ],
            'calendar' => ['id' => 1, 'name' => Calendar::t('Example Calendar'), 'handle' => 'exampleCalendar', 'description' => '', 'color' => '#248d80'],
            'cpEditUrl' => 'admin' === $audience ? '#' : null,
            'manageUrl' => 'requester' === $audience && \in_array($bookingStatus, [Booking::REQUESTED, Booking::CONFIRMED], true) ? '#manage-booking' : null,
        ] + self::statusVariables($bookingStatus, $audience)
            + self::dateTimeVariables($start, $end, $locale);
        if ($rescheduled) {
            $variables['previous'] = ['calendarName' => Calendar::t('Previous Calendar')]
                + self::dateTimeVariables($start->modify('-1 day +5 hours'), $end->modify('-1 day +5 hours'), $locale);
        }

        return $variables;
    }

    public static function render(array $template, array $variables, ?string $reasonMessage = null): array
    {
        $twig = self::twig();
        $subject = $twig->createTemplate(self::source($template['subject'], 'subject'))->render($variables);
        $subject = trim(preg_replace('/[\r\n]+/', ' ', strip_tags($subject)));
        if ('' === $subject) {
            throw new \RuntimeException('The notification subject is empty.');
        }
        // Only the administrator's saved source is Twig. Booking values remain data.
        $markdown = ($template['bodyFormat'] ?? null) === BookingNotificationSettings::FORMAT_MARKDOWN;
        $html = $twig->createTemplate(self::source($template['body'], 'body', $markdown))->render($variables);
        if ($markdown) {
            $html = Markdown::process($html, 'gfm-comment');
        }
        if ('' === trim($html)) {
            throw new \RuntimeException('The notification body is empty.');
        }
        $reason = $reasonMessage === null || '' === trim($reasonMessage) ? '' : $twig
            ->createTemplate(self::source(file_get_contents(__DIR__.'/../../templates/bookings/notifications/_status_reason.twig'), 'body'))
            ->render(['reasonMessage' => $reasonMessage, 'cancelled' => ($variables['statusHandle'] ?? null) === Booking::CANCELLED])
        ;
        if (str_contains($html, self::REASON_SLOT)) {
            $html = str_replace(self::REASON_SLOT, $reason, $html);
        } elseif ('' !== $reason) {
            $html = preg_replace_callback('~</body\s*>~i', static fn (array $match) => $reason.$match[0], $html, 1, $inserted);
            if (!$inserted) {
                $html .= $reason;
            }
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

    public static function renderForBooking(Booking $booking, CalendarModel $calendar, string $audience, BookingNotificationSettings $settings, ?array $previous = null): array
    {
        $variables = self::variables($booking, $calendar, $audience);
        $confirmedRequest = Booking::CONFIRMED === $booking->bookingStatus && Booking::REQUESTED === ($previous['bookingStatus'] ?? null);
        $rescheduled = null !== $previous && !$confirmedRequest;
        if ($previous !== null) {
            $previousCalendarId = (int) $previous['calendarId'];
            $previousCalendar = (int) $calendar->id === $previousCalendarId
                ? $calendar
                : Calendar::getInstance()->calendars->getCalendarById($previousCalendarId);
            $utc = new \DateTimeZone('UTC');
            $zone = new \DateTimeZone($previousCalendar?->getSchedulingSettings()->timezone ?? 'UTC');
            $start = (new \DateTimeImmutable($previous['startDate'], $utc))->setTimezone($zone);
            $end = (new \DateTimeImmutable($previous['endDate'], $utc))->setTimezone($zone);
            $variables['previous'] = ['calendarName' => $previousCalendar?->name ?? Calendar::t('Previous resource')]
                + self::dateTimeVariables($start, $end, self::notificationLocale($booking, $calendar, $audience));
        }
        $reasonMessage = 'requester' === $audience ? match ($booking->bookingStatus) {
            Booking::DECLINED => $booking->declineReasonMessage,
            Booking::CANCELLED => $booking->cancellationReasonMessage,
            default => null,
        } : null;

        try {
            return self::render($settings->getTemplates($rescheduled)[$audience], $variables, $reasonMessage);
        } catch (\Throwable) {
            // Imported configuration or a removed custom field can invalidate a saved template.
            // Do not include customer data or rendered template contents in the warning.
            \Craft::warning('Could not render the '.$audience.' booking notification template. Using the default template.', __METHOD__);

            return self::render(self::defaults($audience, $rescheduled), $variables, $reasonMessage);
        }
    }

    private static function notificationLocale(Booking $booking, CalendarModel $calendar, string $audience): string
    {
        $site = 'requester' === $audience ? BookingManagement::customerSite($booking, $calendar) : null;

        return ($site ?? \Craft::$app->getSites()->getCurrentSite())->language;
    }

    private static function statusVariables(string $status, string $audience): array
    {
        [$foreground, $background] = match ($status) {
            Booking::REQUESTED => ['#765100', '#fff0c2'],
            Booking::CONFIRMED => ['#176044', '#dff4e8'],
            Booking::DECLINED => ['#8d2031', '#fce8eb'],
            Booking::CANCELLED => 'requester' === $audience ? ['#922c23', '#fbe5df'] : ['#435369', '#e9eef5'],
        };

        return ['status' => Booking::statusOptions()[$status], 'statusHandle' => $status, 'statusColor' => $foreground, 'statusBackground' => $background];
    }

    private static function dateTimeVariables(\DateTimeImmutable $start, \DateTimeImmutable $end, string $locale): array
    {
        $date = $start->format('Y-m-d');
        $startOffset = $start->format('P');
        $endOffset = $end->format('P');
        // Use the booking's resolved offsets so ICU and PHP can't disagree about local time.
        $dateFormatter = new \IntlDateFormatter($locale, \IntlDateFormatter::FULL, \IntlDateFormatter::NONE, 'GMT'.$startOffset);
        $timeFormatter = new \IntlDateFormatter($locale, \IntlDateFormatter::NONE, \IntlDateFormatter::SHORT, 'GMT'.$startOffset);
        $dateLabel = $dateFormatter->format($start) ?: $date;
        $startLabel = $timeFormatter->format($start) ?: $start->format('H:i');
        if ($endOffset !== $startOffset) {
            $dateFormatter->setTimeZone('GMT'.$endOffset);
            $timeFormatter->setTimeZone('GMT'.$endOffset);
        }
        if ($date !== $end->format('Y-m-d')) {
            $dateLabel .= ' – '.($dateFormatter->format($end) ?: $end->format('Y-m-d'));
        }
        $endLabel = $timeFormatter->format($end) ?: $end->format('H:i');
        if ('en' === \Locale::getPrimaryLanguage($locale)) {
            $startLabel = DateFormatHelper::compactTimeLabel($startLabel);
            $endLabel = DateFormatHelper::compactTimeLabel($endLabel);
            if (preg_match('/[ap]m$/', $endLabel, $period) && str_ends_with($startLabel, $period[0])) {
                $startLabel = substr($startLabel, 0, -2);
            }
        }

        return [
            // Keep the existing variables available to saved custom templates.
            'date' => $date,
            'startTime' => $start->format('H:i'),
            'endTime' => $end->format('H:i'),
            'timezone' => $start->getTimezone()->getName(),
            'formattedDate' => $dateLabel,
            'formattedTime' => $startLabel.'–'.$endLabel,
            'timezoneOffset' => 'UTC'.$startOffset.($endOffset !== $startOffset ? ' → UTC'.$endOffset : ''),
        ];
    }

    private static function source(string $source, string $field, bool $markdown = false): string
    {
        // Explicit strategies also prevent Twig's compiled-string cache from reusing
        // an unescaped subject when the body happens to have identical source text.
        $strategy = 'body' === $field ? ($markdown ? "'booking_markdown'" : "'html'") : 'false';

        return '{% autoescape '.$strategy.' %}'.$source.'{% endautoescape %}';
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
            $twig->getRuntime(EscaperRuntime::class)->setEscaper('booking_markdown', static function (string $value, string $charset): string {
                // Booking data interpolated into Markdown should remain literal text.
                return strtr(htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE, $charset), [
                    '\\' => '&#92;', '`' => '&#96;', '*' => '&#42;', '_' => '&#95;',
                    '[' => '&#91;', ']' => '&#93;', '(' => '&#40;', ')' => '&#41;',
                    '#' => '&#35;', '!' => '&#33;', '|' => '&#124;', '~' => '&#126;',
                    ':' => '&#58;', "\r\n" => ' ', "\r" => ' ', "\n" => ' ',
                ]);
            });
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
