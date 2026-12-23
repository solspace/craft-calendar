<?php

namespace Solspace\Tests\Unit\Calendar\Library\Scheduling;

use craft\models\FieldLayout;
use craft\models\Site;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Library\Scheduling\BookingNotifications;
use Solspace\Calendar\Models\BookingNotificationSettings;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\CalendarSiteSettingsModel;
use Solspace\Calendar\Services\CalendarsService;
use Solspace\Tests\Unit\Calendar\Support\BookingNotificationView;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

require_once __DIR__.'/../../_support/BookingNotificationView.php';

/** @coversNothing */
class BookingNotificationsTest extends TestCase
{
    private mixed $previousApp;
    private BookingNotificationView $view;

    protected function setUp(): void
    {
        $this->previousApp = \Craft::$app;
        $this->view = new BookingNotificationView();
        \Craft::$app = new class($this->view) {
            public string $language = 'en';
            public string $siteLanguage = 'en-US';

            public function __construct(private BookingNotificationView $view) {}

            public function getView(): BookingNotificationView
            {
                return $this->view;
            }

            public function getTimeZone(): string
            {
                return 'America/Winnipeg';
            }

            public function getSites(): object
            {
                return new class($this->siteLanguage) {
                    public function __construct(private string $language) {}

                    public function getCurrentSite(): object
                    {
                        return (object) ['language' => $this->language];
                    }

                    public function getSiteById(int $id, bool $withDisabled): ?Site
                    {
                        return 2 === $id && !$withDisabled ? new Site(['id' => $id, 'language' => 'fr']) : null;
                    }
                };
            }

            public function getI18n(): object
            {
                return new class {
                    public function format($message, $params, $language): string
                    {
                        return strtr($message, array_combine(array_map(static fn ($key) => '{'.$key.'}', array_keys($params)), array_values($params)));
                    }

                    public function translate($category, $message, $params, $language): string
                    {
                        foreach ($params as $key => $value) {
                            $message = str_replace('{'.$key.'}', $value, $message);
                        }

                        return $message;
                    }
                };
            }
        };
    }

    protected function tearDown(): void
    {
        \Craft::$app = $this->previousApp;
    }

    public function testAudienceSwitchesAndTriggersKeepLegacyDefaultsAndHonorEmptySelections(): void
    {
        $settings = new BookingNotificationSettings();
        foreach (BookingNotificationSettings::AUDIENCES as $audience) {
            self::assertSame(['enabled' => true, 'events' => BookingNotificationSettings::EVENTS], $settings->getSendingSettings($audience));
            foreach (BookingNotificationSettings::EVENTS as $event) {
                self::assertTrue($settings->shouldSend($audience, [$event]));
            }
        }
        $settings->templates = ['admin' => ['enabled' => '0', 'events' => ['created']], 'requester' => ['enabled' => '1', 'events' => ['confirmed', 'cancelled']]];
        self::assertTrue($settings->validate());
        self::assertFalse($settings->shouldSend('admin', ['created']));
        self::assertFalse($settings->shouldSend('requester', ['created', 'changed']));
        self::assertTrue($settings->shouldSend('requester', ['created', 'confirmed']));
        $settings->templates['requester']['events'] = '';
        self::assertTrue($settings->validate());
        self::assertSame([], $settings->templates['requester']['events']);
        self::assertFalse($settings->shouldSend('requester', ['confirmed']));
    }

    public function testRequesterDatesUseTheBookingSiteWhileStaffKeepTheirCurrentLocale(): void
    {
        $booking = $this->getMockBuilder(Booking::class)->disableOriginalConstructor()->onlyMethods(['getFieldLayout', 'getCpEditUrl'])->getMock();
        $booking->method('getCpEditUrl')->willReturn(null);
        $booking->method('getFieldLayout')->willReturn(new FieldLayout());
        $booking->customerSiteId = 2;
        $booking->startDate = new \DateTimeImmutable('2026-10-12T14:00:00Z');
        $booking->endDate = new \DateTimeImmutable('2026-10-12T15:00:00Z');
        $calendar = new CalendarModel(['type' => 'booking', 'scheduling' => ['timezone' => 'UTC']]);
        $calendar->setSiteSettings([new CalendarSiteSettingsModel(['siteId' => 2])]);

        self::assertSame('lundi 12 octobre 2026', BookingNotifications::variables($booking, $calendar, 'requester')['formattedDate']);
        self::assertSame('Monday, October 12, 2026', BookingNotifications::variables($booking, $calendar, 'admin')['formattedDate']);
        $calendar->setSiteSettings([]);
        self::assertSame('Monday, October 12, 2026', BookingNotifications::variables($booking, $calendar, 'requester')['formattedDate']);
    }

