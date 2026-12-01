<?php

namespace Solspace\Calendar\Elements\Db;

use Carbon\Carbon;
use craft\db\Query;
use craft\db\Table;
use craft\elements\db\ElementQuery;
use craft\helpers\Db;
use Solspace\Calendar\Bundles\Occurrences\OccurrenceMaterializer;
use Solspace\Calendar\Bundles\Occurrences\RecurrenceId;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Duration\DurationInterface;
use Solspace\Calendar\Library\Exceptions\DateFormatException;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Library\Helpers\PermissionHelper;
use Solspace\Calendar\Records\CalendarRecord;
use Solspace\Calendar\Records\OccurrenceRecord;
use Solspace\Calendar\Records\OccurrenceWindowRecord;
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
    public mixed $expiryDate = null;

    private ?array $calendarId = null;
    private ?array $calendarUid = null;
    private ?array $calendar = null;
    private ?array $seriesId = null;

    private array|int|string|null $authorId = null;

    private \DateTime|string|null $postDate = null;
    private \DateTime|string|null $startDate = null;
    private \DateTime|string|null $endDate = null;

    private \DateTime|string|null $startsBefore = null;
    private \DateTime|string|null $startsBeforeOrAt = null;
    private \DateTime|string|null $startsAfter = null;
    private \DateTime|string|null $startsAfterOrAt = null;

    private \DateTime|string|null $endsAfter = null;
    private \DateTime|string|null $endsAfterOrAt = null;
    private \DateTime|string|null $endsBefore = null;
    private \DateTime|string|null $endsBeforeOrAt = null;

    private \DateTime|string|null $until = null;
    private ?Carbon $rangeStart = null;
    private ?Carbon $rangeEnd = null;
    private array|string|null $timezone = null;

    private ?bool $allDay = null;

    private bool $allowedCalendarsOnly = false;

    private ?int $overlapThreshold = null;

    private ?int $firstDay = null;
    private ?bool $noMultiDayGroup = null;

    private bool $joinedTables = false;

    public function __construct(string $elementType, array $config = [])
    {
        $this->status = Event::STATUS_LIVE;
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

    /**
     * Narrows the results to the events of a series: the parts a split event became.
     */
    public function setSeriesId(array|int|string|null $value = null): self
    {
        if (null !== $value && !\is_array($value)) {
            $value = [$value];
        }

        $this->seriesId = $value;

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

    public function setPostDate(mixed $value = null): self
    {
        $this->postDate = $value;

        return $this;
    }

    public function expiryDate(mixed $value): static
    {
        $this->expiryDate = $value;

        return $this;
    }

    public function setExpiryDate(mixed $value = null): self
    {
        return $this->expiryDate($value);
    }

    public function setStartDate(mixed $value = null): self
    {
        $this->startDate = $this->parseCarbon($value);

        return $this;
    }

    public function setEndDate(mixed $value = null): self
    {
        $this->endDate = $this->parseCarbon($value);

        return $this;
    }

    public function setStartsBefore(mixed $startsBefore): self
    {
        $this->startsBefore = $this->parseCarbon($startsBefore);

        return $this;
    }

    public function setStartsBeforeOrAt(mixed $startsBeforeOrAt): self
    {
        $this->startsBeforeOrAt = $this->parseCarbon($startsBeforeOrAt);

        return $this;
    }

    public function setStartsAfter(mixed $startsAfter): self
    {
        $this->startsAfter = $this->parseCarbon($startsAfter);

        return $this;
    }

    public function setStartsAfterOrAt(mixed $startsAfterOrAt): self
    {
        $this->startsAfterOrAt = $this->parseCarbon($startsAfterOrAt);

        return $this;
    }

    public function setEndsAfter(mixed $endsAfter): self
    {
        $this->endsAfter = $this->parseCarbon($endsAfter);

        return $this;
    }

    public function setEndsAfterOrAt(mixed $endsAfterOrAt): self
    {
        $this->endsAfterOrAt = $this->parseCarbon($endsAfterOrAt);

        return $this;
    }

    public function setEndsBefore(mixed $endsBefore): self
    {
        $this->endsBefore = $this->parseCarbon($endsBefore);

        return $this;
    }

    public function setEndsBeforeOrAt(mixed $endsBeforeOrAt): self
    {
        $this->endsBeforeOrAt = $this->parseCarbon($endsBeforeOrAt);

        return $this;
    }

    public function setAllDay(?bool $value): self
    {
        $this->allDay = $value;

        return $this;
    }

    public function setUntil(mixed $value = null): self
    {
        $this->until = $this->parseCarbon($value);

        return $this;
    }

    public function setAllowedCalendarsOnly(bool $value): self
    {
        $this->allowedCalendarsOnly = $value;

        return $this;
    }

    public function setTimezone(array|string|null $value = null): self
    {
        if (null !== $value && !\is_array($value)) {
            $value = [$value];
        }

        $this->timezone = $value;

        return $this;
    }

    /**
     * @deprecated Since Calendar 6. Query occurrences directly to expand a schedule.
     */
    public function setLoadOccurrences(mixed $value = null): self
    {
        return $this;
    }

    public function setRangeStart(mixed $rangeStart = null): self
    {
        $date = $this->parseCarbon($rangeStart);
        $this->rangeStart = $date ? DateHelper::parseFloatingCarbon($date) : null;

        return $this;
    }

    public function setRangeEnd(mixed $rangeEnd = null): self
    {
        $date = $this->parseCarbon($rangeEnd);
        $this->rangeEnd = $date ? DateHelper::parseFloatingCarbon($date) : null;
        if ('000000' === $this->rangeEnd?->format('His')) {
            $this->rangeEnd->endOfDay();
        }

        return $this;
    }

    public function setOverlapThreshold(?int $overlapThreshold = null): self
    {
        $this->overlapThreshold = $overlapThreshold;

        return $this;
    }

    protected function statusCondition(string $status): mixed
    {
        if (!\in_array($status, [Event::STATUS_LIVE, Event::STATUS_ENABLED, Event::STATUS_PENDING, Event::STATUS_EXPIRED], true)) {
            return parent::statusCondition($status);
        }

        // Match Craft entry queries: publication conditions change once per minute.
        $now = new \DateTime();
        $now->setTime((int) $now->format('H'), (int) $now->format('i'), 59);
        $currentTimeDb = Db::prepareDateForDb($now);
        $enabled = ['elements.enabled' => true, 'elements_sites.enabled' => true];

        return match ($status) {
            // Keep the existing `enabled` query parameter as an alias for published events.
            Event::STATUS_LIVE, Event::STATUS_ENABLED => [
                'and',
                $enabled,
                ['<=', 'calendar_events.postDate', $currentTimeDb],
                ['or', ['calendar_events.expiryDate' => null], ['>', 'calendar_events.expiryDate', $currentTimeDb]],
            ],
            Event::STATUS_PENDING => ['and', $enabled, ['>', 'calendar_events.postDate', $currentTimeDb]],
            Event::STATUS_EXPIRED => [
                'and',
                $enabled,
                ['not', ['calendar_events.expiryDate' => null]],
                ['<=', 'calendar_events.expiryDate', $currentTimeDb],
            ],
        };
    }

    protected function beforePrepare(): bool
    {
        $eventsTable = Event::TABLE;
        $eventsAlias = 'calendar_events';
        $calendar = CalendarRecord::TABLE;
        $users = Table::USERS;

        $this->joinElementTable($eventsTable);
        if (!$this->joinedTables) {
            $this->join('INNER JOIN', $calendar, "{$calendar}.[[id]] = [[{$eventsAlias}.calendarId]]");
            $this->join('LEFT JOIN', $users, "{$users}.[[id]] = [[{$eventsAlias}.authorId]]");

            $this->joinedTables = true;
        }

        $this->query->select([
            "[[{$eventsAlias}.calendarId]]",
            "[[{$eventsAlias}.seriesId]]",
            "[[{$eventsAlias}.authorId]]",
            "[[{$eventsAlias}.startDate]]",
            "[[{$eventsAlias}.endDate]]",
            "[[{$eventsAlias}.until]]",
            "[[{$eventsAlias}.timezone]]",
            "[[{$eventsAlias}.allDay]]",
            "[[{$eventsAlias}.rrule]]",
            "[[{$eventsAlias}.repeatType]]",
            "[[{$eventsAlias}.repeatEndType]]",
            "[[{$eventsAlias}.postDate]]",
            "[[{$eventsAlias}.expiryDate]]",
            "[[{$eventsAlias}.dateCreated]]",
            "[[{$eventsAlias}.dateUpdated]]",
            $users.'.[[username]]',
            $calendar.'.[[name]]',
        ]);

        if ($this->calendarId) {
            if (\is_array($this->calendarId)) {
                $firstCalendar = reset($this->calendarId);
                $isWildcard = '*' === $firstCalendar;
            } else {
                $isWildcard = '*' === $this->calendarId;
            }

            if (!$isWildcard) {
                $this->subQuery->andWhere(Db::parseParam("[[{$eventsAlias}.calendarId]]", $this->calendarId));
            }
        }

        if ($this->calendarUid) {
            $this->subQuery->andWhere(Db::parseParam($calendar.'.[[uid]]', $this->calendarUid));
        }

        if ($this->calendar) {
            $this->subQuery->andWhere(Db::parseParam($calendar.'.[[handle]]', $this->calendar));
        }

        if ($this->seriesId) {
            $this->subQuery->andWhere(Db::parseParam("[[{$eventsAlias}.seriesId]]", $this->seriesId));
        }

        if ($this->authorId) {
            $this->subQuery->andWhere(Db::parseParam("[[{$eventsAlias}.authorId]]", $this->authorId));
        }

        if ($this->dateCreated) {
            $value = $this->dateCreated;
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.dateCreated]]",
                    \is_array($value) ? $value : $this->extractDateAsFormattedString($value)
                )
            );
        }

        if ($this->dateUpdated) {
            $value = $this->dateUpdated;
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.dateUpdated]]",
                    \is_array($value) ? $value : $this->extractDateAsFormattedString($value)
                )
            );
        }

        if ($this->postDate) {
            $value = $this->postDate;
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.postDate]]",
                    \is_array($value) ? $value : $this->extractDateAsFormattedString($value)
                )
            );
        }

        if (null !== $this->expiryDate) {
            $this->subQuery->andWhere(Db::parseDateParam("[[{$eventsAlias}.expiryDate]]", $this->expiryDate));
        }

        if ($this->startDate) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.startDate]]",
                    $this->extractDateAsFormattedString($this->startDate)
                )
            );
        }

        if ($this->startsBefore) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.startDate]]",
                    $this->extractDateAsFormattedString($this->startsBefore),
                    '<'
                )
            );
        }

        if ($this->startsBeforeOrAt) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.startDate]]",
                    $this->extractDateAsFormattedString($this->startsBeforeOrAt),
                    '<='
                )
            );
        }

        if ($this->startsAfter) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.startDate]]",
                    $this->extractDateAsFormattedString($this->startsAfter),
                    '>'
                )
            );
        }

        if ($this->startsAfterOrAt) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.startDate]]",
                    $this->extractDateAsFormattedString($this->startsAfterOrAt),
                    '>='
                )
            );
        }

        if ($this->endsAfter) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.endDate]]",
                    $this->extractDateAsFormattedString($this->endsAfter),
                    '>'
                )
            );
        }

        if ($this->endsAfterOrAt) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.endDate]]",
                    $this->extractDateAsFormattedString($this->endsAfterOrAt),
                    '>='
                )
            );
        }

        if ($this->endsBefore) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.endDate]]",
                    $this->extractDateAsFormattedString($this->endsBefore),
                    '<'
                )
            );
        }

        if ($this->endsBeforeOrAt) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.endDate]]",
                    $this->extractDateAsFormattedString($this->endsBeforeOrAt),
                    '<='
                )
            );
        }

        if ($this->endDate) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.endDate]]",
                    $this->extractDateAsFormattedString($this->endDate)
                )
            );
        }

        if (null !== $this->allDay) {
            $this->subQuery->andWhere(["[[{$eventsAlias}.allDay]]" => $this->allDay]);
        }

        if ($this->until) {
            $this->subQuery->andWhere(
                Db::parseParam(
                    "[[{$eventsAlias}.until]]",
                    $this->extractDateAsFormattedString($this->until)
                )
            );
        }

        if ($this->timezone) {
            $this->subQuery->andWhere(Db::parseParam("[[{$eventsAlias}.timezone]]", $this->timezone));
        }

        if ($this->rangeStart || $this->rangeEnd) {
            $this->applyOccurrenceRange();
        }

        if ($this->allowedCalendarsOnly || (!\Craft::$app->getRequest()->getIsConsoleRequest() && \Craft::$app->getRequest()->getIsCpRequest())) {
            $isAdmin = PermissionHelper::isAdmin();
            $canAccessAll = PermissionHelper::checkPermission(Calendar::PERMISSION_EVENTS_READ)
                || PermissionHelper::checkPermission(Calendar::PERMISSION_EVENTS_FOR_ALL);

            if (!$isAdmin && !$canAccessAll) {
                $readUids = PermissionHelper::getNestedPermissionIds(Calendar::PERMISSION_EVENTS_READ_INDIVIDUAL);
                $manageUids = PermissionHelper::getNestedPermissionIds(Calendar::PERMISSION_EVENTS_FOR);
                $allowedUids = array_values(array_unique(array_merge(
                    \is_array($readUids) ? $readUids : [],
                    \is_array($manageUids) ? $manageUids : []
                )));
                $this->subQuery->andWhere(Db::parseParam($calendar.'.[[uid]]', $allowedUids));
            }
        }

        return parent::beforePrepare();
    }

    private function applyOccurrenceRange(): void
    {
        if ($this->rangeStart && $this->rangeEnd && $this->rangeStart > $this->rangeEnd) {
            $this->subQuery->andWhere('0=1');

            return;
        }

        $occurrences = (new Query())
            ->select(new Expression('1'))
            ->from(OccurrenceRecord::TABLE)
            ->where('[[eventId]] = [[calendar_events.id]]')
            ->andWhere(['cancelled' => false])
            ->andFilterWhere(['>=', 'endDate', $this->rangeStart?->format(RecurrenceId::FORMAT)])
            ->andFilterWhere(['<=', 'startDate', $this->rangeEnd?->format(RecurrenceId::FORMAT)])
        ;

        $materializer = new OccurrenceMaterializer();
        $max = $materializer->getMaxGeneratedThrough();
        $through = $this->rangeEnd ? min($this->rangeEnd, $max) : $max;
        if (!$this->rangeStart || $this->rangeStart <= $through) {
            $windows = (new Query())
                ->select(new Expression('1'))
                ->from(OccurrenceWindowRecord::TABLE)
                ->where('[[eventId]] = [[calendar_events.id]]')
                ->andWhere(['<', 'generatedThrough', $through->format(RecurrenceId::FORMAT)])
            ;

            // Extend only schedules in scope with no matching occurrence yet, before applying pagination.
            $candidates = (clone $this)
                ->setRangeStart()
                ->setRangeEnd()
                ->limit(null)
                ->offset(null)
                ->orderBy([])
                ->select(['**' => '**'])
                ->indexBy(null)
                ->asArray(false)
                ->with([])
                ->andWhere(['exists', $windows])
                ->andWhere(['not exists', $occurrences])
            ;
            foreach ($candidates->each() as $event) {
                $materializer->extend($event, $through);
            }
        }

        $this->subQuery->andWhere(['exists', $occurrences]);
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
     * Makes a Carbon instance from a given value.
     */
    private function parseCarbon(mixed $value = null): ?Carbon
    {
        if (null === $value || '' === $value) {
            return null;
        }

        try {
            if ($value instanceof \DateTimeInterface) {
                return new Carbon($value->format('Y-m-d H:i:s'), DateHelper::UTC);
            }

            if (\is_numeric($value)) {
                return Carbon::createFromTimestampUTC((int) $value);
            }

            return new Carbon((string) $value, DateHelper::UTC);
        } catch (\Exception) {
            throw new DateFormatException(
                \sprintf(
                    'Invalid date param type: %s',
                    \is_object($value) ? $value::class : \gettype($value)
                )
            );
        }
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
}
