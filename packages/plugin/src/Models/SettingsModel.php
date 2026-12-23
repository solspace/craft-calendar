<?php

namespace Solspace\Calendar\Models;

use craft\base\Model;
use craft\helpers\App;
use craft\services\Icons;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Scheduling\BookingData;

class SettingsModel extends Model
{
    public const CP_ICON_PATTERN = '/^[a-z0-9-]{1,100}$/D';
    public const DEFAULT_DATE_OVERLAP_THRESHOLD = 5;
    public const DEFAULT_TIME_INTERVAL = 30;
    public const DEFAULT_DURATION = 60;
    public const DEFAULT_ALL_DAY = false;
    public const DEFAULT_SHOW_DISABLED_EVENTS = true;
    public const DEFAULT_VIEW = Calendar::VIEW_OVERVIEW;
    public const CP_FEATURES = ['events', 'bookings'];
    public const DEFAULT_CALENDAR_VIEW = 'month';
    public const CALENDAR_VIEWS = ['day', 'week', 'month', 'year', 'agenda'];
    public const DEFAULT_IS_DRAG_AND_DROP_ENABLED = true;
    public const DEFAULT_ALLOW_QUICK_CREATE = true;
    public const DEFAULT_AUTHORED_EVENT_EDIT_ONLY = false;
    public const DEFAULT_FIRST_DAY_OF_WEEK = -1;

    public const BOOKING_DEFAULT_ATTRIBUTES = [
        'duration', 'increment', 'buffer', 'minimumNotice', 'maximumAdvance',
        'allowOverlap', 'requireApproval', 'notificationEmail', 'hours',
    ];

    public const TIME_FORMAT_AUTO = 'auto';
    public const TIME_FORMAT_12_HOUR = '12-hour';
    public const TIME_FORMAT_24_HOUR = '24-hour';

    public ?int $overlapThreshold = null;

    public ?int $timeInterval = null;

    public ?int $eventDuration = null;

    public ?bool $allDay = null;

    public bool $showOverlapWarnings = false;

    public array|bool|null $showDisabledEvents = null;

    public bool $showCancelledEvents = true;

    public array|bool|null $quickCreateEnabled = null;
    public array|bool|null $isDragAndDropEnabled = null;

    public ?string $defaultView = null;

    public array|string|null $cpFeatures = null;

    public string $cpFeatureMode = 'all';

    public string $defaultCalendarView = self::DEFAULT_CALENDAR_VIEW;

    public array|string $enabledCalendarViews = self::CALENDAR_VIEWS;

    public array|bool|null $guestAccess = null;

    public array $bookingDefaults = [
        'duration' => 60,
        'increment' => 60,
        'buffer' => 0,
        'minimumNotice' => 24,
        'maximumAdvance' => 60,
        'allowOverlap' => false,
    ];

    // Legacy booking-only settings remain readable for existing project config.
    public ?string $captchaProvider = null;
    public ?string $captchaSiteKey = null;
    public ?string $captchaSecretKey = null;
    public bool $captchaProtectBookings = true;
    public bool $captchaQuarantineBookings = false;
    public string $bookingCaptchaErrorMessage = '';
    public bool $captchaProtectEvents = false;
    public string $recaptchaVerificationMode = 'legacy';
    public string $recaptchaProjectId = '';
    public string $recaptchaApiKey = '';
    public string $recaptchaAllowedHostnames = '';
    public float|string $recaptchaMinimumScore = 0.5;

    public string $bookingCaptchaProvider = 'none';
    public string $bookingCaptchaSiteKey = '';
    public string $bookingCaptchaSecretKey = '';

    public ?string $descriptionFieldHandle = null;

    public ?string $locationFieldHandle = null;

    public array|bool|null $authoredEventEditOnly = null;

    public ?string $pluginName = null;

    public string $controlPanelIcon = '';

    public ?string $bookingPageLabel = null;

    public ?string $bookingResourceLabelSingular = null;

    public ?string $bookingResourceLabelPlural = null;