    public function testMalformedNotificationControlsAreRejectedAndCannotEnableImportedRules(): void
    {
        foreach ([['enabled', 'yes'], ['enabled', []], ['events', 'confirmed'], ['events', null], ['events', ['invalid']], ['events', [['confirmed']]]] as [$field, $value]) {
            $settings = new BookingNotificationSettings(['templates' => ['admin' => [$field => $value]]]);
            self::assertFalse($settings->validate());
            self::assertTrue($settings->hasErrors('templates.admin.'.$field));
            self::assertFalse($settings->shouldSend('admin', ['created', 'confirmed']));
        }
    }

    public function testNotificationEventsDistinguishSubmissionStatusReschedulingAndRestore(): void
    {
        $record = ['calendarId' => 1, 'startDate' => '2026-10-13 09:00:00', 'endDate' => '2026-10-13 10:00:00', 'bookingStatus' => Booking::REQUESTED];
        self::assertSame(['created'], BookingNotifications::events($record, null));
        $confirmed = array_replace($record, ['bookingStatus' => Booking::CONFIRMED]);
        self::assertSame(['created', 'confirmed'], BookingNotifications::events($confirmed, null));
        self::assertSame([], BookingNotifications::events($record, $record));
        self::assertSame(['restored'], BookingNotifications::events($record, $record, true));
        foreach ([Booking::CONFIRMED, Booking::DECLINED, Booking::CANCELLED] as $status) {
            self::assertSame([$status], BookingNotifications::events(array_replace($record, ['bookingStatus' => $status]), $record));
        }
        self::assertSame(['requested'], BookingNotifications::events($record, $confirmed));
        self::assertSame(['changed'], BookingNotifications::events(array_replace($record, ['calendarId' => 2]), $record));
        self::assertSame(['confirmed'], BookingNotifications::events(array_replace($confirmed, ['startDate' => '2026-10-13 10:00:00']), $record));
    }

