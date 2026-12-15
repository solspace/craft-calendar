<?php

namespace Solspace\Calendar\Elements\Db;

use Carbon\Carbon;
use craft\base\ElementInterface;
use craft\db\Table;
use craft\elements\db\ElementQuery;
use craft\helpers\Db;
use RRule\RRule;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Duration\DayDuration;
use Solspace\Calendar\Library\Duration\DurationInterface;
use Solspace\Calendar\Library\Duration\MonthDuration;
use Solspace\Calendar\Library\Duration\WeekDuration;
use Solspace\Calendar\Library\Exceptions\CalendarException;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Library\Helpers\PermissionHelper;
use Solspace\Calendar\Library\Helpers\RecurrenceHelper;
use Solspace\Calendar\Records\CalendarRecord;
use Solspace\Calendar\Services\EventsService;
use Solspace\Calendar\Services\ExceptionsService;
use Solspace\Calendar\Services\SelectDatesService;
use yii\base\Model;
use yii\db\Connection;
use yii\db\Expression;

class EventQuery extends ElementQuery
{
    public const MAX_EVENT_LENGTH_DAYS = 365;

    public const TARGET_MONTH = 'Month';
    public const TARGET_WEEK = 'Week';
    public const TARGET_DAY = 'Day';

    private const INPUT_FORMATS = [
        // ISO / RFC
        'Y-m-d\TH:i:sP',
        'Y-m-d\TH:i:s\Z',
        \DATE_RFC3339,
        \DATE_ATOM,

        // Common SQL/ISO-ish
        'Y-m-d H:i:s',
        'Y-m-d H:i',
        'Y-m-d',

        // UK/EU (DMY)
        'd/m/Y H:i:s',
        'd/m/Y H:i',
        'd/m/Y',
        'd-m-Y H:i:s',
        'd-m-Y H:i',
        'd-m-Y',
        'd.m.Y H:i:s',
        'd.m.Y H:i',
        'd.m.Y',

        // US (MDY)
        'm/d/Y H:i:s',
        'm/d/Y H:i',
        'm/d/Y',
        'm-d-Y H:i:s',
        'm-d-Y H:i',
        'm-d-Y',
        'm.d.Y H:i:s',
        'm.d.Y H:i',
        'm.d.Y',
    ];

    public ?int $typeId = null;

    private static ?string $lastCachedConfigStateHash = null;

    private ?array $calendarId = null;

    private ?array $calendarUid = null;

    private ?array $calendar = null;

    private array|int|string|null $authorId = null;

    private Carbon|\DateTime|string|null $postDate = null;

    private Carbon|\DateTime|string|null $startDate = null;

    private Carbon|\DateTime|string|null $endDate = null;

    private Carbon|\DateTime|string|null $startsBefore = null;

    private Carbon|\DateTime|string|null $startsBeforeOrAt = null;

    private Carbon|\DateTime|string|null $startsAfter = null;

    private Carbon|\DateTime|string|null $startsAfterOrAt = null;

    private Carbon|\DateTime|string|null $endsAfter = null;

    private Carbon|\DateTime|string|null $endsAfterOrAt = null;

    private Carbon|\DateTime|string|null $endsBefore = null;

    private Carbon|\DateTime|string|null $endsBeforeOrAt = null;

    private ?bool $allDay = null;

    private Carbon|\DateTime|string|null $until = null;

    private bool $allowedCalendarsOnly = false;

    private Carbon|\DateTime|string|null $rangeStart = null;

    private Carbon|\DateTime|string|null $rangeEnd = null;

    private bool|int|string $loadOccurrences = true;

    private ?int $overlapThreshold = null;

    private ?bool $shuffle = null;

    /** @var null|array - [date, [eventId, ..]] */
    private ?array $eventCache = null;

    /** @var null|array - events ordered by startDate */
    private ?array $eventsByDate = null;

    /** @var Event[] - events ordered by date */
    private ?array $events = null;

    /** @var int[] */
    private ?array $eventIds = null;

    private ?array $eventsByMonth = null;

    private ?array $eventsByWeek = null;

    private ?array $eventsByDay = null;

    private ?array $eventsByHour = null;

    private ?int $totalCount = null;

    private ?int $firstDay = null;

    private ?bool $noMultiDayGroup = null;

    public function __construct(string $elementType, array $config = [])
    {
        $this->orderBy = ['startDate' => \SORT_ASC];
        $this->firstDay = Calendar::getInstance()->settings->getFirstDayOfWeek();

        parent::__construct($elementType, $config);
    }

    public function setCalendarId(array|int|string|null $value = null): self
    {
        if (null !== $value && !\is_array($value)) {
            $value = [$value];
        }

        $this->calendarId = $value;

        return $this;
    }

    public function setCalendarUid(array|string|null $value = null): self
    {
        if (null !== $value && !\is_array($value)) {
            $value = [$value];
        }

        $this->calendarUid = $value;

        return $this;
    }

    public function setCalendar(array|string|null $value = null): self
    {
        if (null !== $value && !\is_array($value)) {
            $value = [$value];
        }

        $this->calendar = $value;

        return $this;
    }

    public function setAuthorId(array|int|string|null $value = null): self
    {
        if (null !== $value && !\is_array($value)) {
            $value = [$value];
        }

        $this->authorId = $value;

        return $this;
    }

    /**
     * Narrows the query results based on the entries’ author ID(s).
     *
     * Possible values include:
     *
     * | Value | Fetches entries…
     * | - | -
     * | `1` | with an author with an ID of 1.
     * | `'not 1'` | not with an author with an ID of 1.
     * | `[1, 2]` | with an author with an ID of 1 or 2.
     * | `['and', 1, 2]` |  with authors with IDs of 1 and 2.
     * | `['not', 1, 2]` | not with an author with an ID of 1 or 2.
     *
     * ---
     *
     * ```twig
     * {# Fetch entries with an author with an ID of 1 #}
     * {% set {elements-var} = {twig-method}
     *   .authorId(1)
     *   .all() %}
     * ```
     *
     * ```php
     * // Fetch entries with an author with an ID of 1
     * ${elements-var} = {php-method}
     *     ->authorId(1)
     *     ->all();
     * ```
     *
     * @param mixed $value The property value
     *
     * @return static self reference
     *
     * @uses $authorId
     */
    public function authorId(mixed $value): static
    {
        $this->authorId = $value;

        return $this;
    }

    public function setPostDate(Carbon|\DateTime|string|null $value = null): self
    {
        $this->postDate = $value;

        return $this;
    }

    public function setStartDate(Carbon|\DateTime|string|null $value = null): self
    {
        $this->startDate = $this->parseCarbon($value);

        return $this;
    }

