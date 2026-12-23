<?php

namespace Solspace\Tests\Unit\Calendar\Library\Scheduling;

use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Library\Scheduling\Schedule;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\SchedulingSettings;
use Solspace\Calendar\Models\SettingsModel;
use Solspace\Calendar\Twig\Extensions\CalendarGlobalExtension;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/** @coversNothing */
class SchedulingTemplateTest extends TestCase
{
    public function testCalendarTypePickerShowsOnlyTheSavedTypeWhenLocked(): void
    {
        $twig = new Environment(new ArrayLoader([
            'picker' => file_get_contents(__DIR__.'/../../../src/templates/calendars/_type-picker.twig'),
            '_includes/forms' => <<<'TWIG'
                {% macro errorList(errors) %}{% endmacro %}
                {% macro field(config, input) %}
                    <div id="{{ config.id }}-field" class="field{{ config.first ? ' first' }}" role="{{ config.fieldset ? 'group' }}" aria-labelledby="{{ config.id }}-label">
                        <div class="heading"><legend id="{{ config.id }}-label">{{ config.label }}</legend></div>
                        <div class="input">{{ input|raw }}</div>
                        {% if config.tip %}<p class="notice has-icon">{{ config.tip }}</p>{% endif %}
                    </div>
                {% endmacro %}
                TWIG,
        ]), ['strict_variables' => true]);
        $twig->addGlobal('craft', ['calendar' => ['pro' => true]]);
        $twig->addFilter(new TwigFilter('t', static fn ($message, $category, $params = []) => strtr($message, array_combine(array_map(static fn ($key) => '{'.$key.'}', array_keys($params)), $params))));

        $twig->addFunction(new TwigFunction('iconSvg', static fn ($icon) => '<svg data-icon="'.$icon.'"></svg>', ['is_safe' => ['html']]));
        foreach ([CalendarModel::TYPE_EVENTS, CalendarModel::TYPE_BOOKING] as $type) {
            foreach ([[null, false], [1, false], [1, true]] as [$id, $locked]) {
                $calendar = new CalendarModel(['id' => $id, 'type' => $type]);
                $output = $twig->render('picker', ['calendar' => $calendar, 'calendarTypeLocked' => $locked]);
                $dom = new \DOMDocument();
                @$dom->loadHTML($output);
                $xpath = new \DOMXPath($dom);
                self::assertSame('Calendar Type', $xpath->query('//*[@id="calendar-type-label"]')->item(0)->textContent);
                self::assertSame($locked ? 0 : 2, $xpath->query('//*[@role="group"][@aria-labelledby="calendar-type-label"]//input[@type="radio"]')->length);
                self::assertSame(0, $xpath->query('//input[@type="radio"][@disabled]')->length);
                $hidden = $xpath->query('//input[@type="hidden"][@name="type"]');
                self::assertSame($locked ? 1 : 0, $hidden->length);
                $infoTips = $xpath->query('//*[@id="calendar-type-field"]/div[@class="input"]/following-sibling::p[@class="notice has-icon"]');
                self::assertSame($id && !$locked ? 1 : 0, $infoTips->length);
                if ($locked) {
                    self::assertSame($type, $hidden->item(0)->getAttribute('value'));
                    self::assertSame($calendar->typeOptions()[$type], trim($xpath->query('//*[@class="calendar-type-locked-value"]')->item(0)->textContent));
                    self::assertSame(1, $xpath->query('//*[contains(@class, "calendar-type-locked-help")]//*[@data-icon="lock"]')->length);
                    self::assertSame(1, $xpath->query('//*[@class="calendar-type-locked-value"]//*[@data-icon="'.(CalendarModel::TYPE_EVENTS === $type ? 'calendar' : 'clock').'"]')->length);
                    self::assertStringContainsString('including items in Trash', $xpath->query('//*[contains(@class, "calendar-type-locked-help")]')->item(0)->textContent);
                } else {
                    self::assertSame($type, $xpath->query('//input[@type="radio"][@checked]')->item(0)->getAttribute('value'));
                    if ($id) {
                        self::assertStringContainsString('while this calendar is empty', $infoTips->item(0)->textContent);
                    }
                }
            }
        }

        foreach ([
            [true, ['events'], CalendarModel::TYPE_EVENTS, null, false],
            [true, ['bookings'], CalendarModel::TYPE_BOOKING, null, false],
            [true, ['events'], CalendarModel::TYPE_BOOKING, 1, true],
            [true, ['bookings'], CalendarModel::TYPE_EVENTS, 1, false],
            [false, ['events', 'bookings'], CalendarModel::TYPE_EVENTS, null, false],
        ] as [$pro, $features, $type, $id, $locked]) {
            $output = $twig->render('picker', [
                'calendar' => new CalendarModel(['id' => $id, 'type' => $type]),
                'calendarTypeLocked' => $locked,
                'craft' => ['calendar' => ['pro' => $pro, 'enabledCpFeatures' => $features]],
            ]);
            $dom = new \DOMDocument();
            @$dom->loadHTML($output);
            $xpath = new \DOMXPath($dom);
            self::assertSame($locked ? 1 : 0, $xpath->query('//*[@id="calendar-type-field"]')->length);
            self::assertSame(0, $xpath->query('//input[@type="radio"][@name="type"]')->length);
            $hidden = $xpath->query('//input[@type="hidden"][@name="type"]');
            self::assertSame(1, $hidden->length);
            self::assertSame($type, $hidden->item(0)->getAttribute('value'));
        }
    }