    public function testNotificationPageRetainsIndependentSwitchesAndTriggerSelections(): void
    {
        $source = file_get_contents(__DIR__.'/../../../src/templates/settings/_booking-notifications.twig');
        $source = preg_replace('/\{% do view\.register(?:Translations|AssetBundle).*?%\}/s', '', $source);
        $source = str_replace(['{% css %}', '{% endcss %}', '{% js %}', '{% endjs %}'], ['{% block styles %}', '{% endblock %}', '{% block scripts %}', '{% endblock %}'], $source);
        $forms = <<<'TWIG'
            {% macro lightswitchField(config) %}<input name="{{ config.name }}" value="{{ config.on ? '1' : '0' }}">{% endmacro %}
            {% macro checkboxGroupField(config) %}<input name="{{ config.name }}" value="">{% for value, label in config.options %}<label><input type="checkbox" name="{{ config.name }}[]" value="{{ value }}"{{ value in config.values ? ' checked' }}>{{ label }}</label>{% endfor %}{% endmacro %}
            {% macro textField(config) %}{% endmacro %}{% macro textareaField(config) %}{% endmacro %}{% macro select(config) %}{% endmacro %}{% macro errorList(config) %}{% endmacro %}
            {% macro selectize(config) %}<select id="{{ config.id }}">{% for option in config.options %}<option value="{{ option.value }}" data-status="{{ option.data.status }}">{{ option.label }}</option>{% endfor %}</select>{% endmacro %}
            TWIG;
        $twig = new Environment(new ArrayLoader([
            'notifications' => $source,
            'calendar/bookings/_notification-body-editor' => file_get_contents(__DIR__.'/../../../src/templates/bookings/_notification-body-editor.twig'),
            '_includes/forms' => $forms,
            'calendar/layouts/_settings' => '{% block content %}{% endblock %}',
        ]), ['strict_variables' => true]);
        $twig->addFilter(new TwigFilter('t', static fn ($text) => $text));
        foreach (['csrfInput', 'actionInput', 'iconSvg'] as $function) {
            $twig->addFunction(new TwigFunction($function, static fn () => ''));
        }
        $twig->addFunction(new TwigFunction('hiddenInput', static fn ($name, $value) => '<input type="hidden" name="'.htmlspecialchars($name).'" value="'.htmlspecialchars($value).'">', ['is_safe' => ['html']]));
        $settings = new BookingNotificationSettings(['templates' => ['admin' => ['enabled' => false, 'events' => []], 'requester' => ['enabled' => true, 'events' => ['confirmed']]]]);
        $html = $twig->render('notifications', ['notificationSettings' => $settings, 'statusOptions' => Booking::statusOptions(), 'craft' => ['calendar' => ['bookingResourceLabels' => ['singular' => 'Staff Member', 'plural' => 'Staff']]]]);
        $dom = new \DOMDocument();
        @$dom->loadHTML('<meta charset="utf-8">'.$html);
        $xpath = new \DOMXPath($dom);
        self::assertSame('0', $xpath->query('//input[@name="templates[admin][enabled]"]')->item(0)->getAttribute('value'));
        self::assertSame('1', $xpath->query('//input[@name="templates[requester][enabled]"]')->item(0)->getAttribute('value'));
        foreach (BookingNotificationSettings::AUDIENCES as $audience) {
            self::assertSame('0', $xpath->query('//input[@name="templates['.$audience.'][customDelivery]"]')->item(0)->getAttribute('value'));
            self::assertSame(1, $xpath->query('//*[@id="notification-'.$audience.'-delivery-fields" and contains(concat(" ", @class, " "), " hidden ")]')->length);
        }
        self::assertSame(0, $xpath->query('//input[@name="templates[admin][events][]"][@checked]')->length);
        self::assertSame(1, $xpath->query('//input[@name="templates[requester][events][]"][@checked][@value="confirmed"]')->length);
        self::assertSame(14, $xpath->query('//input[@type="checkbox"]')->length);
        foreach (BookingNotificationSettings::AUDIENCES as $audience) {
            foreach (['status', 'rescheduled'] as $variant) {
                $section = '//*[@data-notification-audience="'.$audience.'"]//section[@data-notification-template="'.$variant.'" and not(@hidden)]';
                self::assertSame(1, $xpath->query($section.'//button[@data-notification-preview]')->length);
                self::assertSame(1, $xpath->query($section.'//iframe')->length);
                self::assertSame(2, $xpath->query($section.'//button[@data-message-format]')->length);
                self::assertSame(1, $xpath->query($section.'//textarea[@name and @data-message-source]')->length);
                self::assertSame(1, $xpath->query($section.'//*[@data-message-variable="formattedTime"]')->length);
                self::assertSame('rescheduled' === $variant ? 1 : 0, $xpath->query($section.'//*[@data-message-variable="previous.formattedTime"]')->length);
                self::assertSame('admin' === $audience ? 1 : 0, $xpath->query($section.'//*[@data-message-variable="cpEditUrl"]')->length);
                $offersChangedConfirmation = 'status' === $variant && 'requester' === $audience;
                self::assertSame('status' === $variant ? 4 + (int) $offersChangedConfirmation : 2, $xpath->query($section.'//option[@data-status]')->length);
                self::assertSame((int) $offersChangedConfirmation, $xpath->query($section.'//option[@value="confirmed-at-different-time" and @data-status="green"]')->length);
            }
        }
    }

    public function testMarkdownTemplatesRenderTwigBeforeFormattingAndKeepBookingDataLiteral(): void
    {
        $settings = new BookingNotificationSettings(['templates' => ['requester' => [
            'body' => 'Hello **{{ booking.customerName }}**',
            'bodyFormat' => 'markdown',
            'rescheduledBody' => '<p>{{ previous.formattedTime }}</p>',
            'rescheduledBodyFormat' => 'html',
        ]]]);
        self::assertTrue($settings->validate());
        $variables = BookingNotifications::sampleVariables('requester');
        $variables['booking']['customerName'] = '[example](https://example.test) <Alex>';
        $message = BookingNotifications::render($settings->getTemplates()['requester'], $variables);
        self::assertStringContainsString('<strong>', $message['htmlBody']);
        self::assertStringNotContainsString('<a ', $message['htmlBody']);
        self::assertStringNotContainsString('<Alex>', $message['htmlBody']);
        self::assertStringContainsString('[example](https://example.test) <Alex>', $message['body']);
        self::assertSame('html', $settings->getTemplates(true)['requester']['bodyFormat']);

        $settings->templates['requester']['rescheduledBodyFormat'] = 'invalid';
        self::assertFalse($settings->validate());
        self::assertTrue($settings->hasErrors('templates.requester.rescheduledBodyFormat'));
    }