    public string $defaultBookingView = 'bookings';

    public string $defaultBookingScheduleLayout = 'combined';

    public bool $bookingDeclineReasonsEnabled = true;

    public ?array $bookingDeclineReasons = null;

    public bool $bookingCancellationReasonsEnabled = true;

    public ?array $bookingCancellationReasons = null;

    public int|string $bookingRetentionDays = 0;

    public bool $showBookingRequestBadge = false;
    public ?string $bookingNavBadge = null;

    public ?int $firstDayOfWeek = null;

    public int|string|null $timeFormat = null;

    public ?bool $solspaceAiEnabled = null;

    public ?string $solspaceAiApiKey = null;

    public ?string $solspaceAiApiBaseUrl = null;

    public ?string $solspaceAiContactEmail = null;

    public ?string $solspaceAiSiteUrl = null;

    private static array $overlapThresholds = [
        0 => 0,
        1 => 1,
        2 => 2,
        3 => 3,
        4 => 4,
        5 => 5,
    ];

    private static array $timeIntervals = [
        5 => 5,
        10 => 10,
        15 => 15,
        30 => 30,
        60 => 60,
    ];

    private static array $eventDurations = [
        15 => 15,
        30 => 30,
        60 => 60,
        90 => 90,
        120 => 120,
    ];

    /**
     * Setting default values upon construction.
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->overlapThreshold = self::DEFAULT_DATE_OVERLAP_THRESHOLD;
        $this->timeInterval = self::DEFAULT_TIME_INTERVAL;
        $this->eventDuration = self::DEFAULT_DURATION;
        $this->allDay = self::DEFAULT_ALL_DAY;
        $this->defaultView = self::DEFAULT_VIEW;
        $this->guestAccess = null;
        $this->quickCreateEnabled = self::DEFAULT_ALLOW_QUICK_CREATE;
        $this->isDragAndDropEnabled = self::DEFAULT_IS_DRAG_AND_DROP_ENABLED;
        $this->showDisabledEvents = self::DEFAULT_SHOW_DISABLED_EVENTS;
        $this->authoredEventEditOnly = self::DEFAULT_AUTHORED_EVENT_EDIT_ONLY;
        $this->firstDayOfWeek = self::DEFAULT_FIRST_DAY_OF_WEEK;
        $this->timeFormat = self::TIME_FORMAT_AUTO;
    }

    public function getBookingLabel(): string
    {
        $label = trim($this->bookingPageLabel ?? '');

        return '' !== $label ? $label : Calendar::t('Bookings');
    }

    /** Configured names stay literal; translate only the surrounding UI wording. */
    public function getBookingResourceLabels(): array
    {
        $singular = trim($this->bookingResourceLabelSingular ?? '');
        $plural = trim($this->bookingResourceLabelPlural ?? '');

        return [
            'singular' => '' !== $singular ? $singular : Calendar::t('Calendar'),
            'plural' => '' !== $plural ? $plural : Calendar::t('Calendars'),
            'all' => '' !== $plural ? Calendar::t('All {label}', ['label' => $plural]) : Calendar::t('All Calendars'),
            'by' => '' !== $singular ? Calendar::t('By {label}', ['label' => $singular]) : Calendar::t('By Calendar'),
            'choose' => '' !== $singular ? Calendar::t('Choose {label}', ['label' => $singular]) : Calendar::t('Choose a Calendar'),
            'count' => '' !== $plural ? '{count} {label}' : '{count} Calendars',
        ];
    }

    public function getEnabledCpFeatures(bool $isPro = true): array
    {
        if (!$isPro) {
            return ['events'];
        }

        if (null === $this->cpFeatures) {
            return \in_array($this->cpFeatureMode, self::CP_FEATURES, true) ? [$this->cpFeatureMode] : self::CP_FEATURES;
        }

        // An empty checkbox group posts an empty string.
        $selected = (array) $this->cpFeatures;

        return array_values(array_filter(self::CP_FEATURES, static fn (string $feature) => \in_array($feature, $selected, true)));
    }

