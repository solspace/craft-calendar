<?php

namespace Solspace\Calendar\Elements;

use Carbon\Carbon;
use craft\base\Element;
use craft\base\ExpirableElementInterface;
use craft\elements\actions\Edit;
use craft\elements\actions\Restore;
use craft\elements\conditions\ElementConditionInterface;
use craft\elements\db\ElementQuery;
use craft\elements\db\ElementQueryInterface;
use craft\elements\ElementCollection;
use craft\elements\NestedElementManager;
use craft\elements\User;
use craft\enums\PropagationMethod;
use craft\errors\SiteNotFoundException;
use craft\events\RegisterElementActionsEvent;
use craft\helpers\Cp;
use craft\helpers\DateTimeHelper;
use craft\helpers\Db;
use craft\helpers\ElementHelper;
use craft\helpers\Html;
use craft\helpers\UrlHelper;
use craft\i18n\Locale;
use craft\models\FieldLayout;
use craft\validators\DateCompareValidator;
use craft\validators\DateTimeValidator;
use craft\web\CpScreenResponseBehavior;
use craft\web\Request;
use Illuminate\Support\Collection;
use RRule\RRule;
use RRule\RRuleInterface;
use RRule\RSet;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Actions\DeleteEventAction;
use Solspace\Calendar\Elements\Actions\SetStatusAction;
use Solspace\Calendar\Elements\conditions\EventCondition;
use Solspace\Calendar\Elements\Db\EventQuery;
use Solspace\Calendar\Elements\Db\OccurrenceOverrideQuery;
use Solspace\Calendar\Events\JsonValueTransformerEvent;
use Solspace\Calendar\Library\Duration\EventDuration;
use Solspace\Calendar\Library\Helpers\DateFormatHelper;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Library\Helpers\PermissionHelper;
use Solspace\Calendar\Library\RRule\EventRecurrenceValidator;
use Solspace\Calendar\Library\RRule\RRuleParser;
use Solspace\Calendar\Library\RRule\RRuleStringNormalizer;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Resources\Bundles\ActionConfirmationBundle;
use Solspace\Calendar\Resources\Bundles\EventEditBundle;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use yii\base\Event as BaseEvent;
use yii\base\Exception;
use yii\web\Response;

class Event extends Element implements ExpirableElementInterface, \JsonSerializable
{
    public const TABLE = '{{%calendar_events}}';
    public const TABLE_STD = 'calendar_events';

    public const STATUS_LIVE = 'live';
    public const STATUS_PENDING = 'pending';
    public const STATUS_EXPIRED = 'expired';

    public const REPEAT_NEVER = 'NEVER';
    public const REPEAT_DAILY = 'DAILY';
    public const REPEAT_WEEKLY = 'WEEKLY';
    public const REPEAT_MONTHLY = 'MONTHLY';
    public const REPEAT_YEARLY = 'YEARLY';
    public const REPEAT_CUSTOM = 'CUSTOM';

    public const REPEAT_END_NEVER = 'NEVER';
    public const REPEAT_END_AFTER = 'AFTER';
    public const REPEAT_END_ON_DATE = 'ON_DATE';

    public const SPAN_LIMIT_DAYS = 365;

    public const EVENT_TRANSFORM_JSON_VALUE = 'transform-json-value';

    private const MAX_OCCURRENCES = 5000;
    private const CARBON_PROPERTIES = ['postDate'];
    private const CARBON_TZ_PROPERTIES = [
        'startDate',
        'endDate',
        'until',
    ];

    /**
     * What the event builder posts for the schedule. `startDate` and `endDate` are older names for `start` and `end`.
     */
    private const SCHEDULE_PARAMS = [
        'start',
        'startDate',
        'end',
        'endDate',
        'until',
        'timezone',
        'allDay',
        'repeatType',
        'repeatEndType',
        'rrule',
    ];

    private const COPY_EDITOR_VALUES_PARAM = 'calendarCopyEditorValues';

    public ?int $calendarId = null;

    /**
     * Shared by the parts of a split event, so each part can find the others. Null for an event that was never split.
     * Only splitting sets it: saving an event doesn't write it, so drafts and copies of an event can't change it.
     */
    public ?int $seriesId = null;
    public ?int $authorId = null;
    public ?string $username = null;
    public ?string $name = null;

    public ?Carbon $postDate = null;
    public ?\DateTime $expiryDate = null;
    public ?Carbon $startDate = null;
    public ?Carbon $startDateLocalized = null;
    public ?Carbon $endDate = null;
    public ?Carbon $endDateLocalized = null;
    public ?Carbon $until = null;
    public ?string $timezone = null;

    public ?string $rrule = null;
    public ?string $repeatType = self::REPEAT_NEVER;
    public ?string $repeatEndType = self::REPEAT_END_NEVER;
    public ?bool $allDay = null;
    public ?string $freq = null;
    public ?int $interval = null;
    public ?int $count = null;

    private ?int $scheduleShift = null;

    private bool $copiedEditorValues = false;

    private ?NestedElementManager $occurrenceOverrideManager = null;

    /**
     * @var null|ElementCollection<int, OccurrenceOverride>|OccurrenceOverrideQuery
     */
    private ElementCollection|OccurrenceOverrideQuery|null $occurrenceOverrides = null;

    private ?int $persistedCalendarId = null;

    private ?string $persistedRRule = null;

    private ?string $persistedRepeatType = null;

    private ?string $persistedRepeatEndType = null;

    public function __construct($config = [])
    {
        if (\is_array($config) && !empty($config['id'])) {
            if (isset($config['calendarId'])) {
                $this->persistedCalendarId = (int) $config['calendarId'];
            }

            $this->persistedRRule = self::normalizeRRule(
                $config['rrule'] ?? null,
                (bool) ($config['allDay'] ?? false),
            );
            $this->persistedRepeatType = $config['repeatType'] ?? null;
            $this->persistedRepeatEndType = $config['repeatEndType'] ?? null;
        }

        foreach (self::CARBON_PROPERTIES as $property) {
            if (isset($config[$property]) && \is_string($config[$property])) {
                $config[$property] = new Carbon($config[$property], DateHelper::UTC);
            }
        }

        foreach (self::CARBON_TZ_PROPERTIES as $property) {
            if (isset($config[$property]) && \is_string($config[$property])) {
                $config[$property] = new Carbon($config[$property], DateHelper::UTC);
            }
        }

        parent::__construct($config);

        if ($this->startDate) {
            $this->startDateLocalized = new Carbon($this->startDate->toDateTimeString());
        }

        if ($this->endDate) {
            $this->endDateLocalized = new Carbon($this->endDate->toDateTimeString());
        }
    }

    public function __clone()
    {
        parent::__clone();

        $this->occurrenceOverrideManager = null;
        $this->occurrenceOverrides = null;
    }

    public function canCreateDrafts(User $user): bool
    {
        return PermissionHelper::canEditEvent($this, $user);
    }