    public function testIdenticalSubjectAndBodySourcesStillEscapeBookingInputAndNeverEvaluateItAsTwig(): void
    {
        $variables = BookingNotifications::sampleVariables('requester');
        $variables['booking']['customerName'] = "<script>alert(1)</script> {{ 7 * 7 }}\r\nBcc: injected@example.com";
        $message = BookingNotifications::render(['subject' => '{{ booking.customerName }}', 'body' => '{{ booking.customerName }}'], $variables);
        self::assertStringContainsString('&lt;script&gt;', $message['htmlBody']);
        self::assertStringNotContainsString('<script>', $message['htmlBody']);
        self::assertStringContainsString('{{ 7 * 7 }}', $message['htmlBody']);
        self::assertStringNotContainsString("\n", $message['subject']);
        self::assertSame('cp', $this->view->getTemplateMode());
    }

    public function testDefaultAudienceTemplatesAreDistinctAndIncludeTextAlternatives(): void
    {
        foreach (BookingNotificationSettings::AUDIENCES as $audience) {
            $message = BookingNotifications::render(BookingNotifications::defaults($audience), BookingNotifications::sampleVariables($audience));
            self::assertSame('Example Calendar — Requested', $message['subject']);
            self::assertStringContainsString('Alex Morgan', $message['body']);
            self::assertStringContainsString('Tuesday, October 13, 2026', $message['body']);
            self::assertStringContainsString('9:00–10:00am', $message['body']);
            self::assertStringContainsString('UTC-05:00', $message['body']);
            self::assertStringContainsString('only after confirmation', $message['body']);
            self::assertSame('admin' === $audience, str_contains($message['htmlBody'], 'View booking'));
            self::assertSame('admin' === $audience, str_contains($message['body'], 'alex@example.com'));
        }
    }

    public function testEveryStatusUsesTheCorrectTimezoneAndConditionalNotice(): void
    {
        $booking = $this->getMockBuilder(Booking::class)->disableOriginalConstructor()->onlyMethods(['getFieldLayout'])->getMock();
        $booking->method('getFieldLayout')->willReturn(new FieldLayout());
        $booking->customerName = 'Alex';
        $booking->startDate = new \DateTimeImmutable('2026-10-13T00:30:00Z');
        $booking->endDate = new \DateTimeImmutable('2026-10-13T01:30:00Z');
        $calendar = new CalendarModel(['name' => 'Clinic', 'type' => 'booking', 'scheduling' => ['timezone' => 'America/Winnipeg']]);
        foreach (Booking::statusOptions() as $handle => $label) {
            $booking->bookingStatus = $handle;
            $variables = BookingNotifications::variables($booking, $calendar, 'requester');
            self::assertSame('2026-10-12', $variables['date']);
            self::assertSame('19:30', $variables['startTime']);
            self::assertSame('Monday, October 12, 2026', $variables['formattedDate']);
            self::assertSame('7:30–8:30pm', $variables['formattedTime']);
            self::assertSame('UTC-05:00', $variables['timezoneOffset']);
            self::assertNull($variables['cpEditUrl']);
            $message = BookingNotifications::render(BookingNotifications::defaults('requester'), $variables);
            self::assertStringContainsString('Status: '.$label, $message['body']);
            self::assertSame(Booking::REQUESTED === $handle, str_contains($message['body'], 'only after confirmation'));
        }
    }

    public function testBookingEmailsUseTheSiteLanguageAndPreserveOffsetChanges(): void
    {
        $booking = $this->getMockBuilder(Booking::class)->disableOriginalConstructor()->onlyMethods(['getFieldLayout'])->getMock();
        $booking->method('getFieldLayout')->willReturn(new FieldLayout());
        $booking->startDate = new \DateTimeImmutable('2024-11-03T06:30:00Z');
        $booking->endDate = new \DateTimeImmutable('2024-11-03T07:30:00Z');
        $calendar = new CalendarModel(['name' => 'Studio', 'type' => 'booking', 'scheduling' => ['timezone' => 'America/Winnipeg']]);
        \Craft::$app->siteLanguage = 'nl-NL';
        $variables = BookingNotifications::variables($booking, $calendar, 'requester');
        self::assertSame('zondag 3 november 2024', $variables['formattedDate']);
        self::assertSame('01:30–01:30', $variables['formattedTime']);
        self::assertSame('UTC-05:00 → UTC-06:00', $variables['timezoneOffset']);
        self::assertSame('America/Winnipeg', $variables['timezone']);

        \Craft::$app->siteLanguage = 'en-US';
        $booking->startDate = new \DateTimeImmutable('2024-12-15T17:30:00Z');
        $booking->endDate = new \DateTimeImmutable('2024-12-15T18:30:00Z');
        $variables = BookingNotifications::variables($booking, $calendar, 'requester');
        self::assertSame('11:30am–12:30pm', $variables['formattedTime']);
        self::assertSame('UTC-06:00', $variables['timezoneOffset']);
    }