    public function validateCpFeatures(string $attribute): void
    {
        if (null === $this->cpFeatures) {
            return;
        }

        if ('' === $this->cpFeatures || [] === $this->cpFeatures) {
            $this->addError($attribute, Calendar::t('Select at least one Calendar feature.'));

            return;
        }

        if (!\is_array($this->cpFeatures) || \count($this->getEnabledCpFeatures()) !== \count($this->cpFeatures)) {
            $this->addError($attribute, Calendar::t('Select valid Calendar features.'));
        }
    }

    public function isCpFeatureEnabled(string $feature, bool $isPro = true): bool
    {
        return \in_array($feature, $this->getEnabledCpFeatures($isPro), true);
    }

    public function getCpDefaultView(bool $isPro = true): string
    {
        return match ($this->defaultView) {
            Calendar::VIEW_CALENDARS => Calendar::VIEW_CALENDARS,
            Calendar::VIEW_EVENTS => $this->isCpFeatureEnabled('events', $isPro) ? Calendar::VIEW_EVENTS : Calendar::VIEW_BOOKINGS,
            Calendar::VIEW_BOOKINGS => $this->isCpFeatureEnabled('bookings', $isPro) ? Calendar::VIEW_BOOKINGS : Calendar::VIEW_OVERVIEW,
            default => $this->isCpFeatureEnabled('events', $isPro) ? Calendar::VIEW_OVERVIEW : Calendar::VIEW_BOOKINGS,
        };
    }

    public static function migrateDefaultView(array $settings): array
    {
        $view = $settings['defaultView'] ?? null;
        if (\in_array($view, ['day', 'week', 'month'], true)) {
            $settings['defaultView'] = Calendar::VIEW_OVERVIEW;
            $settings['defaultCalendarView'] ??= $view;
        }

        return $settings;
    }

    public function getBookingDefaultPath(): string
    {
        return match ($this->defaultBookingView) {
            'requests' => 'calendar/bookings/requests',
            'schedule' => 'calendar/bookings/schedule',
            'spam' => 'calendar/bookings/spam',
            default => 'calendar/bookings',
        };
    }

    public function getBookingNavBadge(): string
    {
        return $this->bookingNavBadge ?? ($this->showBookingRequestBadge ? 'requests' : 'none');
    }

    public function getBookingRetentionDays(): int
    {
        $value = trim((string) $this->bookingRetentionDays);
        if (!preg_match('/^\+?\d+$/D', $value)) {
            return 0;
        }
        $days = (int) $value;

        return $days <= BookingData::MAX_RETENTION_DAYS ? $days : 0;
    }

    public function getBookingScheduleLayout(mixed $requestedLayout = null): string
    {
        if (\in_array($requestedLayout, ['combined', 'calendars'], true)) {
            return $requestedLayout;
        }

        return 'calendars' === $this->defaultBookingScheduleLayout ? 'calendars' : 'combined';
    }

    public static function getOverlapThresholds(): array
    {
        return self::$overlapThresholds;
    }

    public static function getTimeIntervals(): array
    {
        return self::$timeIntervals;
    }

    public static function getEventDurations(): array
    {
        return self::$eventDurations;
    }

    public function getFirstDayOfWeek(): int
    {
        return (int) $this->firstDayOfWeek;
    }

    public function getDefaultCalendarView(): string
    {
        $enabled = $this->getEnabledCalendarViews();

        if (\in_array($this->defaultCalendarView, $enabled, true)) {
            return $this->defaultCalendarView;
        }

        return \in_array(self::DEFAULT_CALENDAR_VIEW, $enabled, true)
            ? self::DEFAULT_CALENDAR_VIEW
            : $enabled[0];
    }

    public function getEnabledCalendarViews(): array
    {
        $enabled = \is_array($this->enabledCalendarViews)
            ? array_values(array_filter(self::CALENDAR_VIEWS, fn (string $view) => \in_array($view, $this->enabledCalendarViews, true)))
            : [];

        return $enabled ?: self::CALENDAR_VIEWS;
    }