    public function testDayAndWeekSchedulesPreserveTheControlPanelViewObject(): void
    {
        $root = __DIR__.'/../../../src/templates/';
        $source = str_replace(
            ['{% js %}', '{% endjs %}', '{% css %}', '{% endcss %}'],
            ['{% block scripts %}', '{% endblock %}', '{% block styles %}', '{% endblock %}'],
            file_get_contents($root.'bookings/schedule.twig'),
        );
        $twig = new Environment(new ArrayLoader([
            'schedule' => $source,
            '_includes/forms' => <<<'TWIG'
                {% macro selectize(config) %}<select id="{{ config.id }}">{% for option in config.options %}<option value="{{ option.value }}"{% if option.value == config.value %} selected{% endif %}>{{ option.label }}</option>{% endfor %}</select>{% endmacro %}
                {% macro text(config) %}<input type="{{ config.type }}" value="{{ config.value }}">{% endmacro %}
                {% macro checkbox(config) %}<input id="{{ config.id }}" type="checkbox"{% if config.checked %} checked{% endif %}{% for name, value in config.inputAttributes.data %} data-{{ name }}="{{ value }}"{% endfor %}><label for="{{ config.id }}">{{ config.label }}</label>{% endmacro %}
                TWIG,
            'calendar/bookings/_request-warning' => file_get_contents($root.'bookings/_request-warning.twig'),
            'calendar/bookings/_request-warning-css' => file_get_contents($root.'bookings/_request-warning-css.twig'),
            'calendar/bookings/_combined-day' => file_get_contents($root.'bookings/_combined-day.twig'),
            'calendar/bookings/_schedule-options-js' => file_get_contents($root.'bookings/_schedule-options-js.twig'),
            'calendar/bookings/_schedule-js' => file_get_contents($root.'bookings/_schedule-js.twig'),
            'calendar/bookings/_schedule-tooltip-js' => file_get_contents($root.'bookings/_schedule-tooltip-js.twig'),
            'calendar/bookings/_schedule-drag-js' => file_get_contents($root.'bookings/_schedule-drag-js.twig'),
            'calendar/bookings/_confirm-move-js' => file_get_contents($root.'bookings/_confirm-move-js.twig'),
            'calendar/bookings/_booking-decision-css' => file_get_contents($root.'bookings/_booking-decision-css.twig'),
            'calendar/bookings/_schedule-booking-attributes' => file_get_contents($root.'bookings/_schedule-booking-attributes.twig'),
            'calendar/bookings/_schedule-booking-content' => file_get_contents($root.'bookings/_schedule-booking-content.twig'),
            'calendar/bookings/_status-colors-css' => file_get_contents($root.'bookings/_status-colors-css.twig'),
            'calendar/bookings/_calendar-picker' => file_get_contents($root.'bookings/_calendar-picker.twig'),
            'calendar/bookings/_calendar-picker-js' => file_get_contents($root.'bookings/_calendar-picker-js.twig'),
            'calendar/bookings/_calendar-picker-css' => file_get_contents($root.'bookings/_calendar-picker-css.twig'),
            'calendar/bookings/_nav' => file_get_contents($root.'bookings/_nav.twig'),
            'calendar/layouts/_bookings' => file_get_contents($root.'layouts/_bookings.twig'),
            'calendar/layouts/_layoutWithoutSettings' => "{{ view.getIsDeltaRegistrationActive() ? 'delta-active' : 'delta-inactive' }}{% block sidebar %}{% endblock %}{% block actionButton %}{% endblock %}{% block content %}{% endblock %}{% block scripts %}{% endblock %}{% block styles %}{% endblock %}",
        ]), ['strict_variables' => true]);
        foreach ((new CalendarGlobalExtension())->getFilters() as $filter) {
            $twig->addFilter($filter);
        }
        $twig->addFilter(new TwigFilter('t', static fn ($message, $category, $params = []) => strtr($message, array_combine(array_map(static fn ($key) => '{'.$key.'}', array_keys($params)), $params))));
        $twig->addFilter(new TwigFilter('time', static fn ($date) => ($date instanceof \DateTimeInterface ? $date : new \DateTimeImmutable($date))->format('H:i')));
        $twig->addFunction(new TwigFunction('cpUrl', static fn ($path, $params = []) => $path.'?'.http_build_query($params)));
        $twig->addFunction(new TwigFunction('iconSvg', static fn ($icon) => '<svg data-icon="'.$icon.'"></svg>', ['is_safe' => ['html']]));
        $view = new class {
            public function registerAssetBundle(string $bundle): void {}

            public function getIsDeltaRegistrationActive(): bool
            {
                return true;
            }
        };

        $twig->addGlobal('craft', ['calendar' => ['bookingLabel' => 'Bookings', 'bookingResourceLabels' => (new SettingsModel())->getBookingResourceLabels()]]);
        foreach (['combined', 'calendars'] as $scheduleLayout) {
            foreach (['day', 'week'] as $scheduleView) {
                foreach ([[7], [7, 8]] as $calendarIds) {
                    $calendarSelection = \count($calendarIds) === 2 ? 'all' : '7';
                    $calendars = [7 => ['id' => 7, 'name' => 'Meeting room', 'color' => '#2563eb', 'schedulingSettings' => new SchedulingSettings(['timezone' => 'America/Winnipeg', 'increment' => 0, 'duration' => 30])], 8 => ['id' => 8, 'name' => 'Studio', 'color' => '#008a5b', 'schedulingSettings' => new SchedulingSettings(['timezone' => 'Asia/Tokyo', 'increment' => 30, 'duration' => 30, 'notificationEmail' => 'staff@example.test'])]];
                    $columns = array_map(static fn ($id) => ['calendar' => $calendars[$id], 'bookings' => [['booking' => (object) ['id' => $id + 93, 'bookingStatus' => 7 === $id ? 'requested' : 'confirmed', 'customerName' => 'Customer', 'customerEmail' => 7 === $id ? 'customer@example.test' : '', 'startDate' => new \DateTimeImmutable('2026-10-12T08:30:00-05:00'), 'endDate' => new \DateTimeImmutable('2026-10-12T09:00:00-05:00'), 'cpEditUrl' => 'calendar/bookings/'.($id + 93)], 'minute' => 510, 'length' => 30, 'label' => '8:30am - 9am', 'lane' => 0]], 'lanes' => 1, 'slots' => [480 => [['start' => '2026-10-12T08:00:00-05:00', 'label' => '8am - 8:30am', 'length' => 30]]]], $calendarIds);
                    $variables = [
                        'view' => $view,
                        'scheduleView' => $scheduleView,
                        'scheduleLayout' => $scheduleLayout,
                        'bookingPermissions' => array_fill_keys(range(1, 40), array_fill_keys(array_keys(Calendar::BOOKING_PERMISSIONS), true)), 'creatableCalendarIds' => [7, 8], 'bookingTimeFormat' => 'short',
                        'statusOptions' => ['requested' => 'Requested', 'confirmed' => 'Confirmed'],
                        'unavailableRequestIds' => [100 => true],
                        'requesterRescheduleEmailEnabled' => true, 'adminRescheduleEmailEnabled' => true,
                        'calendar' => $calendars[7],
                        'calendarId' => 7,
                        'calendarIds' => $calendarIds,
                        'calendarSelection' => $calendarSelection,
                        'displayTimezone' => 'America/Winnipeg',
                        'scheduleTimezone' => 'auto', 'automaticTimezone' => 'America/Winnipeg', 'timezoneOptions' => [['value' => 'America/Winnipeg', 'label' => 'Central Time'], ['value' => 'Asia/Tokyo', 'label' => 'Japan Time']],
                        'calendars' => $calendars,
                        'days' => [['date' => new \DateTimeImmutable('2026-10-12T00:00:00-05:00'), 'columns' => $columns, 'combined' => ['bookings' => array_map(static fn ($column) => $column['bookings'][0] + ['calendar' => $column['calendar'], 'lanes' => 1], $columns), 'overflow' => [], 'slots' => [480 => ['height' => 30, 'options' => array_map(static fn ($column) => $column['slots'][480][0] + ['calendar' => $column['calendar']], $columns)]]]]],
                        'date' => '2026-10-12',
                        'today' => '2026-10-14',
                        'scheduleDayFormat' => 'icu:MMM d',
                        'previous' => '2026-10-05',
                        'next' => '2026-10-19',
                        'currentUser' => ['admin' => false, 'id' => 7],
                        'craft' => ['calendar' => ['bookingLabel' => 'Bookings', 'bookingResourceLabels' => (new SettingsModel())->getBookingResourceLabels()], 'app' => ['language' => 'en-US', 'request' => ['isMobileBrowser' => false]]],
                    ];
                    $output = $twig->render('schedule', $variables);

                    $readOnly = $variables;
                    $readOnly['bookingPermissions'] = array_fill_keys([7, 8], array_fill_keys(array_keys(Calendar::BOOKING_PERMISSIONS), false));
                    $readOnly['creatableCalendarIds'] = [];
                    $readOnlyHtml = $twig->render('schedule', $readOnly);
                    $readDom = new \DOMDocument();
                    @$readDom->loadHTML($readOnlyHtml);
                    $readXpath = new \DOMXPath($readDom);
                    self::assertSame(0, $readXpath->query('//a[contains(@class, "booking-block")][@draggable="true"]')->length);
                    self::assertSame('Requested', $readXpath->query('//a[@data-booking-id="100"]//*[@class="booking-block-status-label"]')->item(0)->textContent);
                    self::assertSame(1, $readXpath->query('//a[@data-booking-id="100"]//svg[@data-icon="clock"]')->length);
                    self::assertSame(1, $readXpath->query('//a[@data-booking-id="100"][@data-booking-tooltip-time and not(@title)]')->length);
                    self::assertSame(1, $readXpath->query('//a[@data-booking-id="100"][@data-move-requester-email="true" and not(@data-move-admin-email)]')->length);
                    self::assertSame(1, $readXpath->query('//*[@id="booking-schedule-tooltip" and @role="tooltip" and @hidden]')->length);
                    if (\count($calendarIds) === 2) {
                        self::assertSame('Confirmed', $readXpath->query('//a[@data-booking-id="101"]//*[@class="booking-block-status-label"]')->item(0)->textContent);
                        self::assertSame(1, $readXpath->query('//a[@data-booking-id="101"]//svg[@data-icon="check"]')->length);
                        self::assertSame(1, $readXpath->query('//a[@data-booking-id="101"][@data-move-admin-email="true" and not(@data-move-requester-email)]')->length);
                    }
                    self::assertSame(0, $readXpath->query('//a[contains(@class, "booking-slot-target")]|//button[@data-booking-options]')->length);
                    self::assertGreaterThan(0, $readXpath->query('//span[contains(@class, "booking-slot-readonly")]')->length);
                    self::assertSame(1, $readXpath->query('//a[@data-booking-new][@hidden]')->length);
                    self::assertStringContainsString('Shaded times are unavailable. Select a booking to view its details.', $readOnlyHtml);
                    self::assertStringContainsString('Display timezone', $output);
                    self::assertStringContainsString('Automatic (', $output);
                    self::assertStringContainsString('id="booking-schedule-timezone"', $output);
                    self::assertStringContainsString('<option value="Asia/Tokyo">Japan Time</option>', $output);
                    self::assertStringContainsString('All bookings and available times are converted to this display timezone.', $output);
                    self::assertStringContainsString('Configured timezones: ', $output);
                    self::assertStringContainsString('(America/Winnipeg)', $output);
                    self::assertSame(\count($calendarIds) > 1, str_contains($output, '(Asia/Tokyo)'));
                    self::assertStringContainsString('delta-active', $output);
                    self::assertStringNotContainsString('window.confirm(', $output);
                    self::assertStringContainsString('<option value="'.$scheduleView.'" selected>', $output);
                    foreach (['2026-10-05', '2026-10-19', '2026-10-14'] as $navigationDate) {
                        self::assertStringContainsString('calendarIds='.$calendarSelection.'&amp;view='.$scheduleView.'&amp;layout='.$scheduleLayout.'&amp;timezone=auto&amp;date='.$navigationDate, $output);
                    }
                    self::assertStringContainsString('>Today</a>', $output);
                    self::assertStringContainsString('calendar/bookings/new?calendarId=7&amp;start=2026-10-12T08%3A00%3A00-05%3A00', $output);
                    self::assertStringContainsString('top:384px;--slot-height:24px;height:24px;', $output);
                    self::assertStringContainsString('class="booking-hour-label">00:00</div>', $output);
                    self::assertStringContainsString('class="booking-hour-label">23:00</div>', $output);
                    self::assertStringNotContainsString('start=2026-10-12T07', $output);
                    self::assertStringContainsString('data-booking-history="undo" disabled', $output);
                    self::assertStringContainsString('data-booking-history="redo" disabled', $output);
                    self::assertStringContainsString('M37 1 1 30l36 29V41', $output);
                    $dom = new \DOMDocument();
                    @$dom->loadHTML($output);
                    $xpath = new \DOMXPath($dom);
                    self::assertSame(1, $xpath->query('//nav[@class="booking-subnav"]//a[@aria-current="page"][span[normalize-space()="Schedule"]]')->length);
                    self::assertSame($scheduleLayout === 'combined' ? 1 : \count($calendarIds), $xpath->query('//*[contains(concat(" ", @class, " "), " booking-day-body ")]')->length);
                    self::assertStringContainsString('<option value="'.$scheduleLayout.'" selected>', $output);
                    self::assertSame(\count($calendarIds), $xpath->query('//input[@data-calendar-choice][@checked]')->length);
                    self::assertSame(1, $xpath->query('//a[@data-booking-id="100"]//*[@data-booking-request-warning][not(@hidden)]')->length);
                    self::assertSame('2026-10-12', $xpath->query('//*[contains(concat(" ", @class, " "), " booking-day-body ")]')->item(0)->getAttribute('data-date'));
                    $block = $xpath->query('//a[@data-booking-id="100"]')->item(0);
                    self::assertSame('30', $block->getAttribute('data-duration'));
                    self::assertSame('510', $block->getAttribute('data-start-minute'));
                    self::assertSame('2026-10-12', $block->getAttribute('data-start-date'));
                    self::assertSame('Meeting room', $block->getAttribute('data-calendar-name'));
                    self::assertStringContainsString('08:30', $block->getAttribute('data-original-time'));
                    if (\count($calendarIds) > 1) {
                        self::assertStringContainsString('calendar/bookings/new?calendarId=8&amp;start=', $output);
                        self::assertSame($scheduleLayout === 'combined' ? 0 : 2, $xpath->query('//*[@class="booking-resource-heading"]')->length);
                        self::assertSame($scheduleLayout === 'combined' ? 1 : 0, $xpath->query('//button[@data-booking-options]')->length);
                    }
                }
            }
        }
    }