    public function setEndDate(Carbon|\DateTime|string|null $value = null): self
    {
        $this->endDate = $this->parseCarbon($value);

        return $this;
    }

    public function setStartsBefore(Carbon|\DateTime|string|null $startsBefore): self
    {
        $this->startsBefore = $this->parseCarbon($startsBefore);

        return $this;
    }

    public function setStartsBeforeOrAt(Carbon|\DateTime|string|null $startsBeforeOrAt): self
    {
        $this->startsBeforeOrAt = $this->parseCarbon($startsBeforeOrAt);

        return $this;
    }

    public function setStartsAfter(Carbon|\DateTime|string|null $startsAfter): self
    {
        $this->startsAfter = $this->parseCarbon($startsAfter);

        return $this;
    }

    public function setStartsAfterOrAt(Carbon|\DateTime|string|null $startsAfterOrAt): self
    {
        $this->startsAfterOrAt = $this->parseCarbon($startsAfterOrAt);

        return $this;
    }

    public function setEndsAfter(Carbon|\DateTime|string|null $endsAfter): self
    {
        $this->endsAfter = $this->parseCarbon($endsAfter);

        return $this;
    }

    public function setEndsAfterOrAt(Carbon|\DateTime|string|null $endsAfterOrAt): self
    {
        $this->endsAfterOrAt = $this->parseCarbon($endsAfterOrAt);

        return $this;
    }

    public function setEndsBefore(Carbon|\DateTime|string|null $endsBefore): self
    {
        $this->endsBefore = $this->parseCarbon($endsBefore);

        return $this;
    }

    public function setEndsBeforeOrAt(Carbon|\DateTime|string|null $endsBeforeOrAt): self
    {
        $this->endsBeforeOrAt = $this->parseCarbon($endsBeforeOrAt);

        return $this;
    }

    /**
     * @return $this
     */
    public function setAllDay(?bool $value): self
    {
        $this->allDay = $value;

        return $this;
    }

    public function setUntil(Carbon|\DateTime|string|null $value = null): self
    {
        $this->until = $this->parseCarbon($value);

        return $this;
    }

    public function setAllowedCalendarsOnly(bool $value): self
    {
        $this->allowedCalendarsOnly = $value;

        return $this;
    }

    public function setRangeStart(Carbon|\DateTime|string|null $rangeStart = null): self
    {
        $this->rangeStart = $this->parseCarbon($rangeStart);

        return $this;
    }

    public function setRangeEnd(Carbon|\DateTime|string|null $rangeEnd = null): self
    {
        $this->rangeEnd = $this->parseCarbon($rangeEnd);
        if ('000000' === $this->rangeEnd->format('His')) {
            $this->rangeEnd->setTime(23, 59, 59);
        }

        return $this;
    }

    public function setDateRangeStart(Carbon|\DateTime|string|null $rangeStart = null): self
    {
        return $this->setRangeStart($rangeStart);
    }

    public function setDateRangeEnd(Carbon|\DateTime|string|null $rangeEnd = null): self
    {
        return $this->setRangeEnd($rangeEnd);
    }

    public function setLoadOccurrences(bool|int|string $loadOccurrences): self
    {
        $this->loadOccurrences = $loadOccurrences;

        return $this;
    }

    public function setOverlapThreshold(?int $overlapThreshold = null): self
    {
        $this->overlapThreshold = $overlapThreshold;

        return $this;
    }

    public function setShuffle(bool $shuffle): self
    {
        $this->shuffle = $shuffle;

        return $this;
    }

    /**
     * @deprecated since Carbon 3.0.0, this is no longer possible
     */
    public function setFirstDay(int $firstDay): self
    {
        return $this;
    }

    public function count($q = '*', $db = null): bool|int|string|null
    {
        if ($this->isElementIndexRequest()) {
            // sort startDate, endDate, dateCreated, dateUpdated, and postDate before pagination / before event cache and excess cutoff
            return parent::count($q, $db);
        }

        // During event saves, fetch stored elements rather than occurrence clones.
        if ($this->shouldBypassCachedQuery()) {
            return parent::count($q, $db);
        }

        $this->all($db);

        if (null === $this->totalCount) {
            $this->totalCount = \count($this->events ?? []);
        }

        return $this->totalCount;
    }

    /**
     * @param null|mixed $db
     *
     * @return null|array|ElementInterface
     */
    public function one($db = null): array|Model|null
    {
        $oldLimit = $this->limit;
        $this->limit = 1;

        $events = $this->all($db);

        $this->limit = $oldLimit;

        if (\count($events) >= 1) {
            return reset($events);
        }

        return null;
    }

    /**
     * @param null|mixed $db
     *
     * @return Event[]
     */
    public function all($db = null): array
    {
        // If an array data is requested - return it as is, without fetching occurrences
        if ($this->asArray) {
            $this->loadOccurrences = false;

            return parent::all($db);
        }

        $configHash = $this->getConfigStateHash();

        if ($this->isElementIndexRequest()) {
            $this->loadOccurrences = false;

            // sort startDate, endDate, dateCreated, dateUpdated, and postDate before pagination / before event cache and excess cutoff
            return parent::all($db);
        }

        // During event saves, fetch stored elements rather than occurrence clones.
        if ($this->shouldBypassCachedQuery()) {
            return parent::all($db);
        }

        if (null === $this->events || self::$lastCachedConfigStateHash !== $configHash) {
            $limit = $this->limit;
            $offset = $this->offset;
            $indexBy = $this->indexBy;
            $this->limit = null;
            $this->offset = null;
            $this->indexBy = null;

            $ids = parent::ids($db);

            $this->limit = $limit;
            $this->offset = $offset;
            $this->indexBy = $indexBy;

            if (empty($ids)) {
                return [];
            }

            $this->events = [];
            $this->eventCache = [];
            $this->eventsByDate = [];
            $this->eventsByHour = [];
            $this->eventsByDay = [];
            $this->eventsByWeek = [];
            $this->eventsByMonth = [];

            $this->cacheSingleEvents($ids);
            $this->cacheRecurringEvents($ids);

            // If the order relies on event field values (not just dates), results can only be cut down to $limit/$offset after
            // they've been fully built and sorted by their real values so we need to make sure valid results are not chopped off
            $orderByNeedsEventData = $this->orderByNeedsEventData();

            // Order the dates in a chronological order
            if (!$orderByNeedsEventData && ($this->shouldOrderByStartDate() || $this->shouldOrderByEndDate())) {
                $this->orderDates($this->eventCache);
            }

            if ($this->shouldRandomize()) {
                $this->randomizeDates($this->eventCache);
            }

            if ($this->shuffle) {
                shuffle($this->eventCache);
            }

            $this->cacheToStorage($orderByNeedsEventData, $db);
            $this->orderEvents($this->events);

            if ($orderByNeedsEventData) {
                // Remove excess events based on $limit and $offset, now that they've been sorted by their real values
                $this->cutOffExcess($this->events);
            }

            $this->indexEvents($this->events);

            // Build up an event cache, to be accessed later
            $this->cacheEvents();
            self::$lastCachedConfigStateHash = $configHash;
        }

        return $this->events;
    }