    public function validateEnabledCalendarViews(string $attribute): void
    {
        if (!\is_array($this->enabledCalendarViews) || !$this->enabledCalendarViews) {
            $this->addError($attribute, Calendar::t('Select at least one calendar tab.'));

            return;
        }

        foreach ($this->enabledCalendarViews as $view) {
            if (!\in_array($view, self::CALENDAR_VIEWS, true)) {
                $this->addError($attribute, Calendar::t('Select valid calendar tabs.'));

                return;
            }
        }
    }

    public function validateDefaultCalendarView(string $attribute): void
    {
        if (!\in_array($this->defaultCalendarView, $this->getEnabledCalendarViews(), true)) {
            $this->addError($attribute, Calendar::t('Choose a default tab that is enabled.'));
        }
    }

    public function getBookingDefaults(): SchedulingSettings
    {
        $attributes = array_intersect_key($this->bookingDefaults, array_flip(self::BOOKING_DEFAULT_ATTRIBUTES));
        $attributes['timezone'] = \Craft::$app?->getTimeZone() ?? 'UTC';

        return new SchedulingSettings($attributes);
    }

    public function validateBookingDefaults(): void
    {
        foreach (['duration', 'increment', 'buffer', 'minimumNotice', 'maximumAdvance'] as $attribute) {
            if (\array_key_exists($attribute, $this->bookingDefaults) && false === filter_var($this->bookingDefaults[$attribute], \FILTER_VALIDATE_INT)) {
                $message = Calendar::t('Booking rules must use whole numbers.');
                $this->addError('bookingDefaults', $message);
                $this->addError('bookingDefaults.'.$attribute, $message);
            }
        }
        if ($this->hasErrors('bookingDefaults')) {
            return;
        }

        try {
            $defaults = $this->getBookingDefaults();
        } catch (\TypeError) {
            $this->addError('bookingDefaults', Calendar::t('Enter valid booking defaults.'));

            return;
        }
        if (!$defaults->validate()) {
            foreach ($defaults->getErrors() as $attribute => $messages) {
                foreach ($messages as $message) {
                    $this->addError('bookingDefaults', $message);
                    $this->addError('bookingDefaults.'.$attribute, $message);
                }
            }
        }
    }

    public function getBookingCaptchaSiteKey(): string
    {
        return $this->getCaptchaSiteKey();
    }

    public function getBookingCaptchaSecretKey(): string
    {
        return $this->getCaptchaSecretKey();
    }

    public function getCaptchaProvider(): string
    {
        return $this->captchaProvider ?? $this->bookingCaptchaProvider;
    }

    public function getCustomBookingCaptchaErrorMessage(): ?string
    {
        $message = $this->captchaQuarantineBookings ? '' : trim((string) App::parseEnv($this->bookingCaptchaErrorMessage));

        return '' === $message ? null : $message;
    }

    public function getCaptchaSiteKey(): string
    {
        return trim((string) App::parseEnv($this->captchaSiteKey ?? $this->bookingCaptchaSiteKey));
    }

    public function getCaptchaSecretKey(): string
    {
        return trim((string) App::parseEnv($this->captchaSecretKey ?? $this->bookingCaptchaSecretKey));
    }

    public function getUsesRecaptcha(): bool
    {
        return \in_array($this->getCaptchaProvider(), ['recaptcha', 'recaptcha-v3'], true);
    }

    public function getUsesEnterpriseRecaptcha(): bool
    {
        return $this->getUsesRecaptcha() && 'enterprise' === $this->recaptchaVerificationMode;
    }

    public function getRecaptchaProjectId(): string
    {
        return trim((string) App::parseEnv($this->recaptchaProjectId));
    }

    public function getRecaptchaApiKey(): string
    {
        return trim((string) App::parseEnv($this->recaptchaApiKey));
    }

    public function getRecaptchaAllowedHostnames(): array
    {
        $hostnames = preg_split('/[\s,]+/', trim((string) App::parseEnv($this->recaptchaAllowedHostnames)), -1, \PREG_SPLIT_NO_EMPTY);

        return array_map(static fn (string $host) => strtolower(rtrim($host, '.')), $hostnames);
    }