    public function testTemplateValidationChecksSyntaxWithoutRenderingOrAllowingSiteTemplates(): void
    {
        $settings = new BookingNotificationSettings(['templates' => ['admin' => ['subject' => '{{ booking.someCustomField }}', 'body' => '<p>Custom</p>']]]);
        self::assertTrue($settings->validate());
        $settings->templates['requester']['body'] = '{% if status %}';
        self::assertFalse($settings->validate());
        self::assertTrue($settings->hasErrors('templates.requester.body'));
        $settings->templates['requester']['body'] = '{% include "site-template" %}';
        self::assertFalse($settings->validate());
        self::assertTrue($settings->hasErrors('templates.requester.body'));
    }

    public function testStaffNotesAreExcludedFromCustomEmailsAndPreviews(): void
    {
        $booking = $this->getMockBuilder(Booking::class)->disableOriginalConstructor()->onlyMethods(['getSerializedFieldValues', 'getCpEditUrl'])->getMock();
        $booking->method('getSerializedFieldValues')->willReturn(['notes' => 'Private field value', 'publicQuestion' => 'Guest answer']);
        $booking->method('getCpEditUrl')->willReturn('https://example.test/admin/booking');
        $booking->customerName = 'Alex';
        $booking->notes = 'Private staff note';
        $booking->startDate = new \DateTimeImmutable('2026-10-13T14:00:00Z');
        $booking->endDate = new \DateTimeImmutable('2026-10-13T15:00:00Z');
        $calendar = new CalendarModel(['name' => 'Clinic', 'type' => 'booking', 'scheduling' => ['timezone' => 'America/Winnipeg']]);

        foreach (BookingNotificationSettings::AUDIENCES as $audience) {
            self::assertArrayNotHasKey('notes', BookingNotifications::variables($booking, $calendar, $audience)['booking']);
            self::assertArrayNotHasKey('notes', BookingNotifications::sampleVariables($audience)['booking']);
            $settings = new BookingNotificationSettings(['templates' => [$audience => [
                'subject' => '{{ booking.notes ?? status }}',
                'body' => '<p>{{ booking.publicQuestion }}</p>{{ booking.notes ?? "" }}{{ _context|json_encode }}',
            ]]]);
            $message = BookingNotifications::renderForBooking($booking, $calendar, $audience, $settings);
            self::assertSame('Requested', $message['subject']);
            self::assertStringContainsString('Guest answer', $message['htmlBody']);
            self::assertStringNotContainsString('Private staff note', $message['htmlBody']);
            self::assertStringNotContainsString('Private field value', $message['body']);
        }
        self::assertSame('Private staff note', $booking->notes);
    }

    public function testBlankFieldsUseDefaultsAndMalformedSettingsAreRejected(): void
    {
        $settings = new BookingNotificationSettings(['templates' => ['requester' => ['subject' => ' ', 'body' => '']]]);
        self::assertSame(BookingNotifications::defaults('requester'), $settings->getTemplates()['requester']);
        foreach ([['unknown' => []], ['admin' => 'invalid'], ['admin' => ['body' => []]], ['requester' => ['subject' => str_repeat('x', 1001)]]] as $templates) {
            $settings->templates = $templates;
            self::assertFalse($settings->validate());
            self::assertNotEmpty($settings->getTemplates());
        }
    }