    public function testCombinedDayUsesOneColumnAndOverflowLinksForFortyCalendars(): void
    {
        $columns = [];
        for ($id = 1; $id <= 40; ++$id) {
            $calendar = new CalendarModel(['id' => $id, 'name' => 'Room '.$id, 'color' => '#2563eb']);
            $columns[] = ['calendar' => $calendar, 'slots' => [540 => [['start' => '2026-10-12T09:00:00+00:00', 'length' => 60, 'label' => '9am - 10am']]], 'bookings' => [
                ['booking' => (object) ['id' => $id, 'bookingStatus' => \in_array($id, [1, 3], true) ? 'requested' : 'confirmed', 'cpEditUrl' => 'calendar/bookings/'.$id, 'customerName' => 'Customer '.$id, 'startDate' => new \DateTimeImmutable('2026-10-12T08:00:00Z'), 'endDate' => new \DateTimeImmutable('2026-10-12T09:00:00Z')], 'minute' => 480, 'length' => 60, 'label' => '8am - 9am'],
            ]];
        }
        $columns[0]['slots'][600] = [['start' => '2026-10-12T10:00:00+00:00', 'length' => 60, 'label' => '10am - 11am']];
        $root = __DIR__.'/../../../src/templates/bookings/';
        $twig = new Environment(new ArrayLoader([
            'day' => file_get_contents($root.'_combined-day.twig'),
            'calendar/bookings/_request-warning' => file_get_contents($root.'_request-warning.twig'),
            'calendar/bookings/_schedule-booking-attributes' => file_get_contents($root.'_schedule-booking-attributes.twig'),
            'calendar/bookings/_schedule-booking-content' => file_get_contents($root.'_schedule-booking-content.twig'),
        ]), ['strict_variables' => true]);
        foreach ((new CalendarGlobalExtension())->getFilters() as $filter) {
            $twig->addFilter($filter);
        }
        $twig->addFilter(new TwigFilter('t', static fn ($message, $category, $params = []) => str_replace('{count}', $params['count'] ?? '', $message)));
        $twig->addFunction(new TwigFunction('cpUrl', static fn ($path, $params = []) => $path.'?'.http_build_query($params)));
        $twig->addFilter(new TwigFilter('time', static fn ($date) => $date->format('H:i')));
        $twig->addFunction(new TwigFunction('iconSvg', static fn ($icon) => '<svg data-icon="'.$icon.'"></svg>', ['is_safe' => ['html']]));
        $output = $twig->render('day', [
            'bookingPermissions' => array_fill_keys(range(1, 40), array_fill_keys(array_keys(Calendar::BOOKING_PERMISSIONS), true)), 'creatableCalendarIds' => [7, 8], 'bookingTimeFormat' => 'icu:HH:mm',
            'day' => ['date' => new \DateTimeImmutable('2026-10-12'), 'combined' => Schedule::combined($columns)],
            'requesterRescheduleEmailEnabled' => false, 'adminRescheduleEmailEnabled' => false,
            'calendarIds' => range(1, 40), 'displayTimezone' => 'UTC', 'unavailableRequestIds' => [1 => true, 3 => true], 'statusOptions' => ['confirmed' => 'Confirmed', 'requested' => 'Requested'], 'craft' => ['calendar' => ['bookingLabel' => 'Bookings', 'bookingResourceLabels' => (new SettingsModel())->getBookingResourceLabels()], 'app' => ['language' => 'en-US']],
        ]);
        $dom = new \DOMDocument();
        @$dom->loadHTML($output);
        $xpath = new \DOMXPath($dom);
        self::assertSame(1, $xpath->query('//div[@data-combined]')->length);
        self::assertSame(0, $xpath->query('//div[@class="booking-resource"]')->length);
        self::assertSame(2, $xpath->query('//a[@data-booking-id]')->length);
        self::assertSame(0, $xpath->query('//a[@data-move-requester-email or @data-move-admin-email]')->length);
        self::assertSame(38, $xpath->query('//template[starts-with(@id, "booking-overflow-")]//a')->length);
        self::assertSame(40, $xpath->query('//template[starts-with(@id, "booking-slot-")]//a')->length);
        self::assertSame(1, $xpath->query('//a[@class="booking-slot-target"]')->length);
        self::assertSame(2, $xpath->query('//*[@data-booking-request-warning][not(@hidden)]')->length);
        self::assertSame(1, $xpath->query('//a[@data-booking-id="1"]//*[@data-booking-request-warning][not(@hidden)]')->length);
        self::assertSame(1, $xpath->query('//template[starts-with(@id, "booking-overflow-")]//*[@data-booking-request-warning][not(@hidden)]')->length);
        self::assertStringContainsString('+38 more', $output);
        self::assertStringContainsString('Room 1</small>', $output);
        self::assertStringContainsString('calendar/bookings/new?calendarId=1&amp;start=2026-10-12T10%3A00%3A00%2B00%3A00', $output);
    }