    public function validateCaptchaKeys(): void
    {
        if ('none' === $this->getCaptchaProvider() || (!$this->captchaProtectBookings && !$this->captchaProtectEvents)) {
            return;
        }
        if ($this->getUsesEnterpriseRecaptcha()) {
            foreach (['captchaSiteKey', 'recaptchaProjectId', 'recaptchaApiKey'] as $attribute) {
                $value = $this->{$attribute} ?? $this->bookingCaptchaSiteKey;
                if ('' === trim($value) && !$this->hasErrors($attribute)) {
                    $this->addError($attribute, Calendar::t('Enter the site key, Google Cloud project ID, and API key.'));
                }
            }

            return;
        }
        foreach (['SiteKey', 'SecretKey'] as $key) {
            $attribute = null !== $this->{'captcha'.$key} ? 'captcha'.$key : 'bookingCaptcha'.$key;
            if ('' === trim($this->{$attribute}) && !$this->hasErrors($attribute)) {
                $this->addError($attribute, Calendar::t('Enter both site and secret keys for the selected CAPTCHA provider.'));
            }
        }
    }

    public function getBookingDeclineReasonRows(): array
    {
        return $this->bookingDeclineReasons ?? [
            ['icon' => 'lock', 'label' => Calendar::t('{resource} is closed'), 'message' => Calendar::t('{resource} will be closed at the requested time. Please choose another date.')],
            ['icon' => 'calendar-xmark', 'label' => Calendar::t('Time no longer available'), 'message' => Calendar::t('The requested time for {resource} is no longer available. Please choose another time.')],
            ['icon' => 'ban', 'label' => Calendar::t('{resource} is unavailable'), 'message' => Calendar::t('{resource} is unavailable on the requested date. Please try a different date or resource.')],
            ['icon' => 'clock', 'label' => Calendar::t('Outside booking hours'), 'message' => Calendar::t('The requested time falls outside the booking hours for {resource}. Please choose a time during opening hours.')],
        ];
    }

    public function getBookingDeclineReasonOptions(): array
    {
        return $this->bookingDeclineReasonsEnabled ? self::reasonOptions($this->getBookingDeclineReasonRows()) : [];
    }

    public function getBookingCancellationReasonRows(): array
    {
        return $this->bookingCancellationReasons ?? [
            ['icon' => 'lock', 'label' => Calendar::t('{resource} is closed'), 'message' => Calendar::t('Your booking was cancelled because {resource} will be closed at the scheduled time. Please choose another date.')],
            ['icon' => 'wrench', 'label' => Calendar::t('Maintenance'), 'message' => Calendar::t('Your booking was cancelled because {resource} needs maintenance. Please choose another date.')],
            ['icon' => 'calendar-xmark', 'label' => Calendar::t('Schedule change'), 'message' => Calendar::t('Your booking was cancelled due to a schedule change for {resource}. Please choose another time.')],
        ];
    }

    public function getBookingCancellationReasonOptions(): array
    {
        return $this->bookingCancellationReasonsEnabled ? self::reasonOptions($this->getBookingCancellationReasonRows()) : [];
    }

    public function validateBookingReasons(string $attribute): void
    {
        foreach ($this->{$attribute} ?? [] as $row) {
            if (!\is_array($row)
                || !\is_string($row['label'] ?? null) || '' === trim($row['label']) || mb_strlen(trim($row['label'])) > 160
                || !\is_string($row['message'] ?? null) || '' === trim($row['message']) || mb_strlen(trim($row['message'])) > 2000
            ) {
                $this->addError($attribute, Calendar::t('Enter a dropdown label of up to 160 characters and an email message of up to 2,000 characters for each reason.'));

                return;
            }
            if (!self::isValidReasonIcon($row['icon'] ?? '')) {
                $this->addError($attribute, Calendar::t('Choose a valid icon for each reason.'));

                return;
            }
        }
    }

