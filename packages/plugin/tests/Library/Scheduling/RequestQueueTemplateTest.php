<?php

namespace Solspace\Tests\Unit\Calendar\Library\Scheduling;

use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Models\SettingsModel;
use Solspace\Calendar\Twig\Extensions\CalendarGlobalExtension;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/** @coversNothing */
class RequestQueueTemplateTest extends TestCase
{
    public function testQueueOffersConfirmOnlyForAvailableTimesAndPreservesModerationSnapshots(): void
    {
        $twig = $this->environment();
        $output = $twig->render('calendar/bookings/requests', $this->variables());
        $dom = new \DOMDocument();
        @$dom->loadHTML($output);
        $xpath = new \DOMXPath($dom);
        self::assertSame(1, $xpath->query('//tr[@data-request-id="1"]//button[@data-request-status="confirmed"]')->length);
        self::assertSame(0, $xpath->query('//tr[@data-request-id="2"]//button[@data-request-status="confirmed"]')->length);
        foreach ([1 => 'Confirm', 2 => 'Choose a time'] as $id => $primaryAction) {
            $row = '//tr[@data-request-id="'.$id.'"]';
            $actions = $row.'//div[contains(@class, "request-row-actions")]';
            $buttons = $xpath->query($actions.'/button');
            $labels = array_map(static fn (\DOMNode $button) => trim($button->textContent), iterator_to_array($buttons));
            self::assertSame([$primaryAction, 'Decline'], $labels);
            self::assertSame(1, $xpath->query($row.'//button[@class="request-customer"][@data-request-review]')->length);
            self::assertSame(1, $xpath->query($actions.'/button[@data-request-status="declined"]')->length);
        }
        self::assertSame(0, $xpath->query('//tr[contains(@class, "request-unavailable")]')->length);
        self::assertSame(1, $xpath->query('//input[@data-request-select-all]')->length);
        self::assertSame(2, $xpath->query('//input[@data-request-select][not(@disabled)]')->length);
        self::assertSame(2, $xpath->query('//*[@data-request-bulk-actions][@hidden]/button[@data-request-bulk-status]')->length);
        self::assertSame('2026-10-12T14:00:00+00:00', $xpath->query('//tr[@data-request-id="1"]')->item(0)->getAttribute('data-original-start'));
        self::assertSame(1, $xpath->query('//th[@aria-sort="ascending"]')->length);
        self::assertSame('calendar/bookings/requests', $xpath->query('//nav/ul/li[1]/a')->item(0)->getAttribute('href'));
        self::assertSame('sel', $xpath->query('//nav/ul/li[1]/a')->item(0)->getAttribute('class'));
        self::assertStringContainsString('Needs attention', $output);
        self::assertStringNotContainsString('<script>alert', $output);
        self::assertStringContainsString('&lt;script&gt;', $output);
        self::assertSame(1, $xpath->query('//span[@data-booking-request-count][not(@hidden)]')->length);
    }

