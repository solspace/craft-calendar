<?php

namespace Solspace\Calendar\Bundles\ExternalPluginSupport\FeedMe;

use Carbon\Carbon;
use RRule\RRule;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Helpers\DateHelper;
use Solspace\Calendar\Library\RRule\EventRecurrenceValidator;
use Solspace\Calendar\Library\RRule\RRuleParser;
use Solspace\Calendar\Library\RRule\RRuleStringNormalizer;

/**
 * Converts Feed Me's legacy recurrence mappings to Calendar 6 recurrence sets.
 */
final class RecurrenceImporter
{
    /**
     * Unmapped values retain the saved schedule. A mapped RRULE replaces the whole rule.
     *
     * @param array<string, mixed> $attributes  legacy RRULE parts, using RFC property names
     * @param null|Carbon[]        $selectDates null when the field wasn't mapped
     */
    public function apply(Event $event, array $attributes, bool $ruleMapped, ?string $rule, ?array $selectDates, bool $anchorMapped = false): void
    {
        if (!$ruleMapped && !$attributes && null === $selectDates && (!$anchorMapped || !$event->rrule)) {
            return;
        }

        $startLine = 'DTSTART:'.$this->dateValue($event, $event->startDate);
        $lines = $this->getLines($ruleMapped ? $rule : $event->rrule);

        if (!$ruleMapped && !$attributes && null === $selectDates && \in_array($startLine, $lines, true)) {
            return;
        }

        if ((!$ruleMapped && $attributes) || (!$rule && 'SELECT_DATES' === ($attributes['FREQ'] ?? null))) {
            $lines = $this->applyLegacyFields($event, $attributes, $this->getLines($event->rrule));
        }

        // The event's start date is authoritative, including for date-only imports.
        $lines = array_values(array_filter($lines, static fn (string $line) => !preg_match('/^DTSTART[;:]/', $line)));

        if (null !== $selectDates) {
            $lines = array_values(array_filter($lines, static fn (string $line) => !preg_match('/^RDATE[;:]/', $line)));
            $dates = [$event->startDate->format('Y-m-d') => $this->dateValue($event, $event->startDate)];
            foreach ($selectDates as $date) {
                $dates[$date->format('Y-m-d')] = $this->dateValue($event, $date);
            }
            $lines[] = 'RDATE:'.implode(',', array_values($dates));
        }

        if (!$lines) {
            $event->rrule = null;
            $event->repeatType = Event::REPEAT_NEVER;
            $event->repeatEndType = Event::REPEAT_END_NEVER;
            $event->until = null;

            return;
        }

        array_unshift($lines, $startLine);
        $rrule = implode("\n", array_unique(array_map(
            fn (string $line) => $this->normalizeLine($line, (bool) $event->allDay),
            $lines,
        )));
        $rules = RRuleParser::parse($rrule)->getRRules();
        $parts = array_map(static fn (RRule $rule) => $rule->getRule(), $rules);
        $repeatType = match (\count($parts)) {
            0 => Event::REPEAT_NEVER,
            1 => \in_array($parts[0]['FREQ'], ['DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY'], true) ? $parts[0]['FREQ'] : 'CUSTOM',
            default => 'CUSTOM',
        };
        $repeatEndType = Event::REPEAT_END_NEVER;
        if ($parts && \count(array_filter($parts, static fn (array $part) => null !== $part['COUNT'])) === \count($parts)) {
            $repeatEndType = Event::REPEAT_END_AFTER;
        } elseif ($parts && \count(array_filter($parts, static fn (array $part) => null !== $part['UNTIL'])) === \count($parts)) {
            $repeatEndType = Event::REPEAT_END_ON_DATE;
        }

        $errors = (new EventRecurrenceValidator())->validate($repeatType, $repeatEndType, $rrule);
        if ($errors) {
            throw new \InvalidArgumentException(implode(' ', array_merge(...array_values($errors))));
        }

        $event->rrule = $rrule;
        $event->repeatType = $repeatType;
        $event->repeatEndType = $repeatEndType;
        $until = $parts[0]['UNTIL'] ?? null;
        $event->until = $until ? DateHelper::parseFloatingCarbon($until) : null;
    }

