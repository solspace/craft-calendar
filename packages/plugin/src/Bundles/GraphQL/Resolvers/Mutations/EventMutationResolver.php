<?php

namespace Solspace\Calendar\Bundles\GraphQL\Resolvers\Mutations;

use Carbon\Carbon;
use craft\base\Element;
use craft\gql\base\ElementMutationResolver;
use GraphQL\Error\UserError;
use GraphQL\Type\Definition\ResolveInfo;
use Solspace\Calendar\Bundles\GraphQL\GqlPermissions;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Library\RRule\RRuleParser;
use Solspace\Calendar\Models\CalendarModel;
use Solspace\Calendar\Services\EventCalendarTransfer;

class EventMutationResolver extends ElementMutationResolver
{
    protected array $immutableAttributes = ['id', 'uid', 'draftId', 'calendar'];

    public function saveEvent(mixed $source, array $arguments, mixed $context, ResolveInfo $resolveInfo): Event
    {
        $calendar = $this->resolveMutationCalendar($arguments);
        $event = $this->resolveEvent($arguments, $calendar);
        $isNew = !$event->id;

        $isDraftMutation = (bool) $this->getResolutionData('draftMutation');
        $isDraft = $isDraftMutation || !empty($arguments['draftId']);

        if ($isNew && !$isDraft && !GqlPermissions::canCreateAllEvents() && !GqlPermissions::canCreateEventsInCalendar($calendar->uid)) {
            throw new UserError('Unable to create Calendar events.');
        }

        if ($isNew && $isDraftMutation && !GqlPermissions::canCreateAllEvents() && !GqlPermissions::canCreateEventsInCalendar($calendar->uid)) {
            throw new UserError('Unable to create Calendar event drafts.');
        }

        if (!$isNew) {
            $currentCalendar = $event->getCalendar();
            if (!GqlPermissions::canWriteEventSites($currentCalendar, $event)
                || !GqlPermissions::canWriteEventSites($calendar, $event)
                || (!GqlPermissions::canSaveAllEvents() && !GqlPermissions::canSaveEventsInCalendar($currentCalendar->uid))) {
                throw new UserError(!empty($arguments['draftId']) ? 'Event draft not found.' : 'Event not found.');
            }

            if ((int) $event->calendarId !== (int) $calendar->id) {
                if (empty($arguments['calendarId'])) {
                    throw new UserError('Specify the destination calendar ID to move an event.');
                }
                if (!GqlPermissions::canCreateAllEvents() && !GqlPermissions::canCreateEventsInCalendar($calendar->uid)) {
                    throw new UserError('Unable to move Calendar events into this calendar.');
                }

                $blockers = (new EventCalendarTransfer())->blockers($event, $calendar);
                if ($blockers) {
                    throw new UserError(implode("\n", $blockers));
                }
                if ($event->getFieldLayout()?->id !== $calendar->getFieldLayout()?->id
                    && ($event->getFieldLayout()?->getCustomFields() || $calendar->getFieldLayout()?->getCustomFields())
                ) {
                    throw new UserError('Move this event in the control panel to map its custom fields.');
                }
                $event->calendarId = $calendar->id;
            }
        } else {
            $this->requireWriteSites($calendar, $event);
        }

        if ($isDraft) {
            $event->setScenario(Element::SCENARIO_ESSENTIALS);
        }

        $draftName = $arguments['draftName'] ?? null;
        $draftNotes = $arguments['draftNotes'] ?? null;
        $creatorId = $arguments['creatorId'] ?? $event->authorId ?? \Craft::$app->getUser()->getId();
        $arguments = $this->normalizeDateArguments($arguments);
        unset($arguments['calendarId'], $arguments['siteId'], $arguments['provisional'], $arguments['draftName'], $arguments['draftNotes'], $arguments['creatorId']);

        $event = $this->populateElementWithData($event, $arguments, $resolveInfo);
        if (\array_key_exists('rrule', $arguments)) {
            $this->applyRecurrence($event);
            $event->validateRecurrence();
            if ($event->hasErrors()) {
                throw new UserError(implode("\n", $event->getErrorSummary(true)));
            }
        }

        if ($isDraftMutation && !$event->draftId) {
            if (!\Craft::$app->getDrafts()->saveElementAsDraft($event, $creatorId, $draftName, $draftNotes)) {
                throw new UserError(implode("\n", $event->getErrorSummary(true)));
            }
        } else {
            if (!Calendar::getInstance()->events->saveEvent($event)) {
                throw new UserError(implode("\n", $event->getErrorSummary(true)));
            }
        }

        return $event;
    }