    public function testBookingSidebarShowsOperationalViewsAndMarksTheCurrentPage(): void
    {
        $twig = new Environment(new ArrayLoader(['nav' => file_get_contents(__DIR__.'/../../../src/templates/bookings/_nav.twig')]), ['strict_variables' => true]);
        $twig->addFilter(new TwigFilter('t', static fn ($message, $category, $params = []) => strtr($message, array_combine(array_map(static fn ($key) => '{'.$key.'}', array_keys($params)), $params))));
        $twig->addFunction(new TwigFunction('cpUrl', static fn ($path) => $path));
        $twig->addFunction(new TwigFunction('iconSvg', static fn ($icon) => '<svg data-icon="'.$icon.'"></svg>', ['is_safe' => ['html']]));
        $output = $twig->render('nav', ['bookingView' => 'schedule', 'craft' => ['calendar' => ['bookingLabel' => 'Appointments']]]);
        self::assertStringContainsString('<nav', $output);
        self::assertStringContainsString('href="calendar/bookings/schedule" class="sel" aria-current="page"', $output);
        self::assertStringNotContainsString('fields', $output);
        self::assertStringNotContainsString('notifications', $output);
        self::assertStringContainsString('Appointments', $output);
        self::assertLessThan(strpos($output, 'href="calendar/bookings"'), strpos($output, 'href="calendar/bookings/requests"'));
    }