    private function getLines(?string $source): array
    {
        $source = preg_replace('/\R[ \t]/', '', trim((string) $source));
        $lines = array_values(array_filter(
            array_map('trim', preg_split('/\R/', strtoupper($source)) ?: []),
            static fn (string $line) => '' !== $line,
        ));
        if (1 === \count($lines) && preg_match('/^[A-Z]+=/D', $lines[0])) {
            $lines[0] = 'RRULE:'.$lines[0];
        }

        return $lines;
    }

    private function normalizeLine(string $line, bool $allDay): string
    {
        // The normalizer can discard malformed all-day dates, and PHP rolls impossible dates forward.
        if (preg_match('/^(RDATE|EXDATE)(?:;[^:]*)?:(.*)$/D', $line, $matches)) {
            foreach (explode(',', $matches[2]) as $date) {
                $this->validateDateValue(trim($date), $matches[1]);
            }
        } elseif (preg_match('/^(?:RRULE|EXRULE):(?:[^;]*;)*?UNTIL=([^;]*)/', $line, $matches)) {
            $this->validateDateValue($matches[1], 'UNTIL');
        }

        return RRuleStringNormalizer::normalizeLine($line, $allDay);
    }

    private function validateDateValue(string $value, string $property): void
    {
        if (preg_match('/^\d{8}(?:T\d{6}Z?)?$/D', $value)) {
            $format = str_contains($value, 'T') ? 'Ymd\THis' : 'Ymd';
            $date = \DateTimeImmutable::createFromFormat('!'.$format, rtrim($value, 'Z'), new \DateTimeZone('UTC'));
            if ($date && $date->format($format) === rtrim($value, 'Z')) {
                return;
            }
        }

        throw new \InvalidArgumentException(\sprintf('The %s value “%s” is not a valid recurrence date.', $property, $value));
    }

    private function applyLegacyFields(Event $event, array $attributes, array $lines): array
    {
        if (isset($attributes['FREQ']) && \is_string($attributes['FREQ'])) {
            $attributes['FREQ'] = strtoupper($attributes['FREQ']);
        }
        if ('SELECT_DATES' === ($attributes['FREQ'] ?? null)) {
            $lines = array_values(array_filter($lines, static fn (string $line) => !str_starts_with($line, 'RRULE:')));
            $lines[] = 'RDATE:'.$this->dateValue($event, $event->startDate);

            return $lines;
        }

        // Legacy fields can edit the first rule. Keep any other rules, dates and exceptions.
        $existing = $event->getRRuleObject();
        $parts = ($existing?->getRRules()[0] ?? null)?->getRule() ?? [];
        $parts = array_replace($parts, $attributes);

        if (!empty($parts['FREQ'])) {
            $parts['INTERVAL'] ??= 1;
            $parts['DTSTART'] = DateHelper::parseFloatingCarbon($event->startDate);
            if (!empty($attributes['COUNT']) && empty($attributes['UNTIL'])) {
                $parts['UNTIL'] = null;
            } elseif (!empty($attributes['UNTIL']) && empty($attributes['COUNT'])) {
                $parts['COUNT'] = null;
            }

            [, $rule] = explode("\n", (new RRule($parts))->rfcString(false), 2);
        }

        foreach ($lines as $index => $line) {
            if (str_starts_with($line, 'RRULE:')) {
                array_splice($lines, $index, 1, isset($rule) ? [$rule] : []);

                // A cleared frequency may leave only exclusions, which have nothing to exclude.
                return preg_grep('/^(?:RRULE|RDATE)[;:]/', $lines) ? $lines : [];
            }
        }

        if (isset($rule)) {
            $lines[] = $rule;
        }

        return $lines;
    }

    private function dateValue(Event $event, \DateTimeInterface $date): string
    {
        if ($event->allDay) {
            return $date->format('Ymd');
        }

        return $date->format('Ymd').'T'.$event->startDate->format('His');
    }
}