    public function batch($batchSize = null, $db = null): array
    {
        return array_chunk($this->all($db), $batchSize);
    }

    public function nth(int $n, ?Connection $db = null): array|Model|null
    {
        $this->all($db);

        return $this->events[$n] ?? null;
    }

    /**
     * @return int[]
     */
    public function ids(?Connection $db = null): array
    {
        $events = $this->all($db);

        $eventIds = [];
        foreach ($events as $event) {
            if (null === $event) {
                continue;
            }

            $eventIds[] = $event->id;
        }

        return array_unique($eventIds);
    }

    public function getGroupedByMonth(): array
    {
        return $this->extractGroupedEvents(MonthDuration::class, self::TARGET_MONTH);
    }

    public function getEventsByMonth(Carbon $date): array
    {
        return $this->extractSpecificDurationEvents($this->resetMonth($date), self::TARGET_MONTH);
    }

    /**
     * @return Event[]
     */
    public function getGroupedByWeek(): array
    {
        return $this->extractGroupedEvents(WeekDuration::class, self::TARGET_WEEK);
    }

    /**
     * @return Event[]
     */
    public function getEventsByWeek(Carbon $date): array
    {
        return $this->extractSpecificDurationEvents($this->resetWeek($date), self::TARGET_WEEK);
    }

    /**
     * @return Event[]
     */
    public function getGroupedByDay(): array
    {
        return $this->extractGroupedEvents(DayDuration::class, self::TARGET_DAY);
    }

    /**
     * @return Event[]
     */
    public function getEventsByDay(Carbon $date): array
    {
        return $this->extractSpecificDurationEvents($this->resetDay($date), self::TARGET_DAY);
    }

    /**
     * @return Event[]
     */
    public function getEventsByHour(Carbon $date): array
    {
        $this->all();
        $hour = $date->setMinutes(0)->setSeconds(0);

        return $this->eventsByHour[$hour->getTimestamp()] ?? [];
    }

