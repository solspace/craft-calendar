<?php

namespace Solspace\Calendar\Bundles\Mcp;

use craft\elements\User;
use craft\errors\InvalidElementException;
use craft\mcp\attributes\RequiresPermission;
use craft\mcp\schema\CustomFieldSchema;
use craft\mcp\serializers\ElementSerializer;
use craft\models\Site;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Solspace\Calendar\Bundles\Occurrences\OccurrenceProvider;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Db\EventQuery;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Elements\OccurrenceOverride;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Models\OccurrenceModel;

final class EventTools
{
    public const FIELD_VALUES_SCHEMA = ['type' => 'object', 'additionalProperties' => true];
    private const LOCAL_DATE_TIME = 'Y-m-d\TH:i:s';
    private const FREQUENCIES = [Event::REPEAT_DAILY, Event::REPEAT_WEEKLY, Event::REPEAT_MONTHLY, Event::REPEAT_YEARLY];

    /** @param string $calendar Event calendar handle from calendar.calendars.list. */
    #[McpTool(name: 'calendar.events.list', description: 'List event records in a calendar, including disabled events. Use calendar.occurrences.list for individual dates.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function events(
        string $site,
        string $calendar,
        #[Schema(minimum: 1, maximum: Input::MAX_PAGE_SIZE)]
        int $limit = 25,
        #[Schema(minimum: 0)]
        int $offset = 0,
    ): array {
        $user = Access::user();
        $site = Access::site($user, $site);
        $calendar = Access::calendar($user, $site, $calendar);
        Input::validatePage($limit, $offset);

        $results = self::query($user, $site, $calendar)
            ->orderBy(['calendar_events.startDate' => \SORT_ASC, 'elements.id' => \SORT_ASC])
            ->offset($offset)
            ->limit($limit + 1)
            ->all()
        ;
        [$events, $nextOffset] = Input::page($limit, $offset, $results);

        return ['events' => array_map(self::describe(...), $events), 'nextOffset' => $nextOffset];
    }

    #[McpTool(name: 'calendar.events.get', description: 'Read an event’s title, status, dates, and recurrence rule.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function event(
        string $site,
        string $calendar,
        int $eventId,
        #[Schema(maxItems: 100, items: ['type' => 'string'])]
        array $fieldHandles = [],
    ): array {
        $user = Access::user();
        $site = Access::site($user, $site);
        $calendar = Access::calendar($user, $site, $calendar);

        $event = self::find($user, $site, $calendar, $eventId);
        $details = self::describe($event);
        if ($fieldHandles) {
            $serializer = \Craft::$app->get('mcp')->getCapabilityContainer()->get(ElementSerializer::class);
            $details['fields'] = $serializer->serialize($event, [], fields: $fieldHandles);
        }

        return ['event' => $details];
    }

    #[McpTool(name: 'calendar.events.field-schema', description: 'Discover writable event custom fields and required values for a new or existing event.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function fieldSchema(string $site, string $calendar, ?int $eventId = null): array
    {
        $user = Access::user();
        $site = Access::site($user, $site);
        $calendar = Access::calendar($user, $site, $calendar);
        $event = null === $eventId ? self::newEvent($user, $site, $calendar, false) : self::find($user, $site, $calendar, $eventId);
        self::requireSave($event, $user, $calendar);

        return ['schema' => (new CustomFieldSchema())->forElement($event)];
    }

    /**
     * @param string $from    first day, as YYYY-MM-DD
     * @param string $through last day, inclusive, as YYYY-MM-DD
     */
    #[McpTool(name: 'calendar.occurrences.list', description: 'List individual dates for live events in a calendar, with recurrence and occurrence overrides applied. The date range can span up to 366 days.', annotations: new ToolAnnotations(readOnlyHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function occurrences(
        string $site,
        string $calendar,
        string $from,
        string $through,
        bool $includeCancelled = false,
        #[Schema(minimum: 1, maximum: Input::MAX_PAGE_SIZE)]
        int $limit = 25,
        #[Schema(minimum: 0)]
        int $offset = 0,
    ): array {
        $user = Access::user();
        $site = Access::site($user, $site);
        $calendar = Access::calendar($user, $site, $calendar);
        Input::validatePage($limit, $offset);
        [$start, $end] = Input::days($from, $through);

        /** @var OccurrenceProvider $provider */
        $provider = \Craft::$container->get(OccurrenceProvider::class);
        $query = $provider->createQuery()
            ->setCalendarId($calendar->id)
            ->setSiteId($site->id)
            ->eventQuery(self::query($user, $site, $calendar)->status(Event::STATUS_LIVE))
            ->rangeEnd($end)
            ->startsBefore($end)
            ->endsAfter($start)
            ->cancelled($includeCancelled ? null : false)
            ->orderBy(['startDate' => \SORT_ASC, 'uid' => \SORT_ASC])
            ->offset($offset)
            ->limit($limit + 1)
        ;
        [$occurrences, $nextOffset] = Input::page($limit, $offset, $query->all());

        return ['occurrences' => array_map(static fn (OccurrenceModel $occurrence) => [
            'eventId' => $occurrence->event->id,
            'code' => $occurrence->code,
            'recurrenceId' => $occurrence->recurrenceId->format(self::LOCAL_DATE_TIME),
            'title' => $occurrence->getContent()->getTitle(),
            'start' => $occurrence->startDate->format(self::LOCAL_DATE_TIME),
            'end' => $occurrence->endDate->format(self::LOCAL_DATE_TIME),
            'timezone' => $occurrence->event->timezone,
            'allDay' => $occurrence->allDay,
            'cancelled' => $occurrence->cancelled,
        ], $occurrences), 'nextOffset' => $nextOffset];
    }

    /**
     * @param string      $start       local YYYY-MM-DDTHH:mm[:ss] for timed events, or YYYY-MM-DD for all-day events
     * @param string      $end         local YYYY-MM-DDTHH:mm[:ss] for timed events, or the exclusive YYYY-MM-DD for all-day events
     * @param null|string $timezone    IANA timezone for the given local dates. Defaults to the Craft installation timezone.
     * @param null|string $title       Event title. Omit when the calendar generates titles.
     * @param null|int    $repeatCount Total occurrences, including the first. Omit for a single event or an open-ended recurrence.
     */
    #[McpTool(name: 'calendar.events.create', description: 'Create an event in a calendar. Events are disabled by default. Calendar Pro can create daily, weekly, monthly, or yearly repeats in calendars that allow them.', annotations: new ToolAnnotations(destructiveHint: false))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function create(
        string $site,
        string $calendar,
        string $start,
        string $end,
        ?string $title = null,
        ?string $timezone = null,
        bool $allDay = false,
        bool $enabled = false,
        #[Schema(enum: [null, ...self::FREQUENCIES])]
        ?string $repeat = null,
        #[Schema(minimum: 2, maximum: 100)]
        ?int $repeatCount = null,
        #[Schema(definition: self::FIELD_VALUES_SCHEMA)]
        array $fields = [],
    ): array {
        $user = Access::user();
        $site = Access::site($user, $site);
        $calendar = Access::calendar($user, $site, $calendar);
        $event = self::newEvent($user, $site, $calendar, $enabled);
        self::requireSave($event, $user, $calendar);
        self::setSchedule($event, $start, $end, $timezone ?? \Craft::$app->getTimeZone(), $allDay);

        if (null !== $title || $calendar->hasTitleField) {
            self::setTitle($event, $calendar, $title ?? '');
        }
        if (null !== $repeat || null !== $repeatCount) {
            self::setRepeat($event, $repeat ?? '', $repeatCount);
        }
        self::setFields($event, $fields);

        return self::save($event);
    }

    /**
     * @param null|string $start Local start in the same format as calendar.events.create. Supply both dates to reschedule.
     * @param null|string $end   Local end in the same format as calendar.events.create.
     */
    #[McpTool(name: 'calendar.events.update', description: 'Update an event’s title, global enabled state, or custom fields. Reschedule a one-time event by supplying both dates.', annotations: new ToolAnnotations(idempotentHint: true))]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function update(
        string $site,
        string $calendar,
        int $eventId,
        ?string $title = null,
        ?bool $enabled = null,
        ?string $start = null,
        ?string $end = null,
        #[Schema(definition: self::FIELD_VALUES_SCHEMA)]
        array $fields = [],
    ): array {
        $user = Access::user();
        $site = Access::site($user, $site);
        $calendar = Access::calendar($user, $site, $calendar);
        if (null === $title && null === $enabled && null === $start && null === $end && !$fields) {
            throw new ToolCallException('Provide a title, enabled state, custom fields, or new dates.');
        }

        return Review::lockElement($eventId, static function () use ($user, $site, $calendar, $eventId, $title, $enabled, $start, $end, $fields): array {
            $event = self::find($user, $site, $calendar, $eventId);
            self::requireSave($event, $user, $calendar);

            if (null !== $start || null !== $end) {
                if (null === $start || null === $end) {
                    throw new ToolCallException('Provide both the new start and end.');
                }
                if ($event->rrule || $event->seriesId || OccurrenceOverride::find()->ownerId($event->id)->siteId('*')->status(null)->exists()) {
                    throw new ToolCallException('Use calendar.events.change-schedule or calendar.occurrences.change for an event with a recurrence, series, or occurrence override.');
                }
                self::setSchedule($event, $start, $end, $event->timezone ?: \Craft::$app->getTimeZone(), (bool) $event->allDay);
            }
            if (null !== $title) {
                self::setTitle($event, $calendar, $title);
            }
            if (null !== $enabled) {
                $event->enabled = $enabled;
            }

            self::setFields($event, $fields);

            return self::save($event);
        });
    }

    /**
     * @param string      $repeat        DAILY, WEEKLY, MONTHLY, YEARLY, or NEVER
     * @param null|string $start         Proposed wall time or all-day date. Supply both dates to replace the event’s times.
     * @param null|string $end           proposed wall time or exclusive all-day end date
     * @param null|string $repeatThrough inclusive repeat end date in YYYY-MM-DD format
     */
    #[McpTool(name: 'calendar.events.change-schedule', description: 'Preview replacing an event’s repeat rule and optionally its dates, including the impact on edited occurrences. Apply by repeating the same proposal with its confirmation token.')]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function changeSchedule(
        string $site,
        string $calendar,
        int $eventId,
        string $repeat,
        ?int $repeatCount = null,
        int $repeatInterval = 1,
        ?string $repeatThrough = null,
        ?string $start = null,
        ?string $end = null,
        ?string $confirmationToken = null,
    ): array {
        $user = Access::user();
        $site = Access::site($user, $site);
        $calendar = Access::calendar($user, $site, $calendar);

        return Review::lockElement($eventId, static function () use ($user, $site, $calendar, $eventId, $repeat, $repeatCount, $repeatInterval, $repeatThrough, $start, $end, $confirmationToken): array {
            $event = self::find($user, $site, $calendar, $eventId);
            self::requireSave($event, $user, $calendar);
            $before = self::describe($event);
            if (null !== $start || null !== $end) {
                if (null === $start || null === $end) {
                    throw new ToolCallException('Provide both the new start and end.');
                }
                self::setSchedule($event, $start, $end, $event->timezone ?: \Craft::$app->getTimeZone(), (bool) $event->allDay);
            }
            self::setRepeat($event, $repeat, $repeatCount, $repeatInterval, $repeatThrough);
            if (!$event->validate()) {
                throw new ToolCallException(implode(' ', $event->getFirstErrors()));
            }
            $after = self::describe($event);
            $impact = Calendar::getInstance()->occurrences->previewSchedule($event);
            $intent = [$site->id, $before, $after, $impact];

            return Review::run('schedule', $intent, ['before' => $before, 'after' => $after, 'impact' => $impact], $confirmationToken, static fn () => self::save($event));
        });
    }

    /** @param string $recurrenceId Original occurrence date and time from calendar.occurrences.list. */
    #[McpTool(name: 'calendar.occurrences.change', description: 'Preview moving, cancelling, or uncancelling one occurrence. Apply by repeating the same proposal with its confirmation token.')]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function changeOccurrence(
        string $site,
        string $calendar,
        int $eventId,
        string $recurrenceId,
        #[Schema(enum: ['move', 'cancel', 'uncancel'])]
        string $action,
        ?string $start = null,
        ?string $end = null,
        ?string $confirmationToken = null,
    ): array {
        $user = Access::user();
        $site = Access::site($user, $site);
        $calendar = Access::calendar($user, $site, $calendar);
        $recurrenceId = Input::localDate($recurrenceId, true);
        if (!\in_array($action, ['move', 'cancel', 'uncancel'], true) || ('move' === $action ? null === $start || null === $end : null !== $start || null !== $end)) {
            throw new ToolCallException('Choose move with both new dates, cancel, or uncancel.');
        }

        return Review::lockElement($eventId, static function () use ($user, $site, $calendar, $eventId, $recurrenceId, $action, $start, $end, $confirmationToken): array {
            $event = self::find($user, $site, $calendar, $eventId);
            self::requireSave($event, $user, $calendar);
            $service = Calendar::getInstance()->occurrences;
            if (!$service->hasOccurrence($event, $recurrenceId)) {
                throw new ToolCallException('This date is no longer an occurrence of the event.');
            }
            $override = $service->getOverride($event, $recurrenceId);
            $before = $service->describeOccurrence($event, $recurrenceId, $override);
            $after = $before;
            if ('move' === $action) {
                $candidate = clone $event;
                self::setSchedule($candidate, $start, $end, $event->timezone ?: \Craft::$app->getTimeZone(), $before['allDay']);
                $after['startDate'] = $candidate->startDate;
                $after['endDate'] = $candidate->endDate;
            } else {
                $after['cancelled'] = 'cancel' === $action;
            }
            $original = $recurrenceId->format(self::LOCAL_DATE_TIME);
            $before = self::occurrenceTimes($before);
            $summary = self::occurrenceTimes($after);
            $intent = [$site->id, self::describe($event), $original, $action, $before, $summary];

            return Review::run('occurrence', $intent, ['recurrenceId' => $original, 'before' => $before, 'after' => $summary], $confirmationToken, static function () use ($service, $event, $recurrenceId, $action, $after, $original, $summary): array {
                try {
                    match ($action) {
                        'move' => $service->reschedule($event, $recurrenceId, $after['startDate'], $after['endDate'], $after['allDay']),
                        'cancel' => $service->cancel($event, $recurrenceId),
                        'uncancel' => $service->uncancel($event, $recurrenceId),
                    };
                } catch (InvalidElementException $exception) {
                    throw new ToolCallException($exception->getMessage());
                }

                return ['occurrence' => ['eventId' => $event->id, 'recurrenceId' => $original, ...$summary]];
            });
        });
    }

    /**
     * @param string      $recurrenceId Original occurrence date and time from calendar.occurrences.list.
     * @param null|string $repeat       Replacement frequency. Supply it with both dates to change the later schedule’s times.
     * @param null|string $start        new local start of the later part
     * @param null|string $end          New local end of the later part. All-day end dates are exclusive.
     */
    #[McpTool(name: 'calendar.events.edit-following', description: 'Preview splitting an event at an occurrence to edit its title, fields, or schedule from that date forward. Apply by repeating the proposal with its confirmation token.')]
    #[RequiresPermission('accessCp')]
    #[RequiresPermission('accessPlugin-calendar')]
    public function editFollowing(
        string $site,
        string $calendar,
        int $eventId,
        string $recurrenceId,
        ?string $title = null,
        #[Schema(definition: self::FIELD_VALUES_SCHEMA)]
        array $fields = [],
        #[Schema(enum: [null, Event::REPEAT_NEVER, ...self::FREQUENCIES])]
        ?string $repeat = null,
        ?int $repeatCount = null,
        ?string $start = null,
        ?string $end = null,
        ?string $confirmationToken = null,
    ): array {
        $user = Access::user();
        $site = Access::site($user, $site);
        $calendar = Access::calendar($user, $site, $calendar);
        $recurrenceId = Input::localDate($recurrenceId, true);
        if (null === $repeat && (null !== $start || null !== $end || null !== $repeatCount)
            || (null === $start) !== (null === $end)) {
            throw new ToolCallException('Supply a replacement frequency to change the schedule, and supply both dates when changing times.');
        }
        if (null === $title && !$fields && null === $repeat) {
            throw new ToolCallException('Provide a title, custom fields, or repeat rule for this and following occurrences.');
        }

        return Review::lockElement($eventId, static function () use ($user, $site, $calendar, $eventId, $recurrenceId, $title, $fields, $repeat, $repeatCount, $start, $end, $confirmationToken): array {
            $event = self::find($user, $site, $calendar, $eventId);
            self::requireSave($event, $user, $calendar);
            $plugin = Calendar::getInstance();
            if (!$plugin->isPro() || !$event->rrule || !$plugin->occurrences->hasOccurrence($event, $recurrenceId)) {
                throw new ToolCallException('Choose a current occurrence of a repeating Calendar Pro event.');
            }
            $change = static function (Event $part) use ($calendar, $title, $fields, $repeat, $repeatCount, $start, $end): void {
                if (null !== $title) {
                    self::setTitle($part, $calendar, $title);
                }
                if (null !== $start && null !== $end) {
                    self::setSchedule($part, $start, $end, $part->timezone ?: \Craft::$app->getTimeZone(), (bool) $part->allDay);
                }
                if (null !== $repeat) {
                    self::setRepeat($part, $repeat, $repeatCount);
                }
                self::setFields($part, $fields);
            };
            $later = $plugin->series->previewFollowing($event, $recurrenceId);
            $change($later);
            $after = self::describe($later);
            $boundary = $recurrenceId->format(self::LOCAL_DATE_TIME);
            $intent = [$site->id, $event->dateUpdated?->format(\DATE_ATOM), self::describe($event), $boundary, $after, $fields];

            return Review::run('following', $intent, ['eventId' => $eventId, 'fromRecurrenceId' => $boundary, 'following' => $after, 'fieldHandles' => array_keys($fields)], $confirmationToken, static function () use ($plugin, $event, $recurrenceId, $change): array {
                try {
                    $following = $plugin->series->split($event, $recurrenceId, $change);
                } catch (InvalidElementException $exception) {
                    throw new ToolCallException($exception->getMessage());
                }

                return ['event' => self::describe($following), 'seriesId' => $following->seriesId];
            });
        });
    }

    private static function occurrenceTimes(array $occurrence): array
    {
        return [
            'start' => $occurrence['startDate']->format(self::LOCAL_DATE_TIME),
            'end' => $occurrence['endDate']->format(self::LOCAL_DATE_TIME),
            'allDay' => $occurrence['allDay'],
            'cancelled' => $occurrence['cancelled'],
        ];
    }

    private static function newEvent(User $user, Site $site, CalendarModel $calendar, bool $enabled): Event
    {
        return new Event([
            'calendarId' => $calendar->id,
            'siteId' => $site->id,
            'authorId' => $user->id,
            'enabled' => $enabled,
            'enabledForSite' => $calendar->getSiteSettingsForSite($site->id)->enabledByDefault,
        ]);
    }

    private static function setFields(Event $event, array $fields): void
    {
        if ($fields) {
            $event->setFieldValues((new CustomFieldSchema())->prepareValues($event, $fields));
        }
    }

    private static function setRepeat(Event $event, string $repeat, ?int $count = null, int $interval = 1, ?string $through = null): void
    {
        if ($interval < 1 || $interval > 100 || (null !== $count && ($count < 2 || $count > 100)) || (null !== $count && null !== $through)) {
            throw new ToolCallException('Use an interval of 1 to 100 and choose an occurrence count of 2 to 100 or a repeat end date.');
        }
        $event->until = null;
        $event->repeatEndType = Event::REPEAT_END_NEVER;
        if (Event::REPEAT_NEVER === $repeat && null === $count && null === $through && 1 === $interval) {
            $event->repeatType = $repeat;
            $event->rrule = null;

            return;
        }
        if (!\in_array($repeat, self::FREQUENCIES, true)) {
            throw new ToolCallException('Choose DAILY, WEEKLY, MONTHLY, YEARLY, or NEVER.');
        }
        $event->repeatType = $repeat;
        $rule = 'FREQ='.$repeat.';INTERVAL='.$interval;
        if (null !== $count) {
            $event->repeatEndType = Event::REPEAT_END_AFTER;
            $rule .= ';COUNT='.$count;
        }
        if (null !== $through) {
            $end = Input::localDate($through)->endOfDay();
            if ($end < $event->startDate || $end > $event->startDate->copy()->addYears(5)) {
                throw new ToolCallException('The repeat end date must be within five years of the event start.');
            }
            $event->until = $end;
            $event->repeatEndType = Event::REPEAT_END_ON_DATE;
            $rule .= ';UNTIL='.$end->format($event->allDay ? 'Ymd' : 'Ymd\THis');
        }
        $event->rrule = 'DTSTART:'.$event->startDate->format($event->allDay ? 'Ymd' : 'Ymd\THis')."\nRRULE:".$rule;
    }

    private static function query(User $user, Site $site, CalendarModel $calendar): EventQuery
    {
        $query = Event::find()->setCalendarId($calendar->id)->siteId($site->id)->status(null);
        if (!$user->admin && Calendar::getInstance()->settings->isAuthoredEventEditOnly()) {
            $query->authorId($user->id);
        }

        return $query;
    }

    private static function find(User $user, Site $site, CalendarModel $calendar, int $eventId): Event
    {
        $event = $eventId > 0 ? self::query($user, $site, $calendar)->id($eventId)->one() : null;
        if (!$event instanceof Event) {
            throw new ToolCallException('Event is unavailable in this calendar and site.');
        }

        return $event;
    }

    private static function requireSave(Event $event, User $user, CalendarModel $calendar): void
    {
        if (!$event->canSave($user) || !\Craft::$app->getElements()->canSave($event, $user)) {
            throw new ToolCallException('You do not have permission to save this event.');
        }
        Access::requireAllSites($user, $calendar);
    }

    private static function setTitle(Event $event, CalendarModel $calendar, string $title): void
    {
        if (!$calendar->hasTitleField) {
            throw new ToolCallException('This calendar generates event titles.');
        }
        $title = trim($title);
        if ('' === $title) {
            throw new ToolCallException('Enter an event title.');
        }

        $event->title = $title;
    }

    private static function setSchedule(Event $event, string $start, string $end, string $timezone, bool $allDay): void
    {
        if (!\in_array($timezone, \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true)) {
            throw new ToolCallException('Choose a valid IANA timezone, such as America/Winnipeg.');
        }
        $start = Input::localDate($start, !$allDay);
        $end = Input::localDate($end, !$allDay);
        if ($end <= $start) {
            throw new ToolCallException('The end must be after the start.');
        }
        $event->setScheduleFromRequest(['start' => $start, 'end' => $end, 'allDay' => $allDay, 'timezone' => $timezone]);
    }

    private static function save(Event $event): array
    {
        if ($event->enabled) {
            $event->setScenario(Event::SCENARIO_LIVE);
        }
        if (!Calendar::getInstance()->events->saveEvent($event)) {
            throw new ToolCallException('Could not save the event. '.implode(' ', $event->getFirstErrors()));
        }

        return ['event' => self::describe($event)];
    }

    private static function describe(Event $event): array
    {
        return [
            'id' => $event->id,
            'title' => $event->title,
            'start' => $event->startDate?->format(self::LOCAL_DATE_TIME),
            'end' => $event->endDate?->format(self::LOCAL_DATE_TIME),
            'timezone' => $event->timezone,
            'allDay' => (bool) $event->allDay,
            'enabled' => $event->enabled,
            'enabledForSite' => $event->getEnabledForSite(),
            'status' => $event->getStatus(),
            'repeatType' => $event->repeatType,
            'recurrenceRule' => $event->rrule,
        ];
    }
}