    public static function tableName(): string
    {
        return self::TABLE;
    }

    public static function displayName(): string
    {
        return \Craft::t('app', 'Event');
    }

    public static function lowerDisplayName(): string
    {
        return \Craft::t('app', 'event');
    }

    public static function pluralDisplayName(): string
    {
        return \Craft::t('app', 'Events');
    }

    public static function pluralLowerDisplayName(): string
    {
        return \Craft::t('app', 'events');
    }

    public static function refHandle(): string
    {
        return 'event';
    }

    public static function hasDrafts(): bool
    {
        return true;
    }

    public static function hasContent(): bool
    {
        return true;
    }

    public function getTitleTranslationDescription(): ?string
    {
        return ElementHelper::translationDescription(
            $this->getCalendar()->titleTranslationMethod
        );
    }

    public function getTitleTranslationKey(): string
    {
        $calendar = $this->getCalendar();

        return ElementHelper::translationKey(
            $this,
            $calendar->titleTranslationMethod,
            $calendar->titleTranslationKeyFormat
        );
    }

    /**
     * Updates the entry's title if its entry type has a dynamic title format.
     */
    public function updateTitle(): void
    {
        $calendar = $this->getCalendar();

        if (!$calendar->hasTitleField) {
            // Make sure that the locale has been loaded in case the title format has any Date/Time fields
            \Craft::$app->getLocale();

            // Set Craft to the entry's site's language, in case the title format has any static translations
            $language = \Craft::$app->language;

            \Craft::$app->language = $this->getSite()->language;

            $title = \Craft::$app->getView()->renderObjectTemplate($calendar->titleFormat, $this);

            if ('' !== $title) {
                $this->title = $title;
            }

            \Craft::$app->language = $language;
        }
    }

    /**
     * @return EventQuery
     */
    public static function find(): ElementQueryInterface
    {
        return new EventQuery(self::class);
    }

    public static function createCondition(): ElementConditionInterface
    {
        return \Craft::createObject(EventCondition::class, [static::class]);
    }

    public static function hasTitles(): bool
    {
        return true;
    }

    public static function isLocalized(): bool
    {
        return true;
    }

    public static function hasUris(): bool
    {
        return true;
    }