    public function testTimezoneOptionsRenderForExistingEventAndSchedulingCalendars(): void
    {
        $app = \Craft::$app;

        try {
            \Craft::$app = null;
            $options = DateHelper::getTimezoneOptions();
        } finally {
            \Craft::$app = $app;
        }

        $source = file_get_contents(__DIR__.'/../../../src/templates/calendars/_scheduling.twig');
        $twig = new Environment(new ArrayLoader([
            'scheduling' => $source,
            'calendar/calendars/_weekly-hours' => file_get_contents(__DIR__.'/../../../src/templates/calendars/_weekly-hours.twig'),
            'calendar/calendars/_booking-rules' => str_replace(
                ['{% js %}', '{% endjs %}'],
                ['{% verbatim %}', '{% endverbatim %}'],
                file_get_contents(__DIR__.'/../../../src/templates/calendars/_booking-rules.twig'),
            ),
            'calendar/calendars/_optional-booking-rule' => file_get_contents(__DIR__.'/../../../src/templates/calendars/_optional-booking-rule.twig'),
            'calendar/calendars/_booking-rules-preview' => file_get_contents(__DIR__.'/../../../src/templates/calendars/_booking-rules-preview.twig'),
            '_includes/forms' => <<<'TWIG'
                {% macro selectizeField(config) %}<timezone data-search="{{ config.selectizeOptions.searchField|join(',') }}">{{ config.options|json_encode|raw }}</timezone>{% endmacro %}
                {% macro errorList(errors) %}{% endmacro %}
                {% macro editableTableField(config) %}{% endmacro %}
                {% macro textField(config) %}<input type="{{ config.type }}" name="{{ config.name }}" value="{{ config.value }}" min="{{ config.min|default(0) }}" data-unit="{{ config.suffix|default('') }}" max="{{ config.max|default('') }}"{% for name, value in config.inputAttributes.data|default([]) %} data-{{ name }}="{{ value }}"{% endfor %}>{% endmacro %}
                {% macro field(config, template) %}
                    {% include template|slice(9) with config|merge({labelledBy: config.id ~ '-label', describedBy: config.id ~ '-instructions'}) only %}
                {% endmacro %}
                {% macro lightswitch(config) %}<button aria-controls="{{ config.containerAttributes.aria.controls }}" aria-checked="{{ config.on ? 'true' : 'false' }}"></button>{% endmacro %}
                {% macro text(config) %}<input type="number" name="{{ config.name }}" value="{{ config.value }}" min="{{ config.min }}" max="{{ config.max|default('') }}"{% for name, value in config.inputAttributes.data|default([]) %} data-{{ name }}="{{ value }}"{% endfor %}>{% endmacro %}
                {% macro lightswitchField(config) %}{% endmacro %}
                {% macro dateField(config) %}{% endmacro %}
                TWIG,
        ]), ['strict_variables' => true]);
        $twig->addFilter(new TwigFilter('t', static fn ($message, $category, $params = []) => strtr($message, array_combine(array_map(static fn ($key) => '{'.$key.'}', array_keys($params)), $params))));

        $twig->addFunction(new TwigFunction('cpUrl', static fn ($path) => '/admin/'.$path));

        foreach ([CalendarModel::TYPE_EVENTS, CalendarModel::TYPE_BOOKING] as $type) {
            $calendar = new CalendarModel(['id' => 1, 'type' => $type]);
            $scheduling = $calendar->getSchedulingSettings();
            $scheduling->duration = CalendarModel::TYPE_BOOKING === $type ? 35 : 30;
            $scheduling->increment = CalendarModel::TYPE_BOOKING === $type ? 0 : 15;
            $scheduling->buffer = CalendarModel::TYPE_BOOKING === $type ? 15 : 0;
            $scheduling->minimumNotice = CalendarModel::TYPE_BOOKING === $type ? 4 : 0;
            $output = $twig->render('scheduling', [
                'calendar' => $calendar,
                'scheduling' => $scheduling,
                'schedulingDates' => ['availableFrom' => null, 'availableUntil' => null],
                'schedulingHours' => [],
                'schedulingExceptions' => [],
                'timezoneOptions' => $options,
                'currentUser' => null,
                'craft' => ['app' => ['timeZone' => 'America/Winnipeg']],
            ]);

            self::assertSame(1, preg_match('/<timezone data-search="text,value">(.*?)<\/timezone>/s', $output, $matches));
            $rendered = json_decode($matches[1], true, 512, \JSON_THROW_ON_ERROR);
            $expected = $options;
            unset($expected[DateHelper::FLOATING_TIMEZONE]);
            self::assertSame($expected, $rendered);
            self::assertContains('America/Winnipeg', array_column($rendered, 'value'));
            $dom = new \DOMDocument();
            @$dom->loadHTML($output);
            $xpath = new \DOMXPath($dom);
            foreach ([
                'duration' => ['Booking Duration', 'minutes', '1440'],
                'increment' => ['Start Time Spacing', 'minutes', '1440'],
                'buffer' => ['Gap After Bookings', 'minutes', '1440'],
                'minimumNotice' => ['Minimum Notice', 'hours', '8760'],
                'maximumAdvance' => ['Advance Booking Window', 'days', '730'],
            ] as $key => [$label, $unit, $max]) {
                $input = $xpath->query('//input[@data-booking-rule="'.$key.'"]')->item(0);
                self::assertSame($label, $input->getAttribute('data-rule-label'));
                self::assertSame($unit, $input->getAttribute('data-rule-unit'));
                self::assertSame($max, $input->getAttribute('max'));
            }
            foreach (['duration' => $scheduling->duration, 'increment' => $scheduling->increment] as $key => $value) {
                $field = $xpath->query('//input[@name="scheduling['.$key.']"][@type="number"]')->item(0);
                self::assertSame((string) $value, $field->getAttribute('value'));
                self::assertSame(0 === $value ? '0' : '1', $field->getAttribute('min'));
                self::assertSame('minutes', $field->getAttribute('data-unit'));
            }
            foreach (['buffer' => $scheduling->buffer, 'minimumNotice' => $scheduling->minimumNotice] as $key => $value) {
                $amountId = 'calendar-rule-'.$key.'-amount';
                $toggle = $xpath->query('//button[@aria-controls="'.$amountId.'"]')->item(0);
                $amount = $xpath->query('//*[@id="'.$amountId.'"]')->item(0);
                $input = $xpath->query('.//input[@name="scheduling['.$key.']"]', $amount)->item(0);
                self::assertSame($value > 0 ? 'true' : 'false', $toggle->getAttribute('aria-checked'));
                self::assertSame(0 === $value, $amount->hasAttribute('hidden'));
                self::assertSame((string) $value, $input->getAttribute('value'));
                self::assertSame($value > 0 ? '1' : '0', $input->getAttribute('min'));
            }
        }
    }
}