    protected function defineRules(): array
    {
        return array_merge(parent::defineRules(), [
            ['controlPanelIcon', 'match', 'pattern' => self::CP_ICON_PATTERN],
            [['bookingPageLabel', 'bookingResourceLabelSingular', 'bookingResourceLabelPlural'], 'string', 'max' => 100],
            [['cpFeatures'], 'validateCpFeatures', 'skipOnEmpty' => false],
            [['defaultBookingView'], 'in', 'range' => ['requests', 'bookings', 'schedule', 'spam'], 'skipOnEmpty' => false],
            [['defaultBookingScheduleLayout'], 'in', 'range' => ['combined', 'calendars'], 'skipOnEmpty' => false],
            [['bookingRetentionDays'], 'integer', 'min' => 0, 'max' => BookingData::MAX_RETENTION_DAYS, 'skipOnEmpty' => false],
            [['showBookingRequestBadge'], 'boolean'],
            [['bookingNavBadge'], 'in', 'range' => ['events-today', 'requests', 'spam', 'both', 'none'], 'skipOnEmpty' => false, 'when' => static fn ($model) => null !== $model->bookingNavBadge],
            [['bookingDefaults'], 'validateBookingDefaults', 'skipOnEmpty' => false],
            [['bookingDeclineReasonsEnabled', 'bookingCancellationReasonsEnabled'], 'boolean'],
            [['bookingDeclineReasons', 'bookingCancellationReasons'], 'validateBookingReasons', 'skipOnEmpty' => false],
            [['captchaProvider', 'bookingCaptchaProvider'], 'in', 'range' => ['none', 'turnstile', 'hcaptcha', 'recaptcha', 'recaptcha-v3'], 'skipOnEmpty' => false, 'when' => static fn ($model, $attribute) => null !== $model->{$attribute}],
            [['captchaSiteKey', 'captchaSecretKey', 'bookingCaptchaSiteKey', 'bookingCaptchaSecretKey'], 'string', 'max' => 8192],
            [['captchaProvider', 'bookingCaptchaProvider'], 'validateCaptchaKeys', 'skipOnEmpty' => false],
            [['captchaProtectBookings', 'captchaProtectEvents', 'captchaQuarantineBookings'], 'boolean'],
            [['bookingCaptchaErrorMessage'], 'string', 'max' => 1000],
            [['recaptchaVerificationMode'], 'in', 'range' => ['legacy', 'enterprise'], 'skipOnEmpty' => false],
            [['recaptchaProjectId', 'recaptchaApiKey', 'recaptchaAllowedHostnames'], 'string', 'max' => 8192],
            [['recaptchaMinimumScore'], 'number', 'min' => 0, 'max' => 1, 'skipOnEmpty' => false],
            [['defaultCalendarView'], 'in', 'range' => self::CALENDAR_VIEWS, 'skipOnEmpty' => false],
            [['enabledCalendarViews'], 'validateEnabledCalendarViews', 'skipOnEmpty' => false],
            [['defaultCalendarView'], 'validateDefaultCalendarView', 'skipOnEmpty' => false],
        ]);
    }

    private static function reasonOptions(array $rows): array
    {
        $options = [];
        foreach ($rows as $row) {
            $label = \is_string($row['label'] ?? null) ? trim($row['label']) : '';
            $message = \is_string($row['message'] ?? null) ? trim($row['message']) : '';
            if ('' === $label || '' === $message) {
                continue;
            }
            // Match the exact preset the reviewer saw, even if its position changes.
            $icon = $row['icon'] ?? '';
            $options[hash('sha256', $label."\0".$message)] = [
                'label' => $label,
                'message' => $message,
                'icon' => self::isValidReasonIcon($icon) ? $icon : '',
            ];
        }

        return $options;
    }

    private static function isValidReasonIcon(mixed $icon): bool
    {
        return \is_string($icon) && ('' === $icon || preg_match(self::CP_ICON_PATTERN, $icon) || Icons::parse($icon) !== null);
    }
}