    public function testDeclineReasonIsEscapedAndIncludedInCustomRequesterEmail(): void
    {
        $booking = $this->getMockBuilder(Booking::class)->disableOriginalConstructor()->onlyMethods(['getSerializedFieldValues', 'getCpEditUrl'])->getMock();
        $booking->method('getSerializedFieldValues')->willReturn([]);
        $booking->method('getCpEditUrl')->willReturn('https://example.test/admin/booking');
        $booking->startDate = new \DateTimeImmutable('2026-10-13T14:00:00Z');
        $booking->endDate = new \DateTimeImmutable('2026-10-13T15:00:00Z');
        $booking->bookingStatus = Booking::DECLINED;
        $booking->declineReasonMessage = 'Studio <A> is closed.';
        $calendar = new CalendarModel(['name' => 'Renamed studio', 'type' => 'booking', 'scheduling' => ['timezone' => 'UTC']]);
        $settings = new BookingNotificationSettings(['templates' => ['requester' => ['body' => '<html><body><p>Custom email</p></body></html>']]]);

        $message = BookingNotifications::renderForBooking($booking, $calendar, 'requester', $settings);
        self::assertStringContainsString('Studio &lt;A&gt; is closed.</p>', $message['htmlBody']);
        self::assertMatchesRegularExpression('~Studio &lt;A&gt; is closed\.</p>\s*</div>\s*</body>~', $message['htmlBody']);
        self::assertStringContainsString('Studio <A> is closed.', $message['body']);
        self::assertStringNotContainsString('is closed.', BookingNotifications::renderForBooking($booking, $calendar, 'admin', $settings)['body']);
        $booking->bookingStatus = Booking::REQUESTED;
        self::assertStringNotContainsString('is closed.', BookingNotifications::renderForBooking($booking, $calendar, 'requester', $settings)['body']);
    }

    public function testDefaultDeclineEmailShowsRedStatusAndAnOptionalReasonInsideItsCard(): void
    {
        $template = BookingNotifications::defaults('requester');
        $variables = BookingNotifications::sampleVariables('requester', Booking::DECLINED);
        $reason = 'The room is closed for maintenance.';

        $withReason = BookingNotifications::render($template, $variables, $reason);
        self::assertStringContainsString('color:#8d2031;font-weight:bold;">Declined</span>', $withReason['htmlBody']);
        self::assertMatchesRegularExpression('~Reason for decline</p>\s*<p[^>]*>The room is closed for maintenance\.</p>\s*</div>\s*</div>\s*$~', $withReason['htmlBody']);
        self::assertStringContainsString($reason, $withReason['body']);
        self::assertSame(1, substr_count($withReason['htmlBody'], $reason));

        $withoutReason = BookingNotifications::render($template, $variables);
        self::assertStringContainsString('>Declined</span>', $withoutReason['htmlBody']);
        self::assertStringNotContainsString('Reason for decline', $withoutReason['htmlBody']);
        self::assertStringNotContainsString('calendar:decline-reason', $withoutReason['htmlBody']);
    }

    public function testBothDefaultTemplatesUseTheBookingStatusColors(): void
    {
        $colors = [
            Booking::REQUESTED => ['#fff0c2', '#765100'],
            Booking::CONFIRMED => ['#dff4e8', '#176044'],
            Booking::DECLINED => ['#fce8eb', '#8d2031'],
        ];
        foreach (BookingNotificationSettings::AUDIENCES as $audience) {
            $cancellationColors = 'requester' === $audience ? ['#fbe5df', '#922c23'] : ['#e9eef5', '#435369'];
            foreach ($colors + [Booking::CANCELLED => $cancellationColors] as $status => [$background, $foreground]) {
                $variables = BookingNotifications::sampleVariables($audience, $status);
                $message = BookingNotifications::render(BookingNotifications::defaults($audience), $variables);
                self::assertStringContainsString(
                    "background-color:{$background};color:{$foreground};font-weight:bold;\">".Booking::statusOptions()[$status].'</span>',
                    $message['htmlBody'],
                );
            }
        }
    }

    public function testCancellationEmailOnlyShowsTheSavedReasonToTheRequester(): void
    {
        $booking = $this->getMockBuilder(Booking::class)->disableOriginalConstructor()->onlyMethods(['getSerializedFieldValues', 'getCpEditUrl'])->getMock();
        $booking->method('getSerializedFieldValues')->willReturn([]);
        $booking->method('getCpEditUrl')->willReturn('https://example.test/admin/booking');
        $booking->startDate = new \DateTimeImmutable('2026-10-13T14:00:00Z');
        $booking->endDate = new \DateTimeImmutable('2026-10-13T15:00:00Z');
        $booking->bookingStatus = Booking::CANCELLED;
        $calendar = new CalendarModel(['name' => 'Studio', 'type' => 'booking', 'scheduling' => ['timezone' => 'UTC']]);
        $settings = new BookingNotificationSettings();

        self::assertStringNotContainsString('Reason for cancellation', BookingNotifications::renderForBooking($booking, $calendar, 'requester', $settings)['htmlBody']);
        $booking->cancellationReasonMessage = 'Studio <A> will be closed for maintenance.';
        $requester = BookingNotifications::renderForBooking($booking, $calendar, 'requester', $settings);
        self::assertStringContainsString('background-color:#fbe5df;color:#922c23;', $requester['htmlBody']);
        self::assertStringContainsString('background-color:#fff3f0;', $requester['htmlBody']);
        self::assertStringContainsString('Reason for cancellation', $requester['htmlBody']);
        self::assertStringContainsString('Studio &lt;A&gt; will be closed for maintenance.', $requester['htmlBody']);
        self::assertStringContainsString($booking->cancellationReasonMessage, $requester['body']);
        self::assertStringNotContainsString('Reason for cancellation', BookingNotifications::renderForBooking($booking, $calendar, 'admin', $settings)['htmlBody']);
    }