    protected function beforePrepare(): bool
    {
        $eventsTable = Event::TABLE_STD;
        $calendarTable = CalendarRecord::tableName();
        $usersTable = Table::USERS;

        if ($this->allowedCalendarsOnly) {
            $isAdmin = PermissionHelper::isAdmin();
            $canManageAll = PermissionHelper::checkPermission(Calendar::PERMISSION_EVENTS_FOR_ALL);

            if (!$isAdmin && !$canManageAll) {
                $allowedUids = PermissionHelper::getNestedPermissionIds(Calendar::PERMISSION_EVENTS_FOR);
                if (!\is_array($allowedUids) || [] === $allowedUids) {
                    return false;
                }

                $allowedIds = array_filter(array_map(static function ($uid) {
                    return Db::idByUid(CalendarRecord::TABLE, $uid);
                }, $allowedUids));

                if ([] === $allowedIds) {
                    return false;
                }

                $this->subQuery->andWhere([$eventsTable.'.[[calendarId]]' => array_values($allowedIds)]);
            }

            if (!$isAdmin && Calendar::getInstance()->settings->isAuthoredEventEditOnly()) {
                $this->subQuery->andWhere([$eventsTable.'.[[authorId]]' => \Craft::$app->user->id]);
            }
        }

        $this->joinElementTable($eventsTable);
        $hasCalendarsJoined = false;
        $hasRelations = false;
        $hasUsers = false;

        if (!empty($this->join)) {
            foreach ($this->join as $join) {
                if ($join[1] === $calendarTable) {
                    $hasCalendarsJoined = true;
                }

                if (Table::RELATIONS.' relations' === $join[1]) {
                    $hasRelations = true;
                }

                if (isset($join[1]['relations']) && Table::RELATIONS === $join[1]['relations']) {
                    $hasRelations = true;
                }

                if (Table::USERS === $join[1]) {
                    $hasUsers = true;
                }
            }
        }

        if (!$hasCalendarsJoined) {
            if (null === $this->join) {
                $this->join = [];
            }

            $this->join[] = ['INNER JOIN', $calendarTable, "{$calendarTable}.[[id]] = {$eventsTable}.[[calendarId]]"];
        }

        if (!$hasUsers) {
            if (null === $this->join) {
                $this->join = [];
            }

            $this->join[] = ['LEFT JOIN', $usersTable, "{$usersTable}.[[id]] = {$eventsTable}.[[authorId]]"];
        }

        $select = [
            $eventsTable.'.[[calendarId]]',
            $eventsTable.'.[[authorId]]',
            $eventsTable.'.[[startDate]]',
            $eventsTable.'.[[endDate]]',
            $eventsTable.'.[[dateCreated]]',
            $eventsTable.'.[[dateUpdated]]',
            $eventsTable.'.[[allDay]]',
            $eventsTable.'.[[rrule]]',
            $eventsTable.'.[[freq]]',
            $eventsTable.'.[[interval]]',
            $eventsTable.'.[[count]]',
            $eventsTable.'.[[until]]',
            $eventsTable.'.[[byMonth]]',
            $eventsTable.'.[[byYearDay]]',
            $eventsTable.'.[[byMonthDay]]',
            $eventsTable.'.[[byDay]]',
            $eventsTable.'.[[postDate]]',
            $usersTable.'.[[username]]',
            $calendarTable.'.[[name]]',
        ];

        if ($hasRelations) {
            $select[] = '[[relations.sortOrder]]';
        }

        // select the price column
        $this->query->select($select);

        if ($this->calendarId) {
            if (\is_array($this->calendarId)) {
                $firstCalendar = reset($this->calendarId);
                $isWildcard = '*' === $firstCalendar;
            } else {
                $isWildcard = '*' === $this->calendarId;
            }

            if (!$isWildcard) {
                $this->subQuery->andWhere(Db::parseParam($eventsTable.'.[[calendarId]]', $this->calendarId));
            }
        }

        if ($this->calendarUid) {
            $this->subQuery->andWhere(Db::parseParam($calendarTable.'.[[uid]]', $this->calendarUid));
        }

        if ($this->calendar) {
            $this->subQuery->andWhere(Db::parseParam($calendarTable.'.[[handle]]', $this->calendar));
        }

        if ($this->authorId) {
            $this->subQuery->andWhere(Db::parseParam($eventsTable.'.[[authorId]]', $this->authorId));
        }

        if ($this->dateCreated) {
            $value = $this->dateCreated;
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[dateCreated]]',
                    \is_array($value) ? $value : $this->extractDateAsFormattedString($value)
                )
            );
        }

        if ($this->dateUpdated) {
            $value = $this->dateUpdated;
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[dateUpdated]]',
                    \is_array($value) ? $value : $this->extractDateAsFormattedString($value)
                )
            );
        }

        if ($this->postDate) {
            $value = $this->postDate;
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[postDate]]',
                    \is_array($value) ? $value : $this->extractDateAsFormattedString($value)
                )
            );
        }

        if ($this->startDate) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[startDate]]',
                    $this->extractDateAsFormattedString($this->startDate)
                )
            );
        }

        if ($this->startsBefore) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[startDate]]',
                    $this->extractDateAsFormattedString($this->startsBefore),
                    '<'
                )
            );
        }

        if ($this->startsBeforeOrAt) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[startDate]]',
                    $this->extractDateAsFormattedString($this->startsBeforeOrAt),
                    '<='
                )
            );
        }

        if ($this->startsAfter) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[startDate]]',
                    $this->extractDateAsFormattedString($this->startsAfter),
                    '>'
                )
            );
        }

        if ($this->startsAfterOrAt) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[startDate]]',
                    $this->extractDateAsFormattedString($this->startsAfterOrAt),
                    '>='
                )
            );
        }

        if ($this->endsAfter) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[endDate]]',
                    $this->extractDateAsFormattedString($this->endsAfter),
                    '>'
                )
            );
        }

        if ($this->endsAfterOrAt) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[endDate]]',
                    $this->extractDateAsFormattedString($this->endsAfterOrAt),
                    '>='
                )
            );
        }

        if ($this->endsBefore) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[endDate]]',
                    $this->extractDateAsFormattedString($this->endsBefore),
                    '<'
                )
            );
        }

        if ($this->endsBeforeOrAt) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[endDate]]',
                    $this->extractDateAsFormattedString($this->endsBeforeOrAt),
                    '<='
                )
            );
        }

        if ($this->endDate) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[endDate]]',
                    $this->extractDateAsFormattedString($this->endDate)
                )
            );
        }

        if ($this->rangeStart) {
            $rangeStartString = $this->extractDateAsFormattedString($this->rangeStart);

            $this->subQuery->andWhere(
                "({$eventsTable}.[[rrule]] IS NULL AND {$eventsTable}.[[endDate]] >= :rangeStart)
                OR ({$eventsTable}.[[rrule]] IS NOT NULL AND {$eventsTable}.[[until]] IS NOT NULL AND {$eventsTable}.[[until]] >= :rangeStart)
                OR ({$eventsTable}.[[rrule]] IS NOT NULL AND {$eventsTable}.[[until]] IS NULL)
                OR ({$eventsTable}.[[freq]] = :freq)",
                [
                    'rangeStart' => $rangeStartString,
                    'freq' => RecurrenceHelper::SELECT_DATES,
                ]
            );
        }

        if ($this->rangeEnd) {
            $rangeEndString = $this->extractDateAsFormattedString($this->rangeEnd);

            $this->subQuery->andWhere(
                "{$eventsTable}.[[startDate]] <= :rangeEnd OR {$eventsTable}.[[freq]] = :freq",
                [
                    'rangeEnd' => $rangeEndString,
                    'freq' => RecurrenceHelper::SELECT_DATES,
                ]
            );
        }

        if ($this->allDay) {
            $this->subQuery->andWhere(Db::parseParam($eventsTable.'.[[allDay]]', (bool) $this->allDay));
        }

        if ($this->until) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    $eventsTable.'.[[until]]',
                    $this->extractDateAsFormattedString($this->until)
                )
            );
        }

        return parent::beforePrepare();
    }

    private function hasExplicitTime(string $value): bool
    {
        // looks for HH:MM or a 'T' with time portion
        return (bool) preg_match('/(?:T|\s)\d{1,2}:\d{2}/', $value);
    }

    /**
     * Normalize a date string (possibly with an operator) to 'Y-m-d H:i:s' UTC.
     * Returns the original trimmed string if it can’t confidently parse it.
     */
    private function normalizeStringDate(string $date, ?\DateTimeZone $defaultTz = null): string
    {
        $date = trim($date);
        if ('' === $date) {
            return $date;
        }

        // Extract optional operator
        $operator = '';
        if (preg_match('/^(<=|>=|<>|<|>|=)\s*(.+)$/', $date, $matches)) {
            $operator = $matches[1];
            $date = trim($matches[2]);
        }

        // Numeric unix timestamp?
        if (ctype_digit($date)) {
            $datetime = (new \DateTimeImmutable('@'.$date))->setTimezone(new \DateTimeZone('UTC'));

            return ltrim($operator.' '.$datetime->format('Y-m-d H:i:s'));
        }

        $hasTime = $this->hasExplicitTime($date);

        $defaultTz ??= new \DateTimeZone('UTC');

        // Try whitelisted formats first
        foreach (self::INPUT_FORMATS as $format) {
            $datetime = \DateTimeImmutable::createFromFormat($format, $date, $defaultTz);
            if ($datetime instanceof \DateTimeImmutable) {
                if (!$hasTime) {
                    $datetime = $datetime->setTime(0, 0, 0);
                }

                // If input had no tz info, $defaultTz is used; convert to UTC for storage
                $datetime = $datetime->setTimezone(new \DateTimeZone('UTC'));

                return ltrim($operator.' '.$datetime->format('Y-m-d H:i:s'));
            }
        }

        // Fallback: let PHP try
        try {
            $datetime = new \DateTimeImmutable($date, $defaultTz);

            if (!$hasTime) {
                $datetime = $datetime->setTime(0, 0, 0);
            }

            $datetime = $datetime->setTimezone(new \DateTimeZone('UTC'));

            return ltrim($operator.' '.$datetime->format('Y-m-d H:i:s'));
        } catch (\Exception) {
            // Give up: return original so Db::parseParam can still handle known operator strings
            return trim(($operator ? $operator.' ' : '').$date);
        }
    }

    private function extractDateAsFormattedString(mixed $date): array|string
    {
        // normalize recursively and preserve operator tokens
        if (\is_array($date)) {
            $normalized = [];

            foreach ($date as $key => $value) {
                // Preserve common logical tokens as-is
                if (\is_string($value) && \in_array(strtolower(trim($value)), ['and', 'or', 'not'], true)) {
                    $normalized[$key] = $value;

                    continue;
                }

                // Recurse for nested arrays or format scalars
                $normalized[$key] = $this->extractDateAsFormattedString($value);
            }

            return $normalized;
        }

        // Carbon -> 'Y-m-d H:i:s'
        if ($date instanceof Carbon) {
            $date = $date->toDateTimeString();
        }

        // DateTime -> 'Y-m-d H:i:s'
        if ($date instanceof \DateTimeInterface) {
            $date = $date->format('Y-m-d H:i:s');
        }

        // Unix timestamp (int)
        if (\is_int($date)) {
            // Use date() or gmdate() depending on your storage conventions
            return date('Y-m-d H:i:s', $date);
        }

        // Strings (including operator strings like '>= 2024-09-01 00:00:00')
        if (\is_string($date)) {
            return $this->normalizeStringDate($date);
        }

        // explicit to help debugging
        throw new \InvalidArgumentException(\sprintf(
            'Invalid date param type: %s',
            \is_object($date) ? $date::class : \gettype($date)
        ));
    }

    /**
     * Picks out the single events from the given $foundIds list
     * Adds them all to event cache.
     */
    private function cacheSingleEvents(array $foundIds): void
    {
        if (!\is_array($this->siteId)) {
            $this->siteId = [$this->siteId];
        }

        $singleEventMetadata = $this->getEventService()->getSingleEventMetadata($foundIds, $this->siteId, $this->trashed);

        foreach ($singleEventMetadata as $metadata) {
            $startDate = new Carbon($metadata['startDate'], DateHelper::UTC);
            $this->cacheEvent($metadata['id'], $startDate, $metadata['siteId']);
        }
    }

    /**
     * Picks out the recurring events from $foundIds list
     * Generates their recurrences within the current date range
     * Stores the valid event occurrences in cache.
     */
    private function cacheRecurringEvents(array $foundIds): void
    {
        if (!\is_array($this->siteId)) {
            $this->siteId = [$this->siteId];
        }

        $recurringEventMetadata = $this->getEventService()->getRecurringEventMetadata($foundIds, $this->siteId, $this->trashed);

        if (Calendar::getInstance()->isLite()) {
            $this->loadOccurrences = false;
        }

        $loadOccurrences = $this->loadOccurrences;

        if (\is_string($loadOccurrences) && !is_numeric($loadOccurrences) && 'next' === strtolower($loadOccurrences)) {
            $loadOccurrences = 1;
        }

        foreach ($recurringEventMetadata as $metadata) {
            $occurrencesLoaded = 0;

            $eventId = $metadata['id'];
            $siteId = $metadata['siteId'];
            $startDate = $metadata['startDate'];
            $endDate = $metadata['endDate'];
            $startDateCarbon = new Carbon($startDate, DateHelper::UTC);
            $endDateCarbon = new Carbon($endDate, DateHelper::UTC);
            $freq = $metadata['freq'];

            // If we're not loading occurrences,
            // We must check the first event to see if it matches the given range
            // And add it accordingly
            if (!$loadOccurrences || !(bool) $metadata['allowRepeatingEvents']) {
                $isOutsideStartRange = $this->rangeStart && $startDateCarbon->lt($this->rangeStart);
                $isOutsideEndRange = $this->rangeEnd && $endDateCarbon->gt($this->rangeEnd);

                if ($isOutsideStartRange || $isOutsideEndRange) {
                    continue;
                }

                $this->cacheEvent($eventId, $startDateCarbon, $siteId);

                continue;
            }

            if (RecurrenceHelper::SELECT_DATES === $freq) {
                $paddedRangeStart = $this->getPaddedRangeStart();
                $paddedRangeEnd = $this->getPaddedRangeEnd();

                $selectDates = $this->getSelectDatesService()->getSelectDatesAsCarbonsForEventId(
                    $eventId,
                    $paddedRangeStart,
                    $paddedRangeEnd
                );

                // Adds original event date as an occurrence
                array_unshift($selectDates, new Carbon($metadata['startDate'], DateHelper::UTC));
                $selectDates = DateHelper::getUniqueDates($selectDates);

                foreach ($selectDates as $date) {
                    if (\is_int($loadOccurrences) && $loadOccurrences <= $occurrencesLoaded) {
                        break;
                    }

                    /**
                     * @var Carbon $occurrenceStartDate
                     * @var Carbon $occurrenceEndDate
                     */
                    [$occurrenceStartDate, $occurrenceEndDate] = DateHelper::getRelativeEventDates(
                        $startDateCarbon,
                        $endDateCarbon,
                        $date
                    );

                    $isOutsideStartRange = $this->rangeStart && $occurrenceEndDate->lt($this->rangeStart);
                    $isOutsideEndRange = $this->rangeEnd && $occurrenceStartDate->gt($this->rangeEnd);

                    if ($isOutsideStartRange || $isOutsideEndRange) {
                        continue;
                    }

                    $this->cacheEvent($eventId, $occurrenceStartDate, $siteId);
                    ++$occurrencesLoaded;
                }
            } else {
                $rruleObject = $this->getRRuleFromEventMetadata($metadata);

                if (!$rruleObject) {
                    continue;
                }

                $isInfinite = $rruleObject->isInfinite();
                $paddedRangeStart = $this->getPaddedRangeStart($isInfinite ? $startDate : null);
                $paddedRangeEnd = $this->getPaddedRangeEnd(
                    $isInfinite ? $startDate : null,
                    $isInfinite ? $freq : null
                );

                if ($paddedRangeStart) {
                    $paddedRangeStart->setTime(0, 0, 0);
                }

                if ($paddedRangeEnd) {
                    $paddedRangeEnd->setTime(23, 59, 59);
                }

                $occurrences = $rruleObject->getOccurrencesBetween($paddedRangeStart, $paddedRangeEnd);
                $exceptions = $this->getExceptionService()->getExceptionDatesForEventId($eventId);

                /** @var \DateTime $occurrence */
                foreach ($occurrences as $occurrence) {
                    if (\is_int($loadOccurrences) && $loadOccurrences <= $occurrencesLoaded) {
                        break;
                    }

                    if (\in_array($occurrence->format('Y-m-d'), $exceptions, true)) {
                        continue;
                    }

                    /**
                     * @var Carbon $occurrenceStartDate
                     * @var Carbon $occurrenceEndDate
                     */
                    [$occurrenceStartDate, $occurrenceEndDate] = DateHelper::getRelativeEventDates(
                        $startDateCarbon,
                        $endDateCarbon,
                        $occurrence
                    );

                    $isOutsideStartRange = $this->rangeStart && $occurrenceEndDate->lt($this->rangeStart);
                    $isOutsideEndRange = $this->rangeEnd && $occurrenceStartDate->gt($this->rangeEnd);

                    if ($isOutsideStartRange || $isOutsideEndRange) {
                        continue;
                    }

                    $this->cacheEvent($eventId, $occurrenceStartDate, $siteId);
                    ++$occurrencesLoaded;
                }
            }
        }
    }

    private function getPaddedRangeStart(Carbon|\DateTime|string|null $relativeDate = null): Carbon|\DateTime|string|null
    {
        $paddedRangeStart = null;
        if ($this->rangeStart) {
            $paddedRangeStart = $this->rangeStart->copy()->subWeek();
        } elseif ($relativeDate) {
            $paddedRangeStart = new Carbon($relativeDate, DateHelper::UTC);
        }

        return $paddedRangeStart;
    }

    private function getPaddedRangeEnd(Carbon|\DateTime|string|null $relativeDate = null, ?string $recurrenceFrequency = null): Carbon|\DateTime|string|null
    {
        if ($this->rangeEnd) {
            return $this->rangeEnd->copy()->addWeek();
        }

        $paddedRangeEnd = null;
        if ($recurrenceFrequency) {
            $paddedRangeEnd = $this->parseCarbon($relativeDate) ?? new Carbon(DateHelper::UTC);

            /*
             * Recurring events are only checked from start date + 6 months,
             * so if the search range start is later than the event's start date,
             * use the search range start as the starting point.
             * Example: Event started in 25th October 2025, Calendar looks 6 months from October 2025, so up to 25th April 2026.
             * Now it says "the search starts in April 2026, so look 6 months from there, up to 25th October 2026.
             * This allows all recurring events to be included as we have an infinite end date.
             */
            if ($this->rangeStart && $this->rangeStart->gt($paddedRangeEnd)) {
                $paddedRangeEnd = $this->rangeStart->copy();
            }

            switch ($recurrenceFrequency) {
                case RecurrenceHelper::DAILY:
                    $paddedRangeEnd->addMonth();

                    break;

                case RecurrenceHelper::WEEKLY:
                    $paddedRangeEnd->addMonths(6);

                    break;

                default:
                    $paddedRangeEnd->addYear();

                    break;
            }
        }

        return $paddedRangeEnd;
    }

    private function getRRuleFromEventMetadata(array $eventMetadata): ?RRule
    {
        $startDate = $eventMetadata['startDate'];
        $freq = $eventMetadata['freq'];
        $count = $eventMetadata['count'];
        $interval = $eventMetadata['interval'];
        $byDay = $eventMetadata['byDay'];
        $byMonthDay = $eventMetadata['byMonthDay'];
        $byMonth = $eventMetadata['byMonth'];
        $byYearDay = $eventMetadata['byYearDay'];
        $until = $eventMetadata['until'];

        $startDate = new Carbon($startDate, DateHelper::UTC);
        if ($until) {
            $until = new Carbon($until, DateHelper::UTC);
        }

        try {
            return new RRule(
                [
                    'FREQ' => $freq,
                    'INTERVAL' => $interval,
                    'DTSTART' => $startDate,
                    'UNTIL' => $until,
                    'COUNT' => $count,
                    'BYDAY' => $byDay,
                    'BYMONTHDAY' => $byMonthDay,
                    'BYMONTH' => $byMonth,
                    'BYYEARDAY' => $byYearDay,
                ]
            );
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Adds event ID and occurrence date to the cache.
     */
    private function cacheEvent(int $eventId, Carbon $date, int $siteId): void
    {
        $this->eventCache[] = [$date, $eventId, $siteId];
    }

    /**
     * Takes events from cache and stores the respective Event object in the list.
     */
    private function cacheToStorage(bool $orderByNeedsEventData, ?Connection $db = null): void
    {
        $limit = $this->limit;
        $offset = $this->offset;
        $indexBy = $this->indexBy;
        $this->limit = null;
        $this->offset = null;
        $this->indexBy = null;

        // Introducing a hotfix for when Craft tries to get the count of rows
        $firstColumn = reset($this->select);
        if ($firstColumn) {
            $isExpression = $firstColumn instanceof Expression && '1' === $firstColumn->expression;
            if ($isExpression) {
                $this->select('elements.[[id]]');
            }
        }

        try {
            $events = parent::all($db);
        } finally {
            $this->limit = $limit;
            $this->offset = $offset;
            $this->indexBy = $indexBy;
        }

        $eventsById = [];
        foreach ($events as $event) {
            if (\is_array($event)) {
                $event = new Event($event);
            }

            $eventsById[$event['id'].'_'.$event['siteId']] = $event;
        }

        $this->prepareEventCacheForStorage($eventsById, $orderByNeedsEventData);

        /**
         * Store each remaining date in the event date cache as an Event.
         *
         * @var Carbon $date
         * @var int    $eventId
         */
        foreach ($this->eventCache as [$date, $eventId, $siteId]) {
            if (!isset($eventsById[$eventId.'_'.$siteId])) {
                continue;
            }

            $this->storeEventOnDate($eventsById[$eventId.'_'.$siteId], $date);
        }
    }

    private function prepareEventCacheForStorage(array $eventsById, bool $orderByNeedsEventData): void
    {
        // Craft resolves unique elements to their preferred site. Remove other site
        // variants before counting or paginating, retaining every matching occurrence.
        if ($this->unique) {
            $this->eventCache = array_values(array_filter(
                $this->eventCache,
                static fn (array $occurrence): bool => isset($eventsById[$occurrence[1].'_'.$occurrence[2]])
            ));
        }

        $this->totalCount = \count($this->eventCache);

        if (!$orderByNeedsEventData) {
            $this->cutOffExcess($this->eventCache);
        }
    }

    private function storeEventOnDate(Event $event, Carbon $date): void
    {
        try {
            $this->events[] = $event->cloneForDate($date);
        } catch (CalendarException $e) {
        }
    }

    private function orderDates(array &$dates): void
    {
        $modifier = $this->getSortModifier();

        usort(
            $dates,
            static function (array $arrayA, array $arrayB) use ($modifier) {
                $dateA = $arrayA[0];
                $dateB = $arrayB[0];

                if ($dateA < $dateB) {
                    return -1 * $modifier;
                }

                if ($dateA > $dateB) {
                    return 1 * $modifier;
                }

                return 0;
            }
        );
    }

    private function randomizeDates(array &$dates): void
    {
        shuffle($dates);
    }

    /**
     * Orders events by their start dates.
     *
     * @param Event[] $events
     */
    private function orderEvents(array &$events): void
    {
        $invalidEvents = array_filter($events, static fn ($event) => !$event instanceof Event);
        if (!empty($invalidEvents)) {
            \Craft::warning(
                \sprintf(
                    'Calendar EventQuery: %d invalid event(s) filtered before sorting. Values: %s',
                    \count($invalidEvents),
                    json_encode(array_map(static fn ($event) => \is_object($event) ? $event::class : \gettype($event), $invalidEvents))
                ),
                __METHOD__
            );
        }

        // Remove any null/invalid items so usort callback never receives null or passing it down the line
        $events = array_values(array_filter($events, static fn ($event) => $event instanceof Event));

        if (\is_array($this->orderBy) && \count($this->orderBy) > 1) {
            $this->orderByMultipleCriteria($events);
        } else {
            $this->orderBySingleCriteria($events);
        }
    }

    private function orderBySingleCriteria(array &$events): void
    {
        $modifier = $this->getSortModifier();
        $orderBy = $this->getOrderByField() ?? 'startDate';

        if ('relations.sortOrder' === $orderBy) {
            $orderBy = 'sortOrder';
        }

        if (str_contains($orderBy, '.')) {
            $orderBy = 'startDate';
        }

        $firstEvent = reset($events);
        if (!$firstEvent || !isset($firstEvent->{$orderBy})) {
            return;
        }

        usort(
            $events,
            static function (Event $eventA, Event $eventB) use ($modifier, $orderBy) {
                if ('startDate' !== $orderBy) {
                    if ($modifier > 0) {
                        return $eventA->{$orderBy} <=> $eventB->{$orderBy};
                    }

                    return $eventB->{$orderBy} <=> $eventA->{$orderBy};
                }

                if ($eventA->diffInDays($eventB)) {
                    return $eventA->compareStartDates($eventB) * $modifier;
                }

                $multiDayComparison = $eventA->compareMultiDay($eventB);
                $allDayComparison = $eventA->compareAllDay($eventB);

                // If both are not multi-day
                if (false === $multiDayComparison) {
                    // If both aren't all-day
                    if (false === $allDayComparison) {
                        // Sort by start date
                        return $eventA->compareStartDates($eventB) * $modifier;
                    }

                    // If both are all-day
                    if (true === $allDayComparison) {
                        // Compare the end dates
                        return $eventA->compareEndDates($eventB) * $modifier;
                    }

                    // Otherwise put the all-day event in front
                    return $allDayComparison;
                }

                // If both are multi-day
                if (true === $multiDayComparison) {
                    // Sort by end date - inverse the results
                    return $eventA->compareEndDates($eventB) * -1 * $modifier;
                }

                // Otherwise put the one which is multi-day - first
                return $multiDayComparison;
            }
        );
    }

    private function orderByMultipleCriteria(array &$events): void
    {
        usort(
            $events,
            function (Event $eventA, Event $eventB) {
                foreach ($this->orderBy as $key => $order) {
                    $valueA = $eventA->{$key} ?? null;
                    $valueB = $eventB->{$key} ?? null;

                    $comparison = $valueA <=> $valueB;

                    if (0 === $comparison) {
                        continue;
                    }

                    return \SORT_ASC === $order ? $comparison : -$comparison;
                }

                return 0;
            }
        );
    }

    /**
     * Cuts off the excess events based on ::$limit and ::$offset.
     */
    private function cutOffExcess(array &$array): void
    {
        if ($this->limit >= 0) {
            $offset = $this->offset ?: 0;

            $array = \array_slice($array, $offset, $this->limit);
        }
    }

    private function indexEvents(array &$array): void
    {
        if ($this->indexBy) {
            $index = [];

            foreach ($this->events as $event) {
                if (null === $event) {
                    continue;
                }

                $index[$event->{$this->indexBy}] = $event;
            }

            $array = $index;
        }
    }

    /**
     * Builds a cache of events for easy lookup with indexes.
     */
    private function cacheEvents(): void
    {
        $eventsByMonth = $eventsByWeek = $eventsByDay = $eventsByHour = [];
        foreach ($this->events as $event) {
            if (null === $event) {
                continue;
            }

            $startDate = $event->getStartDate();
            if ($this->rangeStart && $this->rangeStart->gt($startDate)) {
                $startDate = $this->rangeStart;
            }

            $endDate = $event->getEndDate();
            if ($this->rangeEnd && $this->rangeEnd->lt($endDate)) {
                $endDate = $this->rangeEnd;
            }

            $diffInDays = DateHelper::carbonDiffInDays($startDate, $endDate);

            $month = $this->resetMonth($startDate->copy());
            while ($month->lessThanOrEqualTo($endDate)) {
                $this->addEventToCache($eventsByMonth, $month, $event);
                $month->addMonth();
            }

            $week = $this->resetWeek($startDate->copy());
            while ($week->lessThanOrEqualTo($endDate)) {
                $this->addEventToCache($eventsByWeek, $week, $event);
                $week->addWeek();
            }

            $day = $this->resetDay($startDate->copy());
            for ($i = 0; $i <= $diffInDays && $i <= self::MAX_EVENT_LENGTH_DAYS; ++$i) {
                if ($this->overlapThreshold && 0 !== $i && $i === $diffInDays) {
                    if (DateHelper::isDateBeforeOverlap($endDate, $this->overlapThreshold)) {
                        break;
                    }
                }
                $this->addEventToCache($eventsByDay, $day, $event);
                $day->addDay();
                if ($this->noMultiDayGroup) {
                    break;
                }
            }

            if (!$event->isAllDay()) {
                $hour = $startDate
                    ->copy()
                    ->setMinute(0)
                    ->setSecond(0)
                ;

                $this->addEventToCache($eventsByHour, $hour, $event);
                if ($diffInDays && !DateHelper::isDateBeforeOverlap($endDate, $this->overlapThreshold ?? 0)) {
                    $this->addEventToCache($eventsByHour, $endDate, $event);
                }
            }
        }

        foreach ($eventsByDay as $events) {
            $this->orderEvents($events);
        }

        $this->eventsByMonth = $eventsByMonth;
        $this->eventsByWeek = $eventsByWeek;
        $this->eventsByDay = $eventsByDay;
        $this->eventsByHour = $eventsByHour;
    }

    /**
     * Warms up the cache if needed, adds event to it.
     */
    private function addEventToCache(array &$cache, Carbon $date, Event $event): void
    {
        $key = $date->getTimestamp();
        if (!isset($cache[$key])) {
            $cache[$key] = [];
        }

        $cache[$key][] = $event;
    }

    /**
     * Makes a Carbon instance from a given value.
     */
    private function parseCarbon(Carbon|\DateTime|string|null $value = null): ?Carbon
    {
        if (null === $value) {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value;
        }

        if (!$value instanceof \DateTime) {
            $value = new \DateTime($value);
        }

        return Carbon::createFromFormat(
            'Y-m-d H:i:s',
            $value->format('Y-m-d H:i:s'),
            DateHelper::UTC
        );
    }

    /**
     * Checks whether an order parameter has been set
     * If it hasn't - return true, since we sort by start date by default
     * If it has - check if is set to start date.
     */
    private function shouldOrderByStartDate(): bool
    {
        if (\is_array($this->orderBy)) {
            foreach ($this->orderBy as $key => $sortDirection) {
                if (preg_match('/\.?startDate$/', $key)) {
                    return true;
                }
            }
        } else {
            return null === $this->orderBy || preg_match('/\.?startDate$/', $this->orderBy);
        }

        return false;
    }

    /**
     * Checks whether an order parameter has been set
     * If it hasn't - return false, since we sort by start date by default
     * If it has - check if is set to end date.
     */
    private function shouldOrderByEndDate(): bool
    {
        if (\is_array($this->orderBy)) {
            foreach ($this->orderBy as $key => $sortDirection) {
                if (preg_match('/\.?endDate$/', $key)) {
                    return true;
                }
            }
        } else {
            return null === $this->orderBy || preg_match('/\.?endDate$/', $this->orderBy);
        }

        return false;
    }

    /**
     * Checks whether the events should be randomized.
     */
    private function shouldRandomize(): bool
    {
        if (\is_array($this->orderBy)) {
            return \array_key_exists('RAND()', $this->orderBy);
        }

        return null !== $this->orderBy && 'RAND()' === $this->orderBy;
    }

    /**
     * Returns 1 for ASC and -1 for DESC
     * Based on ::$sort.
     */
    private function getSortModifier(): int
    {
        if (\is_array($this->orderBy) && \count($this->orderBy)) {
            $sortDirection = reset($this->orderBy);

            if (is_numeric($sortDirection)) {
                return \SORT_DESC === $sortDirection ? -1 : 1;
            }

            return 'desc' === strtolower($sortDirection) ? -1 : 1;
        }

        return 1;
    }

    /**
     * Returns the first order by field.
     */
    private function getOrderByField(): array|string|null
    {
        if (\is_array($this->orderBy) && \count($this->orderBy)) {
            $keys = array_keys($this->orderBy);

            return reset($keys);
        }

        return $this->orderBy;
    }

    private function extractDateFromCacheKey(int $key): Carbon
    {
        preg_match('/^(\d{4})(\d{2})(\d{2})?$/', $key, $matches);

        $year = $matches[1] ?? null;
        $month = $matches[2] ?? null;
        $day = $matches[3] ?? 1;

        return Carbon::createFromDate($year, $month, $day, DateHelper::UTC);
    }

    /**
     * @param class-string<DurationInterface> $extractableClass
     *
     * @return DurationInterface[]
     */
    private function extractGroupedEvents(string $extractableClass, string $targetTimeframe): array
    {
        $initialGrouping = $this->noMultiDayGroup;
        $this->noMultiDayGroup = true;
        $this->all();
        $this->noMultiDayGroup = $initialGrouping;

        $grouped = [];
        $groupedEvents = $this->{'eventsBy'.$targetTimeframe};
        if ($groupedEvents) {
            foreach ($groupedEvents as $timestamp => $events) {
                $date = Carbon::createFromTimestampUTC($timestamp);
                $grouped[] = new $extractableClass($date, $events);
            }
        }

        return $grouped;
    }

    private function extractSpecificDurationEvents(Carbon $date, string $targetTimeframe): array
    {
        $this->all();

        return $this->{'eventsBy'.$targetTimeframe}[$date->getTimestamp()] ?? [];
    }

    private function resetMonth(Carbon $date): Carbon
    {
        return $date->setDay(1)->setTime(0, 0);
    }

    private function resetWeek(Carbon $date): Carbon
    {
        return $date->startOfWeek($this->firstDay)->setTime(0, 0);
    }

    private function resetDay(Carbon $date): Carbon
    {
        return $date->setTime(0, 0);
    }

    private function getEventService(): EventsService
    {
        return Calendar::getInstance()->events;
    }

    private function getSelectDatesService(): SelectDatesService
    {
        return Calendar::getInstance()->selectDates;
    }

    private function getExceptionService(): ExceptionsService
    {
        return Calendar::getInstance()->exceptions;
    }

    private function getConfigStateHash(): string
    {
        $data = [
            'elementType' => $this->elementType,
            'id' => $this->id,
            'status' => $this->status,
            'archived' => $this->archived,
            'postDate' => $this->postDate,
            'dateCreated' => $this->dateCreated,
            'dateUpdated' => $this->dateUpdated,
            'siteId' => $this->siteId,
            'unique' => $this->unique,
            'preferSites' => $this->preferSites,
            'title' => $this->title,
            'slug' => $this->slug,
            'uri' => $this->uri,
            'search' => $this->search,
            'orderBy' => $this->orderBy,
            'limit' => $this->limit,
            'offset' => $this->offset,
            'indexBy' => $this->indexBy,
        ];

        return sha1(json_encode($data));
    }

    private function isElementIndexRequest(): bool
    {
        if (\Craft::$app->request->isConsoleRequest) {
            return false;
        }

        $context = \Craft::$app->request->post('context');

        return \in_array($context, ['index', 'modal'], true);
    }

    private function shouldBypassCachedQuery(): bool
    {
        if ($this->getEventService()->getIsSavingEvent()) {
            return true;
        }

        if (\Craft::$app->request->isConsoleRequest) {
            return false;
        }

        $action = \Craft::$app->request->post('action');

        return \in_array($action, ['elements/save', 'elements/apply-draft', 'calendar/events/save-event'], true);
    }

    /**
     * Checks whether the requested order relies on event field values rather than just dates (e.g. a custom field like "isToday").
     *
     * Random/shuffle selection doesn't need this, since it doesn't rank events by any field value in the first place.
     */
    private function orderByNeedsEventData(): bool
    {
        if ($this->shouldRandomize() || $this->shuffle) {
            return false;
        }

        if (\is_array($this->orderBy)) {
            foreach (array_keys($this->orderBy) as $key) {
                if (!preg_match('/\.?(startDate|endDate)$/', $key)) {
                    return true;
                }
            }

            return false;
        }

        if (null === $this->orderBy || 'RAND()' === $this->orderBy) {
            return false;
        }

        return !preg_match('/\.?(startDate|endDate)$/', $this->orderBy);
    }
}