    public static function hasStatuses(): bool
    {
        return true;
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_LIVE => \Craft::t('app', 'Live'),
            self::STATUS_PENDING => \Craft::t('app', 'Pending'),
            self::STATUS_EXPIRED => \Craft::t('app', 'Expired'),
            self::STATUS_DISABLED => \Craft::t('app', 'Disabled'),
        ];
    }

    public static function buildQuery(?array $config = null): ElementQueryInterface
    {
        $query = self::find();

        if (null !== $config) {
            $propertyAccessor = new PropertyAccessor();

            foreach ($config as $key => $value) {
                if ($propertyAccessor->isWritable($query, $key)) {
                    $propertyAccessor->setValue($query, $key, $value);
                }
            }
        }

        $query->setOverlapThreshold(Calendar::getInstance()->settings->getOverlapThreshold());
        $query->siteId ??= \Craft::$app->sites->currentSite->id;

        return $query;
    }

    public static function create(?int $siteId = null, ?int $calendarId = null): self
    {
        $settings = Calendar::getInstance()->settings;

        $date = new Carbon('now');
        $date->setTime($date->hour, 0);

        $element = new self();
        $element->startDate = $date;
        $element->endDate = $element->startDate->copy()->addMinutes($settings->getEventDuration());
        $element->allDay = $settings->isAllDayDefault();
        $element->calendarId = $calendarId ?? Calendar::getInstance()->calendars->getFirstCalendarId();
        $element->authorId = \Craft::$app->user->getId();
        $element->postDate = new Carbon('now', DateHelper::UTC);
        $element->enabled = true;

        if ($siteId) {
            $element->siteId = $siteId;

            $siteSettings = $element->getCalendar()->getSiteSettingsForSite($siteId);
            if ($siteSettings) {
                $element->enabledForSite = $siteSettings->enabledByDefault;
            }
        }

        return $element;
    }

    /**
     * @throws SiteNotFoundException
     */
    public function getSupportedSites(): array
    {
        if (static::isLocalized()) {
            $siteSettings = $this->getCalendar()->getSiteSettings();

            $supportedSites = [];
            foreach ($siteSettings as $site) {
                $supportedSites[] = [
                    'siteId' => $site->siteId,
                    'enabledByDefault' => $site->enabledByDefault,
                ];
            }

            return $supportedSites;
        }

        return [\Craft::$app->getSites()->getPrimarySite()->id];
    }

    /**
     * Returns whether the current user can edit the element.
     */
    public function isEditable(): bool
    {
        return PermissionHelper::canEditEvent($this);
    }

    public function can(string $permission): bool
    {
        $currentUser = \Craft::$app->getUser()->getIdentity();
        if ($currentUser->admin) {
            return true;
        }

        if (!isset($this->id)) {
            return false;
        }

        return \Craft::$app->getUserPermissions()->doesUserHavePermission($currentUser->id, $permission);
    }

    public function canView(User $user): bool
    {
        return PermissionHelper::canAccessEvents($this->getCalendar(), $user);
    }

    public static function gqlTypeNameByContext(mixed $context): string
    {
        if ($context instanceof CalendarModel) {
            return $context->handle.'_Event';
        }

        return parent::gqlTypeNameByContext($context);
    }

    public static function gqlMutationNameByContext(mixed $context): string
    {
        return 'save_'.self::gqlTypeNameByContext($context);
    }

    public static function gqlDraftMutationNameByContext(mixed $context): string
    {
        return 'save_'.$context->handle.'_Draft';
    }

    public function getGqlTypeName(): string
    {
        return static::gqlTypeNameByContext($this->getCalendar());
    }

    public function getPostEditUrl(): ?string
    {
        return UrlHelper::cpUrl('calendar/events');
    }

    public function getCalendar(): CalendarModel
    {
        return Calendar::getInstance()->calendars->getCalendarById($this->calendarId);
    }

    public function getAuthorId(): ?int
    {
        return $this->authorId;
    }

    public function getAuthor(): ?User
    {
        if ($this->authorId) {
            return \Craft::$app->users->getUserById($this->authorId);
        }

        return null;
    }

    public function getUriFormat(): ?string
    {
        return $this->getCalendar()->getUriFormat($this->siteId);
    }

    public function isMultiDay(): bool
    {
        return DateHelper::isMultiDay($this->getStartDate(), $this->getEndDate(), $this->getOverlapThreshold());
    }

    public function isCurrentlyHappening(): bool
    {
        static $isHappening;
        if (null === $isHappening) {
            $isHappening = $this->isHappeningOn(new Carbon('now', DateHelper::UTC));
        }

        return $isHappening;
    }

    public function isHappeningOn(\DateTime|string $date): bool
    {
        if (\is_string($date)) {
            $date = new Carbon($date, DateHelper::UTC);
        } elseif ($date instanceof \DateTimeInterface) {
            $date = new Carbon($date->format('Y-m-d H:i:s'), DateHelper::UTC);
        }

        return $date->between($this->getStartDate(), $this->getEndDate());
    }

    public function repeats(): bool
    {
        return $this->repeatType !== self::REPEAT_NEVER;
    }

    /**
     * @return \DateTime[]
     */
    public function getOccurrenceDates(): array
    {
        return $this->getOccurrenceDatesBetween();
    }

    /**
     * @return \DateTime[]
     */
    public function getOccurrenceDatesBetween(?\DateTime $rangeStart = null, ?\DateTime $rangeEnd = null): array
    {
        $rrule = $this->getRRuleObject();

        return $rrule?->getOccurrencesBetween(
            $rangeStart ? DateHelper::parseFloatingCarbon($rangeStart) : null,
            $rangeEnd ? DateHelper::parseFloatingCarbon($rangeEnd) : null,
            self::MAX_OCCURRENCES,
        ) ?? [];
    }

    public function happensOn(\DateTime $date): bool
    {
        $date = DateHelper::parseFloatingCarbon($date)->setTime(0, 0);

        $rrule = $this->getRRuleObject();
        if (null !== $rrule) {
            return $rrule->occursAt($date);
        }

        return $date->toDateString() === $this->getStartDate()->toDateString();
    }

    public function getStartDate(): Carbon
    {
        return $this->startDate;
    }

    public function getStartDateLocalized(): Carbon
    {
        return $this->startDateLocalized;
    }

    public function getEndDate(): Carbon
    {
        return $this->endDate;
    }

    public function getEndDateLocalized(): Carbon
    {
        return $this->endDateLocalized;
    }

    public function getUntil(): ?Carbon
    {
        return $this->until;
    }

    public function getTimezone(): ?string
    {
        return $this->timezone;
    }

    /**
     * Returns the RFC compliant RRULE string
     * Or NULL if no rule present.
     */
    public function getRRuleRFCString(): ?string
    {
        return $this->rrule ?: null;
    }

    public function getHumanReadableRepeatsString(): ?string
    {
        if (!$this->repeats()) {
            return null;
        }

        $locale = \Craft::$app->getLocale();
        $format = $locale->getDateFormat('medium', 'php');
        $locale = $locale->id;
        $locale = preg_replace('/^(\w+)_.*$/', '$1', $locale);

        $rruleObject = $this->getRRuleObject();
        if ($rruleObject instanceof RSet) {
            $rruleObject = $rruleObject->getRRules()[0] ?? null;
        }

        if ($rruleObject instanceof RRule) {
            $string = $rruleObject->humanReadable([
                'locale' => $locale,
                'date_formatter' => static function (\DateTime $date) use ($format) {
                    return $date->format($format);
                },
            ]);

            return ucfirst($string);
        }

        return null;
    }

    public function isInfinite(): bool
    {
        return $this->getRRuleObject()?->isInfinite() ?? false;
    }

    public function isFinite(): bool
    {
        return !$this->isInfinite();
    }

    public function getDateCreated(): ?\DateTime
    {
        return $this->dateCreated;
    }

    public function getPostDate(): ?\DateTime
    {
        return $this->postDate;
    }

    public function getExpiryDate(): ?\DateTime
    {
        return $this->expiryDate;
    }

    public function getStatus(): ?string
    {
        $status = parent::getStatus();
        if (self::STATUS_ENABLED !== $status) {
            return $status;
        }

        $now = DateTimeHelper::now();

        return match (true) {
            !$this->postDate || $this->postDate > $now => self::STATUS_PENDING,
            $this->expiryDate && $this->expiryDate <= $now => self::STATUS_EXPIRED,
            default => self::STATUS_LIVE,
        };
    }

    public function beforeValidate(): bool
    {
        if (!$this->id && !$this->copiedEditorValues && $this->duplicateOf instanceof self && $this->getIsUnpublishedDraft()) {
            $this->copyEditorValuesForDuplicate();
        }

        if ($this->getCalendar()?->getIsScheduling()) {
            $this->addError('calendarId', Calendar::t('Use Bookings to manage booking calendars.'));

            return false;
        }

        $this->setDefaultPostDate();

        return parent::beforeValidate();
    }

    public function getDuration(): EventDuration
    {
        $startDate = $this->getStartDate();
        $endDate = $this->getEndDate();

        if ($this->isAllDay()) {
            $endDate = $endDate->copy()->addSecond();
        }

        return new EventDuration($startDate->diff($endDate));
    }

    public function isAllDay(): bool
    {
        return (bool) $this->allDay;
    }

    public function isRepeating(): bool
    {
        return Calendar::getInstance()->isPro() && $this->repeats();
    }

    public function getRRule(): ?string
    {
        return $this->rrule;
    }

    public function getRRuleObject(): ?RRuleInterface
    {
        if (!$this->rrule) {
            return null;
        }

        return RRuleParser::parse($this->rrule);
    }

    public function getReadableRepeatRule(): ?string
    {
        return $this->getHumanReadableRepeatsString();
    }

    public function diffInDays(self $event): int
    {
        return DateHelper::carbonDiffInDays($this->getStartDate(), $event->getStartDate());
    }

    public function canDuplicate(User $user): bool
    {
        return PermissionHelper::canEditEvent($this, $user);
    }

    public function canDelete(User $user): bool
    {
        return PermissionHelper::canEditEvent($this, $user);
    }

    public function canSave(User $user): bool
    {
        return PermissionHelper::canEditEvent($this, $user);
    }

    public function getAltActions(): array
    {
        $actions = parent::getAltActions();
        foreach ($actions as &$action) {
            if ('elements/duplicate' === ($action['action'] ?? null) && ($action['params']['asUnpublishedDraft'] ?? false)) {
                $action['params'][self::COPY_EDITOR_VALUES_PARAM] = true;
            }
        }

        return $actions;
    }

    /**
     * @throws Exception if reasons
     */
    public function beforeSave(bool $isNew): bool
    {
        if ($this->getCalendar()?->getIsScheduling()) {
            $this->addError('calendarId', Calendar::t('Use Bookings to manage booking calendars.'));

            return false;
        }

        if (!parent::beforeSave($isNew)) {
            return false;
        }

        $this->setDefaultPostDate();
        $this->updateTitle();

        // A draft made with "Edit this and following" splits its event as it's applied
        if ($this->updatingFromDerivative && !$this->propagating && $this->duplicateOf instanceof self) {
            Calendar::getInstance()->series->splitForDraft($this, $this->duplicateOf);
        }

        if (!$this->timezone || '' === trim((string) $this->timezone)) {
            $this->timezone = \Craft::$app->getTimeZone();
        }

        return true;
    }

    /**
     * Craft passes the editor's posted values here when it saves the event, saves a draft of it or applies one.
     * Saves made any other way, like moving an occurrence in the calendar, never read the schedule from the request.
     */
    public function setAttributesFromRequest(array $values): void
    {
        $schedule = array_intersect_key($values, array_flip(self::SCHEDULE_PARAMS));

        // Craft's date/time inputs post a localized date, time, and timezone array.
        // postDate uses Carbon, which Craft's native DateTime typecasting does not normalize.
        if (\array_key_exists('postDate', $values)) {
            $date = DateTimeHelper::toDateTime($values['postDate']);
            $values['postDate'] = $date ? Carbon::instance($date) : null;
        }

        parent::setAttributesFromRequest(array_diff_key($values, $schedule));
        $this->setScheduleFromRequest($schedule);
    }

    /**
     * Sets the schedule from what the event builder posts: `start`, `end`, `until`, `timezone`, `allDay`,
     * `repeatType`, `repeatEndType` and `rrule`. Anything not posted keeps its current value.
     */
    public function setScheduleFromRequest(array $values): void
    {
        if (!$values) {
            return;
        }

        $timezone = $values['timezone'] ?? $this->timezone;
        $this->timezone = \is_string($timezone) && '' !== trim($timezone) ? trim($timezone) : \Craft::$app->getTimeZone();

        $this->startDate = self::parseScheduleDate($values['start'] ?? null) ?? self::parseScheduleDate($values['startDate'] ?? null) ?? $this->startDate;
        $this->endDate = self::parseScheduleDate($values['end'] ?? null) ?? self::parseScheduleDate($values['endDate'] ?? null) ?? $this->endDate;
        $this->until = '' === ($values['until'] ?? null) ? null : self::parseScheduleDate($values['until'] ?? null) ?? $this->until;
        $this->allDay = (bool) ($values['allDay'] ?? $this->allDay);
        $this->repeatType = $values['repeatType'] ?? $this->repeatType;
        $this->repeatEndType = $values['repeatEndType'] ?? $this->repeatEndType;

        // Builder posts exclusive all-day ends; persist end-of-last-day like API creates / FC moves.
        if ($this->allDay && $this->startDate && $this->endDate
            && (\array_key_exists('end', $values) || \array_key_exists('endDate', $values))
        ) {
            $this->endDate = DateHelper::allDayEndFromExclusive($this->startDate, $this->endDate);
        }

        $rrule = $values['rrule'] ?? $this->rrule;
        $this->rrule = \is_string($rrule) ? self::normalizeRRule($rrule, $this->allDay) : $rrule;
    }

    /**
     * Marks the whole schedule as moved by a known distance, like dragging the series in the calendar does.
     * Saving then moves the edited occurrences and occurrence codes along, instead of comparing schedules.
     */
    public function setScheduleShift(?int $seconds): void
    {
        $this->scheduleShift = $seconds;
    }

    public function getScheduleShift(): ?int
    {
        return $this->scheduleShift;
    }

    public function afterSave(bool $isNew): void
    {
        $insertData = [
            'calendarId' => $this->calendarId,
            'authorId' => $this->authorId,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'until' => $this->until,
            'timezone' => $this->timezone,
            'allDay' => (bool) $this->allDay,
            'rrule' => $this->rrule,
            'repeatType' => $this->repeatType,
            'repeatEndType' => $this->repeatEndType,
            'postDate' => $this->postDate,
            'expiryDate' => Db::prepareDateForDb($this->expiryDate),
        ];

        $db = \Craft::$app->db;
        if ($isNew) {
            $insertData['id'] = $this->id;

            $db->createCommand()
                ->insert(self::TABLE, $insertData)
                ->execute()
            ;
        } else {
            $db->createCommand()
                ->update(self::TABLE, $insertData, ['id' => $this->id])
                ->execute()
            ;
        }

        // A copy of a draft made with "Edit this and following" still splits the event when it's applied
        if ($isNew && !$this->propagating && $this->duplicateOf instanceof self && $this->getIsDraft()) {
            Calendar::getInstance()->series->copySplitAt($this->duplicateOf, $this);
        }

        parent::afterSave($isNew);

        $this->persistedCalendarId = $this->calendarId;
        $this->persistedRRule = self::normalizeRRule($this->rrule, $this->isAllDay());
        $this->persistedRepeatType = $this->repeatType;
        $this->persistedRepeatEndType = $this->repeatEndType;
    }

    public function getFieldLayout(): ?FieldLayout
    {
        return $this->getCalendar()->getFieldLayout();
    }

    /**
     * Overrides of single occurrences belong to their event, so Craft carries them through
     * drafts, duplication, deletion and restoring along with it.
     */
    public function getOccurrenceOverrideManager(): NestedElementManager
    {
        return $this->occurrenceOverrideManager ??= new NestedElementManager(
            OccurrenceOverride::class,
            static fn (self $owner) => $owner->createOccurrenceOverrideQuery(),
            [
                'attribute' => 'occurrenceOverrides',
                'propagationMethod' => PropagationMethod::All,
                'valueGetter' => static fn (self $owner) => $owner->getOccurrenceOverrides(),
                'valueSetter' => static function (ElementCollection|OccurrenceOverrideQuery $value, self $owner): void {
                    $owner->occurrenceOverrides = $value;
                },
            ],
        );
    }

    /**
     * @return ElementCollection<int, OccurrenceOverride>|OccurrenceOverrideQuery
     */
    public function getOccurrenceOverrides(): ElementCollection|OccurrenceOverrideQuery
    {
        return $this->occurrenceOverrides ??= $this->createOccurrenceOverrideQuery();
    }

    /**
     * Sets the overrides that duplicating this event copies. Null loads them from the database again.
     *
     * @param null|ElementCollection<int, OccurrenceOverride>|OccurrenceOverrideQuery $value
     */
    public function setOccurrenceOverrides(ElementCollection|OccurrenceOverrideQuery|null $value): void
    {
        $this->occurrenceOverrides = $value;
    }

    /**
     * Every event in this event's series, in order. An event that was never split is a series of one.
     *
     * @return self[]
     */
    public function getSeries(): array
    {
        return Calendar::getInstance()->series->findParts($this)?->all() ?? [$this];
    }

    public function afterPropagate(bool $isNew): void
    {
        $this->getOccurrenceOverrideManager()->maintainNestedElements($this, $isNew);

        parent::afterPropagate($isNew);
    }

    public function beforeDelete(): bool
    {
        if (!parent::beforeDelete()) {
            return false;
        }

        // Before the event is gone, because its ownership rows go with it
        $this->getOccurrenceOverrideManager()->deleteNestedElements($this, $this->hardDelete);

        return true;
    }

    public function afterRestore(): void
    {
        $this->getOccurrenceOverrideManager()->restoreNestedElements($this);

        parent::afterRestore();
    }

    public function builderConfig(): array
    {
        $plugin = Calendar::getInstance();

        return [
            'app' => [
                'pro' => $plugin->isPro(),
                'formats' => DateFormatHelper::toConfig(),
                'weekStartDay' => $plugin->settings->getFirstDayOfWeek(),
                'timeInterval' => $plugin->settings->getTimeInterval(),
                'eventDuration' => $plugin->settings->getEventDuration(),
                'allDayDefault' => $plugin->settings->isAllDayDefault(),
                'showOverlapWarnings' => $plugin->settings->showOverlapWarnings(),
                'overlapThreshold' => $plugin->settings->getOverlapThreshold(),
                'isSolspaceAiConnected' => $plugin->isPro() && $plugin->solspaceAi->isConnected(),
            ],
            'event' => [
                'start' => $this->startDate->timestamp,
                // Event builder / date pickers use exclusive all-day ends (day after last day).
                'end' => $this->allDay
                    ? DateHelper::allDayExclusiveEnd($this->endDate)->timestamp
                    : $this->endDate->timestamp,
                'until' => $this->until?->timestamp,
                'timezone' => $this->timezone ?: DateHelper::UTC,

                'allDay' => $this->allDay,
                'repeatType' => $this->repeatType,
                'repeatEndType' => $this->repeatEndType,
                'rrule' => $this->rrule,
            ],
            // Lists the event's edited occurrences; the editor may move on to a draft's ID later
            'context' => [
                'eventId' => $this->id,
                'calendarId' => (int) $this->calendarId,
                'siteId' => $this->siteId,
                'descriptionFieldHandle' => $this->getCalendar()?->descriptionFieldHandle ?: null,
                'locationFieldHandle' => $this->getCalendar()?->locationFieldHandle ?: null,
                'splitAt' => $plugin->series->getSplitAt($this)?->timestamp,
                'series' => array_map(
                    static fn (?self $part) => $part ? [
                        'url' => $part->getCpEditUrl(),
                        'start' => $part->startDate->timestamp,
                    ] : null,
                    $plugin->series->getNeighbours($this),
                ),
            ],
        ];
    }

    public function jsonSerialize(): array
    {
        $object = [
            'id' => (int) $this->id,
            'url' => $this->getUrl(),
            'title' => $this->title,
            'slug' => $this->slug,
            'start' => $this->startDate->toAtomString(),
            'end' => $this->endDate->toAtomString(),
            'timezone' => $this->timezone,
            'allDay' => $this->isAllDay(),
            'multiDay' => $this->isMultiDay(),
            'repeats' => $this->isRepeating(),
            'readableRepeatRule' => $this->getReadableRepeatRule(),
            'calendar' => $this->getCalendar(),
            'site' => [
                'id' => $this->getSite()->id,
                'name' => $this->getSite()->name,
                'handle' => $this->getSite()->handle,
                'language' => $this->getSite()->language,
            ],
            'canEdit' => $this->isEditable(),
            'startEditable' => $this->isEditable() && Calendar::getInstance()->settings->isDragAndDropEnabled(),
            'durationEditable' => $this->isEditable() && Calendar::getInstance()->settings->isDragAndDropEnabled(),
            'enabled' => (bool) $this->enabled,
            'backgroundColor' => $this->getCalendar()->color,
            'borderColor' => $this->getCalendar()->getDarkerColor(),
            'textColor' => $this->getCalendar()->getContrastColor(),
        ];

        $fieldValues = [];
        foreach ($this->getFieldValues() as $key => $value) {
            $event = new JsonValueTransformerEvent($key, $value);
            $this->trigger(self::EVENT_TRANSFORM_JSON_VALUE, $event);

            $value = $event->getValue();

            if (is_a($value, 'fruitstudios\linkit\base\Link')) {
                $value = $value->getLink([], false);
            }

            if ($value instanceof ElementQuery) {
                $value = $value->ids();
            }

            $fieldValues[$key] = $value;
        }

        return array_merge($object, $fieldValues);
    }

    public function attributeLabels(): array
    {
        return array_merge(parent::attributeLabels(), [
            'startDate' => Calendar::t('Start Date'),
            'endDate' => Calendar::t('End Date'),
            'rrule' => Calendar::t('Repeats'),
            'postDate' => \Craft::t('app', 'Post Date'),
            'expiryDate' => \Craft::t('app', 'Expiry Date'),
        ]);
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $rules[] = [['postDate', 'expiryDate'], DateTimeValidator::class];
        $rules[] = [
            ['postDate'],
            DateCompareValidator::class,
            'operator' => '<',
            'compareAttribute' => 'expiryDate',
            'when' => fn () => $this->postDate && $this->expiryDate,
            'on' => self::SCENARIO_LIVE,
        ];
        $rules[] = [['startDate'], 'validateDates'];
        $rules[] = [['startDate', 'endDate'], 'required'];
        $rules[] = [['rrule'], 'validateRecurrence', 'skipOnEmpty' => false];
        $rules[] = [['startDate'], 'validateSeriesOverlap', 'on' => [self::SCENARIO_DEFAULT, self::SCENARIO_LIVE]];

        return $rules;
    }

    /**
     * Each part of a series covers its own stretch of time. A draft started before the event was split
     * would otherwise bring back occurrences the earlier part has now.
     */
    public function validateSeriesOverlap(): void
    {
        $part = Calendar::getInstance()->series->findOverlappingPart($this);
        if ($part) {
            $this->addError('startDate', Calendar::t('The schedule overlaps “{title}”, another part of this event’s series.', [
                'title' => $part->title,
            ]));
        }
    }

    public function validateRecurrence(): void
    {
        if (!$this->hasRecurrenceChanged()) {
            return;
        }

        $validator = new EventRecurrenceValidator();
        $errors = $validator->validate($this->repeatType, $this->repeatEndType, $this->rrule);

        foreach ($errors as $attribute => $messages) {
            foreach ($messages as $message) {
                $this->addError($attribute, Calendar::t($message));
            }
        }

        if ($errors || !$this->rrule) {
            return;
        }

        $plugin = Calendar::getInstance();
        if (!$plugin->isPro()) {
            $this->addError('rrule', Calendar::t('Repeating events require Calendar Pro.'));
        }

        $calendar = $plugin->calendars->getCalendarById($this->calendarId);
        if ($calendar && !$calendar->allowRepeatingEvents) {
            $this->addError('rrule', Calendar::t('Repeating events are not allowed in the selected calendar.'));
        }
    }

    public function validateDates(): void
    {
        if ($this->startDate >= $this->endDate) {
            $this->addError('startDate', Calendar::t('Start Date must be before End Date'));
        }

        if ($this->startDate->diffInDays($this->endDate, true) > self::SPAN_LIMIT_DAYS) {
            $this->addError('startDate', Calendar::t('The maximum time span of an event is 365 days'));
        }
    }

    public function metaFieldsHtml(bool $static): string
    {
        $fields = [];
        $view = \Craft::$app->getView();

        $fields[] = (function () use ($static, $view) {
            $calendar = $this->getCalendar();
            $calendars = array_filter(Calendar::getInstance()->calendars->getAllAllowedCalendars(), fn (CalendarModel $candidate) => PermissionHelper::canEditCalendar($candidate) && $candidate->getSiteSettingsForSite($this->siteId));
            if (!$static && $this->isEditable() && \count($calendars) > 1) {
                $view->registerAssetBundle(EventEditBundle::class);
                $view->registerTranslations('calendar', ['Couldn’t open the calendar mapping.']);

                return Cp::customSelectFieldHtml([
                    'label' => \Craft::t('app', 'Calendar'),
                    'id' => 'calendar-transfer-select',
                    'value' => $this->calendarId,
                    // The slideout changes the draft after the mapping is reviewed. No calendarId input here.
                    'attributes' => ['data-calendar-transfer-select' => true, 'data-calendar-id' => $this->calendarId, 'data-site-id' => $this->siteId],
                    'options' => array_map(static fn (CalendarModel $candidate) => [
                        'value' => $candidate->id,
                        'label' => $candidate->name,
                        'icon' => Html::tag('svg', Html::tag('circle', '', ['cx' => 8, 'cy' => 8, 'r' => 5, 'style' => ['fill' => $candidate->color]]), ['xmlns' => 'http://www.w3.org/2000/svg', 'viewBox' => '0 0 16 16']),
                    ], array_values($calendars)),
                ]);
            }
            $color = Html::tag('span', '', [
                'aria-hidden' => 'true',
                'style' => [
                    'display' => 'inline-block',
                    'width' => '12px',
                    'height' => '12px',
                    'border-radius' => '50%',
                    'flex-shrink' => '0',
                    'background-color' => $calendar->color,
                    'box-shadow' => 'inset 0 0 1px rgba(0, 0, 0, 0.6)',
                ],
            ]);
            $value = Html::tag('div', $color.Html::tag('span', Html::encode($calendar->name)), [
                'id' => 'calendar',
                'class' => 'flex flex-nowrap',
                'aria-labelledby' => 'calendar-label',
            ]);

            return Cp::fieldHtml($value, [
                'label' => \Craft::t('app', 'Calendar'),
                'id' => 'calendar',
            ]);
        })();

        // Slug
        $fields[] = $this->slugFieldHtml($static);

        // Author - Hide Author from Craft Solo
        if (\Craft::Solo !== \Craft::$app->getEdition()) {
            $fields[] = (function () use ($static) {
                $author = $this->getAuthor();

                return Cp::elementSelectFieldHtml([
                    'label' => \Craft::t('app', 'Author'),
                    'id' => 'authorId',
                    'name' => 'authorId',
                    'elementType' => User::class,
                    'selectionLabel' => \Craft::t('app', 'Choose'),
                    'criteria' => [],
                    'single' => true,
                    'elements' => $author ? [$author] : null,
                    'disabled' => $static,
                ]);
            })();
        }

        $isDeltaRegistrationActive = $view->getIsDeltaRegistrationActive();
        $view->setIsDeltaRegistrationActive(true);
        $view->registerDeltaName('postDate');
        $view->registerDeltaName('expiryDate');
        $view->setIsDeltaRegistrationActive($isDeltaRegistrationActive);

        // Post Date
        $fields[] = Cp::dateTimeFieldHtml([
            'status' => $this->getAttributeStatus('postDate'),
            'label' => \Craft::t('app', 'Post Date'),
            'id' => 'postDate',
            'name' => 'postDate',
            'value' => $this->getPostDate(),
            'errors' => $this->getErrors('postDate'),
            'disabled' => $static,
        ]);

        $fields[] = Cp::dateTimeFieldHtml([
            'status' => $this->getAttributeStatus('expiryDate'),
            'label' => \Craft::t('app', 'Expiry Date'),
            'id' => 'expiryDate',
            'name' => 'expiryDate',
            'value' => $this->expiryDate,
            'errors' => $this->getErrors('expiryDate'),
            'disabled' => $static,
        ]);

        $fields[] = parent::metaFieldsHtml($static);

        return implode("\n", $fields);
    }

    public function prepareEditScreen(Response $response, string $containerId): void
    {
        /** @var CpScreenResponseBehavior $screen */
        $screen = $response->getBehavior('cp-screen');
        if (!$screen) {
            return;
        }

        $screen->selectedSubnavItem('events');
        $calendar = $this->getCalendar();
        $existingCrumbs = \is_array($screen->crumbs) ? $screen->crumbs : [];
        $screen->crumbs([
            [
                'label' => Calendar::t('Calendar'),
                'url' => UrlHelper::cpUrl('calendar'),
            ],
            [
                'label' => Calendar::t('Event List'),
                'url' => UrlHelper::cpUrl('calendar/events'),
            ],
            [
                'label' => $calendar->name,
                'url' => UrlHelper::cpUrl('calendar/events', [
                    'source' => 'calendar:'.$calendar->id,
                    'site' => $this->getSite()->handle,
                ]),
            ],
            ...$existingCrumbs,
        ]);

        if (!\Craft::$app->getRequest()->getHeaders()->has('X-Craft-Container-Id')) {
            $view = \Craft::$app->getView();
            $view->registerAssetBundle(ActionConfirmationBundle::class);
            $view->registerJsWithVars(
                static fn (string $id, string $options) => "Craft.Calendar.confirmEventDraftDiscard(document.getElementById({$id}), {$options});",
                [$containerId, [
                    'title' => \Craft::t('app', 'Discard changes'),
                    'description' => Calendar::t('Unsaved changes will be lost.'),
                    'confirmLabel' => Calendar::t('Discard'),
                ]],
            );
        }

        $plugin = Calendar::getInstance();
        if (!$plugin->isPro() || !$plugin->solspaceAi->isConnected()) {
            return;
        }

        $existingButtons = $screen->additionalButtonsHtml;
        $screen->additionalButtonsHtml(static function () use ($existingButtons) {
            $html = Html::tag('span', '', ['data' => ['event-ai-create-root' => true]]);
            if (\is_callable($existingButtons)) {
                $html .= $existingButtons();
            } elseif (\is_string($existingButtons)) {
                $html .= $existingButtons;
            }

            return $html;
        });
    }

    /**
     * We override actions from Element as we dont want to append View, Edit and Delete actions.
     * We only want our custom Status, Delete and Restore actions.
     *
     * {@inheritdoc}
     */
    public static function actions(string $source): array
    {
        $actions = Collection::make(static::defineActions($source));

        // Give plugins a chance to modify them
        $event = new RegisterElementActionsEvent([
            'source' => $source,
            'actions' => $actions->all(),
        ]);

        BaseEvent::trigger(static::class, self::EVENT_REGISTER_ACTIONS, $event);

        return $event->actions;
    }

    public function attributes(): array
    {
        $names = parent::attributes();
        $names[] = 'authorId';
        $names[] = 'author';

        // Hide Author from Craft Solo
        if (\Craft::Solo === \Craft::$app->getEdition()) {
            unset($names['authorId'], $names['author']);
        }

        return $names;
    }

    public function extraFields(): array
    {
        $names = parent::extraFields();
        $names[] = 'authorId';
        $names[] = 'author';

        // Hide Author from Craft Solo
        if (\Craft::Solo === \Craft::$app->getEdition()) {
            unset($names['authorId'], $names['author']);
        }

        return $names;
    }

    protected function cpEditUrl(): ?string
    {
        $canOpen = \Craft::$app->getRequest()->getIsCpRequest()
            ? \Craft::$app->getElements()->canView($this)
            : $this->isEditable();
        if (!$canOpen) {
            return null;
        }

        return 'calendar/events/'.$this->getCanonicalId();
    }

    protected static function prepElementQueryForTableAttribute(ElementQueryInterface $elementQuery, string $attribute): void
    {
        parent::prepElementQueryForTableAttribute($elementQuery, $attribute);
    }

    protected static function defineSources(?string $context = null): array
    {
        $sources = [
            [
                'key' => '*',
                'label' => Calendar::t('All events'),
                'criteria' => [],
            ],
            ['heading' => Calendar::t('Calendars')],
        ];

        foreach (Calendar::getInstance()->calendars->getAllAllowedCalendars() as $calendar) {
            $sources[] = [
                'key' => 'calendar:'.$calendar->id,
                'label' => $calendar->name,
                'criteria' => ['calendarId' => $calendar->id],
                'sites' => array_keys($calendar->getSiteSettings()),
                'data' => [
                    'id' => $calendar->id,
                    'name' => $calendar->name,
                    'handle' => $calendar->handle,
                    'color' => $calendar->color,
                ],
            ];
        }

        return $sources;
    }

    protected static function defineTableAttributes(): array
    {
        $attributes = [
            'slug' => ['label' => Calendar::t('Slug')],
            'name' => ['label' => Calendar::t('Calendar')],
            'startDate' => ['label' => Calendar::t('Start Date')],
            'endDate' => ['label' => Calendar::t('End Date')],
            'dateCreated' => ['label' => Calendar::t('Date Created')],
            'dateUpdated' => ['label' => Calendar::t('Date Updated')],
            'allDay' => ['label' => Calendar::t('All Day')],
            'rrule' => ['label' => Calendar::t('Repeats')],
            'authorId' => ['label' => Calendar::t('Author ID')],
            'author' => ['label' => Calendar::t('Author')],
            'postDate' => ['label' => Calendar::t('Post Date')],
            'expiryDate' => ['label' => \Craft::t('app', 'Expiry Date')],
            'link' => ['label' => Calendar::t('Link'), 'icon' => 'world'],
        ];

        // Hide Author from Craft Solo
        if (\Craft::Solo === \Craft::$app->getEdition()) {
            unset($attributes['authorId'], $attributes['author']);
        }

        return $attributes;
    }

    protected static function defineSortOptions(): array
    {
        $attributes = [
            'authorId' => Calendar::t('Author ID'),
            'title' => Calendar::t('Title'),
            'name' => Calendar::t('Calendar'),
            'startDate' => Calendar::t('Start Date'),
            'endDate' => Calendar::t('End Date'),
            'dateCreated' => Calendar::t('Date Created'),
            'dateUpdated' => Calendar::t('Date Updated'),
            'allDay' => Calendar::t('All Day'),
            'postDate' => Calendar::t('Post Date'),
            'expiryDate' => \Craft::t('app', 'Expiry Date'),
        ];

        // Hide Author from Craft Solo
        if (\Craft::Solo === \Craft::$app->getEdition()) {
            unset($attributes['authorId']);
        }

        return $attributes;
    }

    protected static function defineSearchableAttributes(): array
    {
        $attributes = [
            'name',
            'authorId',
            'author',
            'id',
            'title',
            'startDate',
            'endDate',
            'dateCreated',
            'dateUpdated',
            'postDate',
        ];

        // Hide Author from Craft Solo
        if (\Craft::Solo === \Craft::$app->getEdition()) {
            unset($attributes['authorId'], $attributes['author']);
        }

        return $attributes;
    }

    protected static function defineDefaultTableAttributes(string $source): array
    {
        return [
            'name',
            'startDate',
            'endDate',
            'dateCreated',
            'dateUpdated',
            'allDay',
            'postDate',
        ];
    }

    protected static function defineActions(?string $source = null): array
    {
        $actions = [
            \Craft::$app->elements->createAction([
                'type' => DeleteEventAction::class,
                'confirmationMessage' => Calendar::t('Are you sure you want to delete the selected events?'),
                'successMessage' => Calendar::t('Events deleted.'),
            ]),
            \Craft::$app->elements->createAction([
                'type' => SetStatusAction::class,
            ]),
        ];

        if (version_compare(\Craft::$app->getVersion(), '3.1', '>=')) {
            $actions[] = \Craft::$app->elements->createAction([
                'type' => Restore::class,
                'successMessage' => \Craft::t('app', 'Events restored.'),
                'partialSuccessMessage' => \Craft::t('app', 'Some events restored.'),
                'failMessage' => \Craft::t('app', 'Events not restored.'),
            ]);
        }

        return $actions;
    }

    protected function tableAttributeHtml(string $attribute): string
    {
        switch ($attribute) {
            case 'author':
                $author = $this->getAuthor();

                return $author ? Cp::elementHtml($author) : '';

            case 'name':
                return \sprintf(
                    '<div style="white-space: nowrap;"><span class="color-indicator" style="background-color: %s;"></span>%s</div>',
                    $this->getCalendar()->color,
                    $this->getCalendar()->name
                );

            case 'allDay':
                return $this->allDay ? Calendar::t('Yes') : Calendar::t('No');

            case 'rrule':
                return $this->repeats() ? Calendar::t('Yes') : Calendar::t('No');

            case 'status':
                return Calendar::t(ucfirst($this->getStatus()));

            case 'startDate':
            case 'endDate':
                return $this->scheduleDateHtml($this->{$attribute});

            default:
                return parent::tableAttributeHtml($attribute);
        }
    }

    protected function attributeHtml(string $attribute): string
    {
        switch ($attribute) {
            case 'author':
                $author = $this->getAuthor();

                return $author ? Cp::elementChipHtml($author) : '';

            case 'name':
                return \sprintf(
                    '<div style="white-space: nowrap;"><span class="color-indicator" style="background-color: %s;"></span>%s</div>',
                    $this->getCalendar()->color,
                    $this->getCalendar()->name
                );

            case 'allDay':
                return $this->allDay ? Calendar::t('Yes') : Calendar::t('No');

            case 'rrule':
                return $this->repeats() ? Calendar::t('Yes') : Calendar::t('No');

            case 'status':
                return Calendar::t(ucfirst($this->getStatus()));

            case 'startDate':
            case 'endDate':
                return $this->scheduleDateHtml($this->{$attribute});

            default:
                return parent::attributeHtml($attribute);
        }
    }

    protected function route(): array|string|null
    {
        if (!$this->previewing && self::STATUS_LIVE !== $this->getStatus()) {
            return null;
        }

        // Make sure the section is set to have URLs for this site
        $siteId = \Craft::$app->getSites()->getCurrentSite()->id;
        $siteSettings = $this->getCalendar()->getSiteSettingsForSite($siteId);

        if (!isset($siteSettings) || !$siteSettings->hasUrls) {
            return null;
        }

        return [
            'templates/render',
            [
                'template' => $siteSettings->template,
                'variables' => [
                    'event' => $this,
                ],
            ],
        ];
    }

    protected function safeActionMenuItems(): array
    {
        // Hide the edit option since we're already on the edit screen
        return [];
        /*
        if (!$this->id) {
            return parent::safeActionMenuItems();
        }

        $safeActionMenuItems = [];

        if ($this->can('view') && $this->isEditable()) {
            $editId = sprintf('action-edit-%s', mt_rand());

            $safeActionMenuItems[] = [
                'id' => $editId,
                'icon' => 'edit',
                'label' => \Craft::t('app', 'Edit {type}', [
                    'type' => static::lowerDisplayName(),
                ]),
            ];
        }

        return $safeActionMenuItems;
        */
    }

    protected function destructiveActionMenuItems(): array
    {
        // Uncomment the block below to add ... and extra context menu to last item in breadcrumbs list
        return parent::destructiveActionMenuItems();
        /*
        if (!$this->id) {
            return parent::destructiveActionMenuItems();
        }

        $destructiveItems = [];

        $siteHandle = $this->getSite()->handle;

        $redirectUrl = UrlHelper::cpUrl('calendar/events?site='.$siteHandle.'&source=calendar:'.$this->calendarId);

        if ($this->can('delete') && $this->isEditable()) {
            $destructiveItems[] = [
                'icon' => 'trash',
                'label' => \Craft::t('app', 'Delete {type}', [
                    'type' => static::lowerDisplayName(),
                ]),
                'action' => 'calendar/events/delete',
                'params' => [
                    'siteId' => $this->siteId,
                    'id' => $this->getCanonicalId(),
                    'eventId' => $this->getCanonicalId(),
                    'elementId' => $this->getCanonicalId(),
                ],
                'redirect' => $redirectUrl,
                'confirm' => \Craft::t('app', 'Are you sure you want to delete this {type}?', [
                    'type' => static::lowerDisplayName(),
                ]),
                'destructive' => false,
            ];
        }

        return $destructiveItems;
        */
    }

    private function copyEditorValuesForDuplicate(): void
    {
        $request = \Craft::$app->getRequest();
        if (!$request instanceof Request || !$request->getIsCpRequest() || !$request->getIsPost()
            || ['elements', 'duplicate'] !== $request->getActionSegments()
            || !$request->getBodyParam(self::COPY_EDITOR_VALUES_PARAM)) {
            return;
        }

        // Craft authorizes and creates the copy before validating it. Apply the form to that copy.
        $attributes = ['title', 'postDate', 'expiryDate', ...self::SCHEDULE_PARAMS];
        $scenario = $this->getScenario();
        $this->setScenario(self::SCENARIO_LIVE);

        try {
            $this->setAttributesFromRequest(array_intersect_key($request->getBodyParams(), array_flip($attributes)));
            $this->setFieldValuesFromRequest('fields');
            $this->copiedEditorValues = true;
        } finally {
            $this->setScenario($scenario);
        }
    }

    private function scheduleDateHtml(?Carbon $date): string
    {
        if (!$date) {
            return '';
        }

        // Event dates are floating wall-clock values; formatting must not shift their time or day.
        $formatter = clone \Craft::$app->getFormattingLocale()->getFormatter();
        $formatter->timeZone = 'UTC';
        $type = $this->allDay ? DateFormatHelper::TYPE_DATE : DateFormatHelper::TYPE_DATETIME;
        $format = DateFormatHelper::get($type, length: 'short');
        $value = DateHelper::parseFloatingCarbon($date);

        return $this->allDay ? $formatter->asDate($value, $format) : $formatter->asDatetime($value, $format);
    }

    private function setDefaultPostDate(): void
    {
        if ($this->postDate || !$this->enabled || $this->resaving || $this->getIsRevision()
            || !\in_array($this->getScenario(), [self::SCENARIO_DEFAULT, self::SCENARIO_LIVE], true)) {
            return;
        }

        $this->postDate = Carbon::instance(DateTimeHelper::now())->startOfMinute();
        if ($this->expiryDate && $this->postDate >= $this->expiryDate) {
            $this->postDate = Carbon::instance($this->expiryDate)->subDay();
        }
    }

    /**
     * Dates are posted as strings or as Craft's `date`/`time` pairs. Returns null for anything else.
     */
    private static function parseScheduleDate(mixed $value): ?Carbon
    {
        if (\is_array($value)) {
            $value = trim(($value['date'] ?? '').' '.($value['time'] ?? ''));
        }

        if (null === $value || '' === $value) {
            return null;
        }

        try {
            return DateHelper::parseFloatingCarbon($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function createOccurrenceOverrideQuery(): OccurrenceOverrideQuery
    {
        return OccurrenceOverride::find()
            ->owner($this)
            ->orderBy(['calendar_occurrence_overrides.recurrenceId' => \SORT_ASC])
        ;
    }

    private function getOverlapThreshold(): int
    {
        static $overlapThreshold;
        if (null === $overlapThreshold) {
            $overlapThreshold = Calendar::getInstance()->settings->getOverlapThreshold();
        }

        return $overlapThreshold;
    }

    private function hasRecurrenceChanged(): bool
    {
        if (!$this->id) {
            return true;
        }

        return $this->persistedCalendarId !== $this->calendarId
            || $this->persistedRRule !== self::normalizeRRule($this->rrule, $this->isAllDay())
            || $this->persistedRepeatType !== $this->repeatType
            || $this->persistedRepeatEndType !== $this->repeatEndType;
    }

    private static function normalizeRRule(?string $rrule, bool $allDay): ?string
    {
        if (!$rrule) {
            return null;
        }

        $rrule = str_replace(["\r\n", "\r"], "\n", trim($rrule));
        if (!$rrule) {
            return null;
        }

        if ($allDay) {
            return RRuleStringNormalizer::normalizeAllDayRRule($rrule);
        }

        return $rrule;
    }

    /**
     * Parses rules like "TU,WE,FR" and returns an array of [TU, WE, FR]
     * Returns NULL if the rule string is empty.
     */
    private function getArrayFromRRuleString(?string $data = null): ?array
    {
        if (!$data) {
            return null;
        }

        return explode(',', $data);
    }
}
