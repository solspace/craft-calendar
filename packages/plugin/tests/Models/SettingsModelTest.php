<?php

namespace Solspace\Tests\Unit\Calendar\Models;

use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Models\SettingsModel;

/**
 * @internal
 *
 * @covers \Solspace\Calendar\Models\SettingsModel
 */
class SettingsModelTest extends TestCase
{
    public function testDeclineReasonDefaultsCanBeReplacedRemovedAndDisabled(): void
    {
        $settings = new SettingsModel();
        self::assertTrue($settings->bookingDeclineReasonsEnabled);
        self::assertCount(4, $settings->getBookingDeclineReasonOptions());
        self::assertSame(['lock', 'calendar-xmark', 'ban', 'clock'], array_column($settings->getBookingDeclineReasonOptions(), 'icon'));

        $custom = ['label' => '{resource} is closed', 'message' => 'Please book another date for {resource}.', 'icon' => 'calendar'];
        $settings->bookingDeclineReasons = [$custom];
        self::assertTrue($settings->validate(['bookingDeclineReasons']));
        $loaded = new SettingsModel($settings->toArray());
        self::assertSame([$custom], array_values($loaded->getBookingDeclineReasonOptions()));

        $loaded->bookingDeclineReasonsEnabled = false;
        self::assertSame([], $loaded->getBookingDeclineReasonOptions());
        self::assertSame([$custom], $loaded->getBookingDeclineReasonRows());
        $loaded->bookingDeclineReasonsEnabled = true;
        $loaded->bookingDeclineReasons = [];
        self::assertSame([], (new SettingsModel($loaded->toArray()))->getBookingDeclineReasonOptions());

        $loaded->bookingDeclineReasons = [['label' => 'Closed', 'message' => '']];
        self::assertFalse($loaded->validate(['bookingDeclineReasons']));
        $loaded->bookingDeclineReasons = [array_replace($custom, ['icon' => '/tmp/example.svg'])];
        self::assertFalse($loaded->validate(['bookingDeclineReasons']));
    }

    public function testLegacyDefaultViewMigratesToTheCalendarOverviewAndKeepsItsLayout(): void
    {
        self::assertSame(
            ['defaultView' => Calendar::VIEW_OVERVIEW, 'pluginName' => 'Events', 'defaultCalendarView' => 'week'],
            SettingsModel::migrateDefaultView(['defaultView' => 'week', 'pluginName' => 'Events']),
        );
        self::assertSame(
            ['defaultView' => Calendar::VIEW_OVERVIEW, 'defaultCalendarView' => 'day'],
            SettingsModel::migrateDefaultView(['defaultView' => 'month', 'defaultCalendarView' => 'day']),
        );
        self::assertSame(
            ['defaultView' => Calendar::VIEW_EVENTS],
            SettingsModel::migrateDefaultView(['defaultView' => Calendar::VIEW_EVENTS]),
        );
    }

    public function testPendingRequestBadgeIsOptionalAndSurvivesSettingsRoundTrip(): void
    {
        $settings = new SettingsModel();
        self::assertFalse($settings->showBookingRequestBadge);
        self::assertSame('none', $settings->getBookingNavBadge());
        $settings->setAttributes(['showBookingRequestBadge' => '1']);
        self::assertSame('requests', $settings->getBookingNavBadge());
        foreach (['events-today', 'requests', 'spam', 'both', 'none'] as $mode) {
            $settings->setAttributes(['bookingNavBadge' => $mode]);
            self::assertTrue($settings->validate(['bookingNavBadge']));
            self::assertSame($mode, (new SettingsModel($settings->toArray()))->getBookingNavBadge());
        }
        $settings->bookingNavBadge = 'unknown';
        self::assertFalse($settings->validate(['bookingNavBadge']));
        self::assertTrue($settings->validate(['showBookingRequestBadge']));
        self::assertTrue((new SettingsModel($settings->toArray()))->showBookingRequestBadge);
        $settings->setAttributes(['showBookingRequestBadge' => '0']);
        self::assertTrue($settings->validate(['showBookingRequestBadge']));
        self::assertFalse((new SettingsModel($settings->toArray()))->showBookingRequestBadge);
    }

    public function testCancelledEventsRemainVisibleByDefaultAndCanBeHidden(): void
    {
        self::assertTrue((new SettingsModel())->showCancelledEvents);
        self::assertFalse((new SettingsModel(['showCancelledEvents' => false]))->showCancelledEvents);
    }