    public function testRescheduledEmailFormatsEachResourceInItsOwnTimezoneAndShowsTheNewTimeFirst(): void
    {
        $booking = $this->getMockBuilder(Booking::class)->disableOriginalConstructor()->onlyMethods(['getSerializedFieldValues'])->getMock();
        $booking->method('getSerializedFieldValues')->willReturn([]);
        $booking->calendarId = 2;
        $booking->bookingStatus = Booking::CONFIRMED;
        $booking->customerName = 'Alex';
        $booking->startDate = new \DateTimeImmutable('2026-10-14T14:00:00Z');
        $booking->endDate = new \DateTimeImmutable('2026-10-14T15:00:00Z');
        $newCalendar = new CalendarModel(['id' => 2, 'name' => 'Studio', 'type' => 'booking', 'scheduling' => ['timezone' => 'America/Winnipeg']]);
        $oldCalendar = new CalendarModel(['id' => 1, 'name' => 'Workshop <A>', 'type' => 'booking', 'scheduling' => ['timezone' => 'America/New_York']]);
        $calendars = $this->createMock(CalendarsService::class);
        $calendars->method('getCalendarById')->with(1)->willReturn($oldCalendar);
        $previousPlugin = Calendar::getInstance();
        $plugin = (new \ReflectionClass(Calendar::class))->newInstanceWithoutConstructor();
        $plugin->set('calendars', $calendars);
        Calendar::setInstance($plugin);

        try {
            $previous = ['calendarId' => 1, 'startDate' => '2026-10-13 14:00:00', 'endDate' => '2026-10-13 15:00:00'];
            $settings = new BookingNotificationSettings(['templates' => ['requester' => ['subject' => 'Existing custom subject']]]);
            $email = BookingNotifications::renderForBooking($booking, $newCalendar, 'requester', $settings, $previous);
            self::assertSame('Booking rescheduled — Studio', $email['subject']);
            self::assertMatchesRegularExpression('/New date and time\s+Studio\s+Wednesday, October 14, 2026\s+9:00–10:00am · UTC-05:00.*Previous date and time\s+Workshop <A>\s+Tuesday, October 13, 2026\s+10:00–11:00am · UTC-04:00/s', $email['body']);
            self::assertStringContainsString('Workshop &lt;A&gt;', $email['htmlBody']);

            $settings->templates['requester']['rescheduledSubject'] = '{{ previous.calendarName }} → {{ calendar.name }}';
            $settings->templates['requester']['rescheduledBody'] = '<p>{{ formattedTime }} (was {{ previous.formattedTime }})</p>';
            self::assertTrue($settings->validate());
            $email = BookingNotifications::renderForBooking($booking, $newCalendar, 'requester', $settings, $previous);
            self::assertSame('9:00–10:00am (was 10:00–11:00am)', $email['body']);
            self::assertSame('Existing custom subject', $settings->getTemplates()['requester']['subject']);

            $email = BookingNotifications::renderForBooking($booking, $newCalendar, 'requester', $settings, $previous + ['bookingStatus' => Booking::REQUESTED]);
            self::assertSame('Existing custom subject', $email['subject']);
            self::assertMatchesRegularExpression('/Confirmed date and time\s+Studio\s+Wednesday, October 14, 2026\s+9:00–10:00am · UTC-05:00.*Originally requested date and time\s+Workshop <A>\s+Tuesday, October 13, 2026\s+10:00–11:00am · UTC-04:00/s', $email['body']);
            self::assertStringNotContainsString('Originally requested', BookingNotifications::renderForBooking($booking, $newCalendar, 'requester', $settings)['body']);
        } finally {
            Calendar::setInstance($previousPlugin);
        }
    }

