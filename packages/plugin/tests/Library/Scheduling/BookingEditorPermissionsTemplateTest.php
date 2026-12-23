<?php

namespace Solspace\Tests\Unit\Calendar\Library\Scheduling;

use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Elements\Booking;
use Twig\TwigFilter;
use Twig\TwigFunction;

/** @coversNothing */
class BookingEditorPermissionsTemplateTest extends TestCase
{
    public function testViewerAndDetailsOnlyEditorCannotChangeTimeOrStatus(): void
    {
        require_once __DIR__.'/RequestQueueTemplateTest.php';
        $fixture = new RequestQueueTemplateTest('testEmptyQueueHasNoModerationControlsAndHidesZeroCount');
        $twig = $fixture->environment();
        $twig->addFilter(new TwigFilter('datetime', static fn ($date) => $date->format('c')));
        $loader = $twig->getLoader();
        foreach (['edit', '_status-card', '_status-meta', '_status-relative-js', '_confirm-delete-js', '_confirm-delete-css', '_status-colors-css', '_calendar-picker-css', '_selected-slot-css', '_booking-time-comparison-css', '_staff-notes-css', '_staff-notes-badge'] as $name) {
            $loader->setTemplate('calendar/bookings/'.$name, str_replace(['{% js %}', '{% endjs %}', '{% css %}', '{% endcss %}'], ['{% block scripts %}', '{% endblock %}', '{% block styles %}', '{% endblock %}'], file_get_contents(__DIR__.'/../../../src/templates/bookings/'.$name.'.twig')));
        }
        $loader->setTemplate('calendar/bookings/_activity', str_replace(['{% css %}', '{% endcss %}'], ['<style>', '</style>'], file_get_contents(__DIR__.'/../../../src/templates/bookings/_activity.twig')));
        $loader->setTemplate('calendar/layouts/_layoutWithoutSettings', '{% block actionButton %}{% endblock %}{% block content %}{% endblock %}<script>{% block scripts %}{% endblock %}</script><style>{% block styles %}{% endblock %}</style>');
        $loader->setTemplate('_includes/forms', <<<'TWIG'
            {% macro selectize(config) %}<select id="{{ config.id }}" name="{{ config.name }}"{{ config.disabled ? ' disabled' }}>{% for option in config.options %}<option value="{{ option.value }}"{{ option.value == config.value ? ' selected' }}>{{ option.label }}</option>{% endfor %}</select>{% endmacro %}
            {% macro selectizeField(config) %}<select id="{{ config.id }}" name="{{ config.name }}"{{ config.disabled ? ' disabled' }}>{% for option in config.options %}<option value="{{ option.value }}"{{ option.value == config.value ? ' selected' }}>{{ option.label }}</option>{% endfor %}</select>{% endmacro %}
            {% macro textField(config) %}<input id="{{ config.id ?? '' }}" name="{{ config.name }}" value="{{ config.value }}"{{ (config.disabled ?? false) ? ' disabled' }}>{% endmacro %}
            {% macro textareaField(config) %}<textarea name="{{ config.name }}">{{ config.value }}</textarea>{% endmacro %}
            {% macro errorList(errors) %}{% endmacro %}
            {% macro checkbox(config) %}<input id="{{ config.id }}" type="checkbox">{% endmacro %}
            TWIG);
        foreach (['actionInput', 'csrfInput', 'redirectInput'] as $name) {
            $twig->addFunction(new TwigFunction($name, static fn (...$args) => ''));
        }
        $twig->addFunction(new TwigFunction('hiddenInput', static fn ($name, $value) => '<input type="hidden" name="'.$name.'" value="'.htmlspecialchars($value).'">', ['is_safe' => ['html']]));
        $booking = new class {
            public int $id = 1;
            public int $calendarId = 7;
            public string $bookingStatus = Booking::REQUESTED;
            public ?string $declineReasonLabel = null;
            public ?string $declineReasonMessage = null;
            public ?string $declineReasonIcon = null;
            public \DateTimeImmutable $startDate;
            public \DateTimeImmutable $endDate;
            public ?\DateTimeImmutable $statusChangedAt = null;
            public string $customerName = 'Customer';
            public string $customerEmail = 'customer@example.test';
            public string $notes = '';

            public function __construct()
            {
                $this->startDate = new \DateTimeImmutable('2026-10-12T14:00:00Z');
                $this->endDate = new \DateTimeImmutable('2026-10-12T14:30:00Z');
            }

            public function getErrors($attribute): array
            {
                return [];
            }

            public function hasErrors($attribute): bool
            {
                return false;
            }
        };
        $field = new class {
            public bool $static;

            public function formHtml($booking, $static): string
            {
                $this->static = $static;

                return '<div>Custom field</div>';
            }
        };
        foreach ([false, true] as $canEdit) {
            $variables = $fixture->variables() + ['booking' => $booking, 'now' => new \DateTimeImmutable(), 'statusOptions' => Booking::statusOptions(), 'fieldLayout' => ['tabs' => [['name' => 'Details', 'elements' => [$field]]]], 'originalStatus' => Booking::REQUESTED, 'canSaveBooking' => $canEdit, 'canChooseTime' => false, 'canChangeStatus' => false, 'canDeleteBooking' => false];
            $variables['activity'] = [
                ['type' => 'email', 'dateCreated' => $booking->endDate, 'data' => ['audience' => 'requester', 'notification' => 'confirmed', 'outcome' => 'failed']],
                ['type' => 'confirmed', 'dateCreated' => $booking->startDate, 'data' => ['source' => 'user', 'actor' => 'Jack <Staff>']],
            ];
            $output = $twig->render('calendar/bookings/edit', $variables);
            $dom = new \DOMDocument();
            @$dom->loadHTML($output);
            $xpath = new \DOMXPath($dom);
            self::assertSame(1, $xpath->query('//select[@id="booking-status"][@disabled]')->length);
            self::assertSame(1, $xpath->query('//select[@id="booking-calendar"][@disabled]')->length);
            self::assertSame(1, $xpath->query('//input[@name="calendarId"][@type="hidden"][@value="7"]')->length);
            self::assertSame(1, $xpath->query('//input[@name="bookingStatus"][@type="hidden"][@value="requested"]')->length);
            self::assertSame($canEdit ? 1 : 2, $xpath->query('//fieldset[@disabled]')->length);
            self::assertSame($canEdit ? 1 : 0, $xpath->query('//button[@type="submit"]')->length);
            self::assertSame(0, $xpath->query('//button[@id="booking-delete"]')->length);
            self::assertSame($canEdit ? 1 : 0, $xpath->query('//*[@id="booking-save-reminder" and not(text())]')->length);
            self::assertSame(!$canEdit, $field->static);
            self::assertSame(2, $xpath->query('//aside[@aria-labelledby="booking-activity-heading"]//li')->length);
            self::assertStringContainsString('Send failed', $output);
            self::assertStringContainsString('Jack &lt;Staff&gt;', $output);
        }

        $booking->bookingStatus = Booking::DECLINED;
        $booking->declineReasonLabel = 'Studio <A> is closed';
        $booking->declineReasonMessage = 'Please choose another date.';
        $variables['originalStatus'] = Booking::DECLINED;
        $output = $twig->render('calendar/bookings/edit', $variables);
        self::assertStringContainsString('Studio &lt;A&gt; is closed', $output);
        self::assertStringContainsString('Please choose another date.', $output);
        self::assertStringNotContainsString('class="booking-decline-reason-icon"', $output);
        $booking->declineReasonIcon = 'lock';
        self::assertStringContainsString('<span class="booking-decline-reason-icon" aria-hidden="true"><svg data-icon="lock"></svg></span>', $twig->render('calendar/bookings/edit', $variables));
        $variables['canChangeStatus'] = true;
        $variables['originalStatus'] = Booking::REQUESTED;
        $variables['statusReason'] = 'selected-reason';
        $dom = new \DOMDocument();
        @$dom->loadHTML($twig->render('calendar/bookings/edit', $variables));
        $xpath = new \DOMXPath($dom);
        self::assertSame('Unsaved changes', $xpath->query('//*[@id="booking-save-reminder"]')->item(0)->textContent);
        self::assertSame('Save & decline', $xpath->query('//*[@id="booking-save"]')->item(0)->textContent);
        self::assertSame('Studio <A> is closed', $xpath->query('//*[@data-pending-status-reason and not(@hidden)]//*[@data-reason-label]')->item(0)->textContent);
        self::assertSame('Please choose another date.', $xpath->query('//*[@data-pending-status-reason and not(@hidden)]//*[@data-reason-message]')->item(0)->textContent);
        $variables['originalStatus'] = Booking::DECLINED;
        @$dom->loadHTML($twig->render('calendar/bookings/edit', $variables));
        self::assertSame('', (new \DOMXPath($dom))->query('//*[@id="booking-save-reminder"]')->item(0)->textContent);
        self::assertSame('Save', (new \DOMXPath($dom))->query('//*[@id="booking-save"]')->item(0)->textContent);
        $booking->bookingStatus = Booking::REQUESTED;
        $variables['originalStatus'] = Booking::REQUESTED;
        $variables['statusReason'] = '';
        self::assertStringNotContainsString('Please choose another date.', $twig->render('calendar/bookings/edit', $variables));
        $variables['canChangeStatus'] = false;
        $variables['saveFailed'] = true;
        @$dom->loadHTML($twig->render('calendar/bookings/edit', $variables));
        $xpath = new \DOMXPath($dom);
        self::assertSame('Unsaved changes', $xpath->query('//*[@id="booking-save-reminder"]')->item(0)->textContent);
        self::assertSame('Save', $xpath->query('//*[@id="booking-save"]')->item(0)->textContent);
    }
}