    public function testResourceNamesRoundTripRemainLiteralAndFallBackWhenBlank(): void
    {
        $settings = new SettingsModel(['bookingResourceLabelSingular' => '  Dining Hall  ', 'bookingResourceLabelPlural' => 'Dining Halls']);
        self::assertTrue($settings->validate(['bookingResourceLabelSingular', 'bookingResourceLabelPlural']));
        $loaded = new SettingsModel($settings->toArray());
        self::assertSame('Dining Hall', $loaded->getBookingResourceLabels()['singular']);
        self::assertSame('All Dining Halls', $loaded->getBookingResourceLabels()['all']);
        self::assertSame('By Dining Hall', $loaded->getBookingResourceLabels()['by']);
        self::assertSame('Choose Dining Hall', $loaded->getBookingResourceLabels()['choose']);
        $loaded->bookingResourceLabelSingular = '{{ customer }}';
        self::assertSame('{{ customer }}', $loaded->getBookingResourceLabels()['singular']);
        self::assertSame('Choose {{ customer }}', $loaded->getBookingResourceLabels()['choose']);
        $loaded->bookingResourceLabelSingular = ' ';
        $loaded->bookingResourceLabelPlural = null;
        self::assertSame((new SettingsModel())->getBookingResourceLabels(), $loaded->getBookingResourceLabels());
        $loaded->bookingResourceLabelPlural = str_repeat('x', 101);
        self::assertFalse($loaded->validate(['bookingResourceLabelPlural']));
    }

    public function testControlPanelFeaturesDefaultToAllAndFilterTheLandingPage(): void
    {
        $settings = new SettingsModel();
        $settings->defaultView = Calendar::VIEW_BOOKINGS;
        self::assertSame(SettingsModel::CP_FEATURES, $settings->getEnabledCpFeatures());
        self::assertSame(Calendar::VIEW_BOOKINGS, $settings->getCpDefaultView());

        $settings->setAttributes(['cpFeatures' => ['events']]);
        self::assertTrue($settings->validate(['cpFeatures']));
        self::assertSame(['events'], (new SettingsModel($settings->toArray()))->getEnabledCpFeatures());
        self::assertSame(Calendar::VIEW_OVERVIEW, $settings->getCpDefaultView());

        $settings->setAttributes(['cpFeatures' => ['bookings']]);
        $settings->defaultView = Calendar::VIEW_EVENTS;
        self::assertTrue($settings->validate(['cpFeatures']));
        self::assertSame(['bookings'], $settings->getEnabledCpFeatures());
        self::assertSame(Calendar::VIEW_BOOKINGS, $settings->getCpDefaultView());
        self::assertSame(['events'], $settings->getEnabledCpFeatures(false));
        self::assertSame(Calendar::VIEW_EVENTS, $settings->getCpDefaultView(false));

        $legacy = new SettingsModel(['cpFeatureMode' => 'bookings']);
        self::assertSame(['bookings'], $legacy->getEnabledCpFeatures());
        $legacy->setAttributes(['cpFeatures' => ['events', 'bookings']]);
        self::assertTrue($legacy->validate(['cpFeatures']));
        self::assertSame(SettingsModel::CP_FEATURES, (new SettingsModel($legacy->toArray()))->getEnabledCpFeatures());

        foreach (['', [], ['unknown'], ['events', 'events']] as $invalidSelection) {
            $settings->setAttributes(['cpFeatures' => $invalidSelection]);
            self::assertFalse($settings->validate(['cpFeatures']));
            self::assertNotEmpty($settings->getErrors('cpFeatures'));
        }
    }

    public function testBookingSubpageDefaultsAndValidation(): void
    {
        $settings = new SettingsModel();
        self::assertSame('bookings', $settings->defaultBookingView);
        self::assertSame('calendar/bookings', $settings->getBookingDefaultPath());
        self::assertTrue($settings->validate(['defaultBookingView']));
        $settings->setAttributes(['defaultBookingView' => 'schedule']);
        self::assertSame('schedule', $settings->toArray()['defaultBookingView']);
        self::assertSame('calendar/bookings/schedule', $settings->getBookingDefaultPath());
        self::assertTrue($settings->validate(['defaultBookingView']));
        $settings->setAttributes(['defaultBookingView' => 'requests']);
        self::assertSame('requests', $settings->toArray()['defaultBookingView']);
        self::assertSame('calendar/bookings/requests', $settings->getBookingDefaultPath());
        self::assertTrue($settings->validate(['defaultBookingView']));
        $settings->setAttributes(['defaultBookingView' => 'spam']);
        self::assertSame('spam', $settings->toArray()['defaultBookingView']);
        self::assertSame('calendar/bookings/spam', $settings->getBookingDefaultPath());
        self::assertTrue($settings->validate(['defaultBookingView']));
        foreach (['invalid', ''] as $value) {
            $settings->defaultBookingView = $value;
            self::assertFalse($settings->validate(['defaultBookingView']));
            self::assertTrue($settings->hasErrors('defaultBookingView'));
            self::assertSame('calendar/bookings', $settings->getBookingDefaultPath());
        }
    }