    public function testDeliverySettingsAreValidatedNormalizedAndIndependentForEachAudience(): void
    {
        $settings = new BookingNotificationSettings(['templates' => [
            'admin' => ['fromEmail' => ' sender@example.com ', 'fromName' => ' Room bookings ', 'replyTo' => ' replies@example.com ', 'cc' => "First@example.com, second@example.com\nfirst@example.com", 'bcc' => ' private@example.com '],
            'requester' => ['fromName' => 'Customer care'],
        ]]);
        self::assertTrue($settings->validate());
        self::assertSame(['fromEmail' => 'sender@example.com', 'fromName' => 'Room bookings', 'replyTo' => 'replies@example.com', 'cc' => ['First@example.com', 'second@example.com'], 'bcc' => ['private@example.com']], $settings->getDeliverySettings('admin'));
        self::assertSame(['fromEmail' => null, 'fromName' => 'Customer care', 'replyTo' => null, 'cc' => [], 'bcc' => []], $settings->getDeliverySettings('requester'));

        $defaults = new BookingNotificationSettings();
        self::assertTrue($defaults->validate());
        self::assertFalse($defaults->usesCustomDelivery('admin'));

        $settings->templates['admin']['customDelivery'] = '';
        self::assertTrue($settings->validate());
        self::assertFalse($settings->templates['admin']['customDelivery']);
        self::assertSame($defaults->getDeliverySettings('admin'), $settings->getDeliverySettings('admin'));
        self::assertSame(' sender@example.com ', $settings->templates['admin']['fromEmail']);
        self::assertSame('Customer care', $settings->getDeliverySettings('requester')['fromName']);

        $settings->templates['admin']['customDelivery'] = '1';
        self::assertTrue($settings->validate());
        self::assertSame('sender@example.com', $settings->getDeliverySettings('admin')['fromEmail']);
    }

    public function testDeliverySettingsRejectInvalidAddressesHeaderInjectionAndTwig(): void
    {
        foreach ([
            ['fromEmail', 'invalid'], ['replyTo', 'Name <sender@example.com>'],
            ['fromEmail', "sender@example.com\r\nBcc: evil@example.com"],
            ['fromName', "Name\nBcc: evil@example.com"], ['fromName', "Name\0"],
            ['cc', 'valid@example.com, 0'], ['bcc', 'valid@example.com, invalid'],
            ['fromEmail', '{{ booking.customerEmail }}'], ['bcc', ['invalid']],
            ['fromName', str_repeat('x', 256)], ['cc', str_repeat('x', 10001)],
            ['bcc', implode(',', array_map(static fn ($i) => 'person'.$i.'@example.com', range(1, 101)))],
        ] as [$field, $value]) {
            $settings = new BookingNotificationSettings(['templates' => ['admin' => [$field => $value]]]);
            self::assertFalse($settings->validate(), $field);
            self::assertTrue($settings->hasErrors('templates.admin.'.$field));
            self::assertSame(\in_array($field, ['cc', 'bcc'], true) ? [] : null, $settings->getDeliverySettings('admin')[$field]);
        }
        $settings = new BookingNotificationSettings(['templates' => ['admin' => ['fromName' => '{{ calendar.name }}']]]);
        self::assertTrue($settings->validate());
        self::assertSame('{{ calendar.name }}', $settings->getDeliverySettings('admin')['fromName']);
    }

    public function testBadImportedTemplatesFallBackToTheMatchingAudienceDefault(): void
    {
        $booking = $this->getMockBuilder(Booking::class)->disableOriginalConstructor()->onlyMethods(['getFieldLayout'])->getMock();
        $booking->method('getFieldLayout')->willReturn(new FieldLayout());
        $booking->customerName = 'Alex';
        $booking->startDate = new \DateTimeImmutable('2026-10-13T14:00:00Z');
        $booking->endDate = new \DateTimeImmutable('2026-10-13T15:00:00Z');
        $calendar = new CalendarModel(['name' => 'Clinic', 'type' => 'booking', 'scheduling' => ['timezone' => 'America/Winnipeg']]);
        $settings = new BookingNotificationSettings(['templates' => ['requester' => ['body' => '{{ removed_variable }}']]]);
        $message = BookingNotifications::renderForBooking($booking, $calendar, 'requester', $settings);
        self::assertSame('Clinic — Requested', $message['subject']);
        self::assertStringContainsString('Your booking', $message['htmlBody']);
    }
}