    public function testReviewRendersNotesAndEveryStaticFieldTab(): void
    {
        $twig = $this->environment();
        $variables = $this->variables();
        $booking = $variables['bookings'][0];
        $booking->notes = '<script>alert(1)</script>';
        $booking->fieldLayout = new class {
            public function createForm($element, bool $static): object
            {
                self::assertStatic($static);

                return (object) ['tabs' => [(object) ['name' => 'First', 'content' => '<div>First field value</div>'], (object) ['name' => 'Second', 'content' => '<div>Second field value</div>']]];
            }

            private static function assertStatic(bool $value): void
            {
                TestCase::assertTrue($value);
            }
        };
        foreach ([false, true] as $unavailable) {
            $output = $twig->render('calendar/bookings/_request-review', $variables + ['booking' => $booking, 'unavailable' => $unavailable, 'containerId' => 'cp-screen-demo']);
            self::assertStringContainsString('First field value', $output);
            self::assertStringContainsString('Second field value', $output);
            self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $output);
            self::assertStringContainsString('name="originalEndDate" value="2026-10-12T14:30:00+00:00"', $output);
            self::assertStringContainsString('document.getElementById("cp-screen-demo")', $output);
            $dom = new \DOMDocument();
            @$dom->loadHTML($output);
            $xpath = new \DOMXPath($dom);
            $warning = $xpath->query('//*[@data-request-warning]')->item(0);
            self::assertSame(!$unavailable, str_contains($warning->getAttribute('class'), 'hidden'));
            self::assertStringContainsString('Choose another available time or decline this request.', $warning->textContent);
            self::assertSame(3, $xpath->query('//dl[@class="request-summary"]/div')->length);
            $availability = $xpath->query('//*[contains(@class, "request-summary-availability")]')->item(0);
            self::assertSame($unavailable ? 'Unavailable' : 'Available', trim($availability->textContent));
            self::assertSame($unavailable ? 'alert' : 'check', $xpath->query('./span', $availability)->item(0)->getAttribute('data-icon'));
            self::assertSame('<script>Customer</script>', $xpath->query('//*[@class="request-review-customer"]/h2')->item(0)->textContent);
            $notes = $xpath->query('//section[contains(@class, "request-review-fields")]/following-sibling::section[contains(@class, "booking-staff-notes")]');
            self::assertSame(1, $notes->length);
            self::assertStringContainsString('Staff only', $notes->item(0)->textContent);
            self::assertSame(2, $xpath->query('//section[contains(@class, "request-review-fields")]//div[@class="flex-fields"]')->length);
            $alternative = $xpath->query('//button[@data-request-alternative]')->item(0);
            self::assertSame('cp-screen-demo-time-picker', $alternative->getAttribute('aria-controls'));
            self::assertSame($unavailable ? 'true' : 'false', $alternative->getAttribute('aria-expanded'));
            self::assertSame($unavailable ? '' : 'hidden', $xpath->query('//*[@data-request-time-picker]')->item(0)->getAttribute('class'));
        }
    }

    public function testReviewOpensOnTheProposedDateInTheResourceTimezone(): void
    {
        $variables = $this->variables();
        $output = $this->environment()->render('calendar/bookings/_request-review', $variables + [
            'booking' => $variables['bookings'][0],
            'unavailable' => false,
            'containerId' => 'cp-screen-demo',
            'proposedStart' => new \DateTimeImmutable('2026-10-14T01:30:00+02:00'),
        ]);
        self::assertStringContainsString('data-request-time-picker class=""', $output);
        self::assertStringContainsString('value="2026-10-13" data-request-date', $output);
        self::assertStringContainsString('loadSlots("2026-10-14T01:30:00+02:00")', $output);
        self::assertStringContainsString('name="originalStartDate" value="2026-10-12T14:00:00+00:00"', $output);
        self::assertStringContainsString('name="start" value=""', $output);
    }

    public function testDeclineEmailNoticeRequiresAnEnabledTriggerAndARequesterAddress(): void
    {
        $twig = $this->environment();
        $variables = $this->variables();
        $variables['bookings'][1]->customerEmail = '';
        foreach ([false, true] as $enabled) {
            $variables['requesterDeclineEmailEnabled'] = $enabled;
            $dom = new \DOMDocument();
            @$dom->loadHTML($twig->render('calendar/bookings/requests', $variables));
            $xpath = new \DOMXPath($dom);
            self::assertSame((int) $enabled, $xpath->query('//tr[@data-request-id="1"][@data-requester-decline-email]')->length);
            self::assertSame(0, $xpath->query('//tr[@data-request-id="2"][@data-requester-decline-email]')->length);

            foreach ($variables['bookings'] as $booking) {
                $review = $twig->render('calendar/bookings/_request-review', $variables + ['booking' => $booking, 'unavailable' => false, 'containerId' => 'cp-screen-demo']);
                $emailCount = (int) ($enabled && $booking->customerEmail !== '');
                self::assertStringContainsString('const emailCount = '.$emailCount.';', $review);
            }
        }
    }

    public function testCustomResourceNamesAppearInFiltersAndReviewAndStayEscaped(): void
    {
        $twig = $this->environment();
        $variables = $this->variables();
        $settings = new SettingsModel(['bookingResourceLabelSingular' => 'Dining Hall', 'bookingResourceLabelPlural' => 'Dining Halls']);
        $variables['craft']['calendar']['bookingResourceLabels'] = $settings->getBookingResourceLabels();
        $queue = $twig->render('calendar/bookings/requests', $variables);
        self::assertStringContainsString('aria-label="Dining Halls"', $queue);
        self::assertStringContainsString('>All Dining Halls</span>', $queue);
        self::assertStringContainsString('>Dining Hall</button>', $queue);
        $review = $twig->render('calendar/bookings/_request-review', $variables + ['booking' => $variables['bookings'][0], 'unavailable' => false, 'containerId' => 'cp-screen-demo']);
        self::assertStringContainsString('<dt>Dining Hall</dt>', $review);
        self::assertStringNotContainsString('aria-label="Calendar"', $review);
        $settings->bookingResourceLabelSingular = '<script>alert(1)</script>';
        $settings->bookingResourceLabelPlural = '<b>Staff</b>';
        $variables['craft']['calendar']['bookingResourceLabels'] = $settings->getBookingResourceLabels();
        $queue = $twig->render('calendar/bookings/requests', $variables);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;</button>', $queue);
        self::assertStringContainsString('All &lt;b&gt;Staff&lt;/b&gt;</span>', $queue);
        self::assertStringNotContainsString('<b>Staff</b>', $queue);
    }

    public function testReadersCannotModerateAndModeratorsWithoutRescheduleKeepTheOriginalResource(): void
    {
        $twig = $this->environment();
        $variables = $this->variables();
        $variables['bookingPermissions'][7] = array_fill_keys(array_keys(Calendar::BOOKING_PERMISSIONS), false);
        $variables['bookingPermissions'][7]['view'] = true;
        $output = $twig->render('calendar/bookings/requests', $variables);
        self::assertStringNotContainsString('data-request-status="confirmed"', $output);
        $readDom = new \DOMDocument();
        @$readDom->loadHTML($output);
        self::assertSame(0, (new \DOMXPath($readDom))->query('//button[@data-request-review or @data-request-status]')->length);
        self::assertStringContainsString('View Booking', $output);
        $variables['bookingPermissions'][7]['status'] = true;
        $review = $twig->render('calendar/bookings/_request-review', $variables + ['booking' => $variables['bookings'][0], 'unavailable' => false, 'containerId' => 'cp-screen-demo']);
        $dom = new \DOMDocument();
        @$dom->loadHTML($review);
        $xpath = new \DOMXPath($dom);
        self::assertSame(1, $xpath->query('//select[@data-request-calendar]/option[@value="7"][@selected]')->length);
        self::assertSame(1, $xpath->query('//button[@data-request-alternative][contains(@class, "hidden")]')->length);
    }

    public function testSpamSlideoutShowsEscapedDetailsAndWarnsOnlyForUnavailableTimes(): void
    {
        $twig = $this->environment();
        $variables = $this->variables();
        $booking = (array) $variables['bookings'][0];
        $booking['notes'] = '<script>Notes</script>';
        $booking['fields'] = [];
        $booking['reason'] = 'Flagged by spam protection';
        $variables += ['booking' => $booking, 'calendar' => $variables['calendars'][7], 'publicFields' => [], 'canRestore' => true];

        $unavailable = $twig->render('calendar/bookings/_spam-review', $variables + ['unavailable' => true]);
        self::assertStringContainsString('The requested time is no longer available.', $unavailable);
        self::assertStringContainsString('Flagged by spam protection', $unavailable);
        self::assertStringContainsString('data-spam-slot-picker', $unavailable);
        self::assertStringContainsString('&lt;script&gt;Notes&lt;/script&gt;', $unavailable);
        self::assertStringNotContainsString('<script>Notes</script>', $unavailable);

        $available = $twig->render('calendar/bookings/_spam-review', $variables + ['unavailable' => false]);
        self::assertStringNotContainsString('The requested time is no longer available.', $available);
        self::assertStringNotContainsString('data-spam-slot-picker', $available);

        $readOnly = $twig->render('calendar/bookings/_spam-review', array_replace($variables, ['unavailable' => true, 'canRestore' => false]));
        self::assertStringContainsString('The requested time is no longer available.', $readOnly);
        self::assertStringNotContainsString('data-spam-slot-picker', $readOnly);
    }

    public function testEmptyQueueHasNoModerationControlsAndHidesZeroCount(): void
    {
        $variables = $this->variables();
        $variables['bookings'] = [];
        $variables['total'] = $variables['bookingRequestCount'] = 0;
        $output = $this->environment()->render('calendar/bookings/requests', $variables);
        self::assertStringContainsString('No booking requests found.', $output);
        self::assertStringNotContainsString('data-request-status="confirmed"', $output);
        self::assertStringContainsString('data-booking-request-count hidden', $output);
    }

    public function environment(): Environment
    {
        $root = __DIR__.'/../../../src/templates/';
        $templates = [];
        foreach (['requests', '_requests-list', '_requests-js', '_requests-css', '_request-availability-css', '_confirm-booking-decision-js', '_booking-decision-css', '_request-review', '_request-review-summary', '_request-review-summary-css', '_selected-slot-css', '_booking-time-comparison-css', '_staff-notes-css', '_staff-notes-badge', '_review-staff-notes', '_spam-review', '_calendar-picker', '_calendar-picker-js', '_calendar-picker-css', '_status-colors-css', '_decline-button-css', '_nav'] as $name) {
            $templates['calendar/bookings/'.$name] = str_replace(['{% js %}', '{% endjs %}', '{% css %}', '{% endcss %}'], ['{% block scripts %}', '{% endblock %}', '{% block styles %}', '{% endblock %}'], file_get_contents($root.'bookings/'.$name.'.twig'));
        }
        foreach (['_index-table-css', '_index-page-range'] as $name) {
            $templates['calendar/_components/'.$name] = file_get_contents($root.'_components/'.$name.'.twig');
        }
        $templates['calendar/layouts/_bookings'] = file_get_contents($root.'layouts/_bookings.twig');
        $templates['calendar/layouts/_layoutWithoutSettings'] = '<aside>{% block sidebar %}{% endblock %}</aside>{% block toolbar %}{% endblock %}{% block main %}{% endblock %}<script>{% block scripts %}{% endblock %}</script><style>{% block styles %}{% endblock %}</style>';
        $templates['_includes/forms'] = <<<'TWIG'
            {% macro selectize(config) %}<select id="{{ config.id }}" name="{{ config.name }}">{% for option in config.options %}<option value="{{ option.value }}"{{ option.value == config.value ? ' selected' }}>{{ option.label }}</option>{% endfor %}</select>{% endmacro %}
            {% macro text(config) %}<input type="{{ config.type }}" name="{{ config.name }}" value="{{ config.value }}">{% endmacro %}
            {% macro textField(config) %}<label>{{ config.label }}<input type="{{ config.type }}" value="{{ config.value }}" data-request-date></label>{% endmacro %}
            {% macro checkbox(config) %}<input id="{{ config.id }}" type="checkbox"{{ config.checked|default(false) ? ' checked' }}{{ config.disabled|default(false) ? ' disabled' }}{% for name, value in config.inputAttributes.data %} data-{{ name }}="{{ value }}"{% endfor %}><label for="{{ config.id }}">{{ config.label|default('') }}</label>{% endmacro %}
            TWIG;
        $twig = new Environment(new ArrayLoader($templates), ['strict_variables' => true]);
        $twig->addGlobal('view', new class {
            public function registerAssetBundle(string $bundle): void {}
        });
        foreach ((new CalendarGlobalExtension())->getFilters() as $filter) {
            $twig->addFilter($filter);
        }
        $twig->addFilter(new TwigFilter('atom', static fn ($date) => $date->format('c')));
        $twig->addFilter(new TwigFilter('timestamp', static fn ($date) => $date->format('Y-m-d')));
        $twig->addFilter(new TwigFilter('t', static fn ($text) => $text));
        $twig->addFilter(new TwigFilter('date', static fn ($date, $format = 'Y-m-d', $timezone = 'UTC') => (new \DateTimeImmutable($date instanceof \DateTimeInterface ? $date->format('c') : $date))->setTimezone(new \DateTimeZone($timezone))->format($format === 'medium' ? 'Y-m-d' : $format)));
        $twig->addFilter(new TwigFilter('time', static fn ($date, $format = '', $timezone = 'UTC') => $date->setTimezone(new \DateTimeZone($timezone))->format('g:i a')));
        $twig->addFunction(new TwigFunction('cpUrl', static fn ($path, $params = []) => $path.($params ? '?'.http_build_query($params) : '')));

        $twig->addFunction(new TwigFunction('iconSvg', static fn ($icon) => 'lock' === $icon ? '<svg data-icon="lock"></svg>' : '', ['is_safe' => ['html']]));

        return $twig;
    }

    public function variables(): array
    {
        $bookings = [];
        foreach ([1, 2] as $id) {
            $bookings[] = (object) ['id' => $id, 'calendarId' => 7, 'customerName' => '<script>Customer</script>', 'customerEmail' => 'customer@example.test', 'startDate' => new \DateTimeImmutable('2026-10-12T14:00:00Z'), 'endDate' => new \DateTimeImmutable('2026-10-12T14:30:00Z'), 'dateCreated' => new \DateTimeImmutable('2026-10-11T01:00:00Z'), 'notes' => '', 'fieldLayout' => null, 'cpEditUrl' => 'calendar/bookings/'.$id];
        }

        return ['bookings' => $bookings, 'calendars' => [7 => ['id' => 7, 'name' => 'Studio', 'color' => '#2563eb', 'schedulingSettings' => ['timezone' => 'America/Winnipeg']]], 'calendarIds' => [7], 'calendarSelection' => 'all', 'availability' => 'all', 'search' => '', 'sort' => 'submitted-asc', 'page' => 1, 'total' => 2, 'bookingRequestCount' => 2, 'requesterDeclineEmailEnabled' => false, 'declineReasonOptions' => [], 'cancellationReasonOptions' => [], 'requesterCancellationEmailEnabled' => false, 'unavailableRequestIds' => [2 => true], 'bookingPermissions' => array_fill_keys([7, 8, 9], array_fill_keys(array_keys(Calendar::BOOKING_PERMISSIONS), true)), 'creatableCalendarIds' => [7, 8], 'bookingTimeFormat' => 'short', 'currentUser' => ['admin' => false], 'craft' => ['calendar' => ['bookingLabel' => 'Bookings', 'bookingResourceLabels' => (new SettingsModel())->getBookingResourceLabels()], 'app' => ['request' => ['isMobileBrowser' => false], 'config' => ['general' => ['allowAdminChanges' => false]]]]];
    }
}