    public function testBookingScheduleLayoutDefaultsAndConfigurationRoundTrip(): void
    {
        $settings = new SettingsModel();
        self::assertSame('combined', $settings->defaultBookingScheduleLayout);
        self::assertSame('combined', $settings->getBookingScheduleLayout());
        self::assertTrue($settings->validate(['defaultBookingScheduleLayout']));
        $settings->setAttributes(['defaultBookingScheduleLayout' => 'calendars']);
        self::assertSame('calendars', $settings->toArray()['defaultBookingScheduleLayout']);
        $loaded = new SettingsModel($settings->toArray());
        self::assertSame('calendars', $loaded->getBookingScheduleLayout());
        self::assertTrue($loaded->validate(['defaultBookingScheduleLayout']));
        foreach (['invalid', ''] as $value) {
            $loaded->defaultBookingScheduleLayout = $value;
            self::assertFalse($loaded->validate(['defaultBookingScheduleLayout']));
            self::assertTrue($loaded->hasErrors('defaultBookingScheduleLayout'));
            self::assertSame('combined', $loaded->getBookingScheduleLayout());
        }
    }

    public function testExplicitScheduleLayoutsOverrideTheDefaultAndInvalidSelectionsFallBack(): void
    {
        foreach (['combined', 'calendars'] as $default) {
            $settings = new SettingsModel(['defaultBookingScheduleLayout' => $default]);
            foreach (['combined', 'calendars'] as $selection) {
                self::assertSame($selection, $settings->getBookingScheduleLayout($selection));
            }
            foreach ([null, '', 'invalid', ['calendars']] as $selection) {
                self::assertSame($default, $settings->getBookingScheduleLayout($selection));
            }
        }
    }

    public function testOverviewDefaultsToMonth(): void
    {
        $settings = new SettingsModel();

        self::assertSame('month', $settings->getDefaultCalendarView());
        self::assertTrue($settings->validate(['defaultCalendarView']));
        self::assertSame(SettingsModel::CALENDAR_VIEWS, $settings->getEnabledCalendarViews());
    }

    public function testConfiguredTabsAreRetainedAndValidated(): void
    {
        foreach (['day', 'week', 'month', 'year', 'agenda'] as $tab) {
            $settings = new SettingsModel(['defaultCalendarView' => $tab]);

            self::assertSame($tab, $settings->getDefaultCalendarView());
            self::assertTrue($settings->validate(['defaultCalendarView']));
        }
    }

    public function testInvalidTabsFallBackToMonthAndCannotBeSaved(): void
    {
        foreach (['invalid', ''] as $tab) {
            $settings = new SettingsModel(['defaultCalendarView' => $tab]);

            self::assertSame('month', $settings->getDefaultCalendarView());
            self::assertFalse($settings->validate(['defaultCalendarView']));
            self::assertTrue($settings->hasErrors('defaultCalendarView'));
        }
    }

    public function testVisibleTabsKeepDisplayOrderAndDefaultMustBeVisible(): void
    {
        $settings = new SettingsModel([
            'enabledCalendarViews' => ['agenda', 'week'],
            'defaultCalendarView' => 'agenda',
        ]);
        self::assertSame(['week', 'agenda'], $settings->getEnabledCalendarViews());
        self::assertTrue($settings->validate());

        $settings->defaultCalendarView = 'month';
        self::assertSame('week', $settings->getDefaultCalendarView());
        self::assertFalse($settings->validate());
        self::assertTrue($settings->hasErrors('defaultCalendarView'));
    }

    public function testEmptyAndUnknownViewsCannotBeSaved(): void
    {
        foreach (['', [], ['invalid'], ['month', 'invalid']] as $enabled) {
            $settings = new SettingsModel(['enabledCalendarViews' => $enabled]);
            self::assertFalse($settings->validate());
            self::assertTrue($settings->hasErrors('enabledCalendarViews'));
            self::assertNotEmpty($settings->getEnabledCalendarViews());
        }
    }

    public function testRemovedBannerSettingIsIgnoredWhenLoadingOldConfiguration(): void
    {
        $settings = new SettingsModel();
        $settings->setAttributes(['demoBannerDisabled' => true, 'defaultCalendarView' => 'agenda'], false);
        self::assertSame('agenda', $settings->getDefaultCalendarView());
        self::assertArrayNotHasKey('demoBannerDisabled', $settings->toArray());
    }
}