    public function publishDraft(mixed $source, array $arguments, mixed $context, ResolveInfo $resolveInfo): int
    {
        $siteId = $this->resolveSiteId($arguments);
        $draft = Event::find()
            ->setAllowedCalendarsOnly(false)
            ->status(null)
            ->siteId((int) $siteId)
            ->provisionalDrafts($arguments['provisional'] ?? false)
            ->draftId((int) $arguments['id'])
            ->one()
        ;

        if (!$draft) {
            throw new UserError('Event draft not found.');
        }

        $calendar = $draft->getCalendar();
        // A transferred draft may live on a site where its canonical event is not enabled.
        $canonical = $draft->getCanonical(true);
        if (!$canonical instanceof Event || ($draft->getIsDerivative() && $canonical === $draft)) {
            throw new UserError('Event draft not found.');
        }
        $sourceCalendar = $canonical->getCalendar();
        if (!GqlPermissions::canWriteEventSites($calendar, $draft)
            || !GqlPermissions::canWriteEventSites($sourceCalendar, $canonical)
            || (!GqlPermissions::canSaveAllEvents()
                && (!GqlPermissions::canSaveEventsInCalendar($calendar->uid) || !GqlPermissions::canSaveEventsInCalendar($sourceCalendar->uid)))
        ) {
            throw new UserError('Event draft not found.');
        }

        if (($draft->getIsUnpublishedDraft() || $calendar->id !== $sourceCalendar->id)
            && !GqlPermissions::canCreateAllEvents() && !GqlPermissions::canCreateEventsInCalendar($calendar->uid)) {
            throw new UserError('Unable to publish a new event in this calendar.');
        }

        $event = \Craft::$app->getDrafts()->applyDraft($draft);

        return (int) $event->id;
    }

    private function resolveEvent(array $arguments, CalendarModel $calendar): Event
    {
        $siteId = $this->resolveSiteId($arguments);
        if (!$calendar->getSiteSettingsForSite($siteId)) {
            throw new UserError('The calendar is unavailable in this site.');
        }

        if (!empty($arguments['draftId'])) {
            $event = Event::find()
                ->setAllowedCalendarsOnly(false)
                ->status(null)
                ->siteId((int) $siteId)
                ->provisionalDrafts($arguments['provisional'] ?? false)
                ->draftId((int) $arguments['draftId'])
                ->one()
            ;

            if (!$event) {
                throw new UserError('Event draft not found.');
            }

            return $event;
        }

        if (!empty($arguments['id'])) {
            $event = Calendar::getInstance()->events->getEventById((int) $arguments['id'], (int) $siteId, true);
            if (!$event) {
                throw new UserError('Event not found.');
            }

            return $event;
        }

        $event = Event::create((int) $siteId, $calendar->id);
        $event->setScenario(Element::SCENARIO_LIVE);

        return $event;
    }

    private function resolveMutationCalendar(array $arguments): CalendarModel
    {
        $calendar = $this->getResolutionData('calendar');
        if (!empty($arguments['calendarId']) && (int) $arguments['calendarId'] !== $calendar->id) {
            throw new UserError('Use the mutation for the destination calendar.');
        }

        return $calendar;
    }

    private function normalizeDateArguments(array $arguments): array
    {
        foreach (['postDate', 'expiryDate', 'startDate', 'endDate', 'until'] as $name) {
            if (isset($arguments[$name])) {
                try {
                    if ('' === trim($arguments[$name])) {
                        throw new \InvalidArgumentException();
                    }
                    $arguments[$name] = \in_array($name, ['startDate', 'endDate', 'until'], true)
                        ? DateHelper::parseFloatingCarbon($arguments[$name])
                        : new Carbon($arguments[$name]);
                } catch (\InvalidArgumentException) {
                    throw new UserError("Invalid {$name}.");
                }
            }
        }

        return $arguments;
    }

    private function resolveSiteId(array $arguments): int
    {
        $siteId = (int) ($arguments['siteId'] ?? \Craft::$app->getSites()->getCurrentSite()->id);
        foreach (GqlPermissions::getAllowedSites() as $site) {
            if ($site->id === $siteId) {
                return $siteId;
            }
        }

        throw new UserError('The schema does not have access to this site.');
    }

    private function requireWriteSites(CalendarModel $calendar, Event $event): void
    {
        if (!GqlPermissions::canWriteEventSites($calendar, $event)) {
            throw new UserError('The schema must have access to every site affected by this event change.');
        }
    }

    private function applyRecurrence(Event $event): void
    {
        $event->repeatType = Event::REPEAT_NEVER;
        $event->repeatEndType = Event::REPEAT_END_NEVER;
        $event->until = null;
        $event->rrule = trim((string) $event->rrule) ?: null;
        if (null === $event->rrule) {
            return;
        }

        $event->setScheduleFromRequest(['rrule' => $event->rrule]);

        try {
            $rules = RRuleParser::parse($event->rrule)->getRRules();
        } catch (\InvalidArgumentException) {
            throw new UserError('Recurrence rule is invalid.');
        }
        if (!$rules) {
            return;
        }

        $parts = $rules[0]->getRule();
        $hasFilters = (bool) array_filter(array_intersect_key($parts, array_flip([
            'BYDAY', 'BYMONTH', 'BYMONTHDAY', 'BYYEARDAY', 'BYWEEKNO', 'BYSETPOS', 'BYHOUR', 'BYMINUTE', 'BYSECOND',
        ])));
        $frequency = $parts['FREQ'];
        $event->repeatType = 1 === \count($rules) && !$hasFilters
            && \in_array($frequency, [Event::REPEAT_DAILY, Event::REPEAT_WEEKLY, Event::REPEAT_MONTHLY, Event::REPEAT_YEARLY], true)
            ? $frequency
            : Event::REPEAT_CUSTOM;
        $event->repeatEndType = match (true) {
            isset($parts['COUNT']) => Event::REPEAT_END_AFTER,
            isset($parts['UNTIL']) => Event::REPEAT_END_ON_DATE,
            default => Event::REPEAT_END_NEVER,
        };
        if (isset($parts['UNTIL'])) {
            $event->until = DateHelper::parseFloatingCarbon($parts['UNTIL']);
        }
    }
}
