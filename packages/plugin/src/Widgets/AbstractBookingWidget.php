<?php

namespace Solspace\Calendar\Widgets;

use craft\helpers\UrlHelper;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Booking;
use Solspace\Calendar\Elements\Db\BookingQuery;
use Solspace\Calendar\Library\Helpers\DateFormatHelper;
use Solspace\Calendar\Library\Scheduling\Schedule;
use Solspace\Calendar\Models\CalendarModel;

abstract class AbstractBookingWidget extends AbstractWidget
{
    protected const TEMPLATE = 'list';
    protected const HAS_LIMIT = true;
    protected const HAS_SITE_FILTER = false;

    public ?string $title = null;
    public array|string $calendars = '*';
    public int $limit = 5;
    public int|string $siteId = '*';

    public static function icon(): string
    {
        return Calendar::controlPanelIcon();
    }

    public static function isSelectable(): bool
    {
        return self::featureEnabled()
            && Calendar::getInstance()->bookings->getManageableCalendars()
            && parent::isSelectable();
    }

    public function getBodyHtml(): ?string
    {
        if (!self::featureEnabled()) {
            return null;
        }

        $calendars = Calendar::getInstance()->bookings->getManageableCalendars();
        if (!$calendars) {
            return null;
        }
        if ('*' !== $this->calendars) {
            $calendars = array_intersect_key($calendars, array_flip((array) $this->calendars));
        }
        if (static::HAS_SITE_FILTER && '*' !== $this->siteId) {
            $siteId = (int) $this->siteId;
            $calendars = isset($this->siteOptions()[$siteId])
                ? array_filter($calendars, static fn (CalendarModel $calendar) => $calendar->getSiteSettingsForSite($siteId))
                : [];
        }

        $timezone = Schedule::displayTimezone($calendars, \Craft::$app->getFormatter()->timeZone);
        $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));
        $data = $calendars ? $this->widgetData($calendars, $now) : [];

        return \Craft::$app->getView()->renderTemplate('calendar/_widgets/bookings/body', $data + [
            'bodyTemplate' => static::TEMPLATE,
            'hasCalendars' => (bool) $calendars,
            'timezone' => $timezone,
            'widgetTitle' => $this->getTitle(),
        ]);
    }

    public function getSettingsHtml(): ?string
    {
        if (!self::featureEnabled()) {
            return null;
        }

        $calendars = Calendar::getInstance()->bookings->getManageableCalendars();

        return \Craft::$app->getView()->renderTemplate('calendar/_widgets/bookings/settings', [
            'settings' => $this,
            'calendarOptions' => array_map(static fn (CalendarModel $calendar) => $calendar->name, $calendars),
            'siteOptions' => static::HAS_SITE_FILTER && \Craft::$app->getIsMultiSite() ? $this->siteOptions() : [],
            'hasLimit' => static::HAS_LIMIT,
            'extraSettings' => $this->extraSettings(),
        ]);
    }

    public function settingsAttributes(): array
    {
        $attributes = [...parent::settingsAttributes(), 'title', 'calendars'];
        if (static::HAS_LIMIT) {
            $attributes[] = 'limit';
        }
        if (static::HAS_SITE_FILTER) {
            $attributes[] = 'siteId';
        }

        return $attributes;
    }

    protected function defineRules(): array
    {
        $rules = [
            ['title', 'string'],
            ['calendars', 'required'],
            ['calendars', function (string $attribute): void {
                if ('*' === $this->calendars) {
                    return;
                }
                $calendars = Calendar::getInstance()->bookings->getManageableCalendars();
                foreach ((array) $this->calendars as $id) {
                    if ((!\is_int($id) && !\is_string($id)) || !isset($calendars[$id])) {
                        $this->addError($attribute, Calendar::t('Select booking calendars you can access.'));

                        return;
                    }
                }
            }],
        ];
        if (static::HAS_LIMIT) {
            $rules[] = ['limit', 'integer', 'min' => 1, 'max' => 50];
        }
        if (static::HAS_SITE_FILTER) {
            $rules[] = ['siteId', 'in', 'range' => array_keys($this->siteOptions())];
        }

        return array_merge(parent::defineRules(), $rules);
    }

    abstract protected function widgetData(array $calendars, \DateTimeImmutable $now): array;

    protected function extraSettings(): array
    {
        return [];
    }

    protected function bookings(array $calendars): BookingQuery
    {
        return Booking::find()->calendarId(array_keys($calendars))->status(null);
    }

    protected function bookingRow(Booking $booking, CalendarModel $calendar, string $timezone, array $details = []): array
    {
        return $details + [
            'label' => $booking->customerName ?: Booking::displayName(),
            'url' => $booking->getCpEditUrl(),
            'calendar' => $calendar->name,
            'calendarColor' => $calendar->color,
            'start' => $booking->startDate,
            'timeLabel' => DateFormatHelper::formatTimeRange($booking->startDate, $booking->endDate, $timezone),
            'timezone' => $timezone,
        ];
    }

    protected function scheduleUrl(array $calendars, \DateTimeImmutable $day, string $view = 'day'): string
    {
        return UrlHelper::cpUrl('calendar/bookings/schedule', [
            'calendarIds' => implode(',', array_keys($calendars)),
            'date' => $day->format('Y-m-d'),
            'view' => $view,
            'timezone' => $day->getTimezone()->getName(),
        ]);
    }

    private static function featureEnabled(): bool
    {
        $plugin = Calendar::getInstance();

        return $plugin?->isPro() && $plugin->settings->getSettingsModel()->isCpFeatureEnabled('bookings');
    }

    private function siteOptions(): array
    {
        $options = ['*' => Calendar::t('All sites')];
        $sites = \Craft::$app->getSites();
        foreach ($sites->getEditableSites() as $site) {
            $options[$site->id] = $site->getUiLabel();
        }

        return $options;
    }
}
