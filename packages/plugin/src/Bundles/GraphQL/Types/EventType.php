<?php

namespace Solspace\Calendar\Bundles\GraphQL\Types;

use craft\gql\GqlEntityRegistry;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;
use Solspace\Calendar\Bundles\GraphQL\Interfaces\EventInterface;
use Solspace\Calendar\Bundles\GraphQL\Resolvers\EventResolver;
use Solspace\Calendar\Elements\Event;
use Solspace\Calendar\Library\Helpers\DateHelper;

class EventType extends AbstractObjectType
{
    public static function getName(): string
    {
        return 'CalendarEventType';
    }

    public static function getTypeDefinition(): Type
    {
        return EventInterface::getType();
    }

    public static function resolveType(mixed $context = null): string
    {
        if ($context instanceof Event) {
            return GqlEntityRegistry::prefixTypeName($context->getGqlTypeName());
        }

        return parent::resolveType($context);
    }

    /**
     * A custom field keeps its handle where the event has a property or getter of the same name, like a
     * calendar's own `series` field. Its definition replaces the event's in the calendar's type, and Twig
     * reads the field first too.
     */
    protected function resolve(mixed $source, array $arguments, mixed $context, ResolveInfo $resolveInfo): mixed
    {
        $fieldName = $resolveInfo->fieldName;

        if ($source instanceof Event && $source->getFieldLayout()?->getFieldByHandle($fieldName)) {
            return $source->getFieldValue($fieldName);
        }

        if ($source instanceof Event) {
            return match ($fieldName) {
                'series', 'eventSeries' => EventResolver::applyCalendarPermissionsToValue($source->getSeries()),
                'typeHandle' => 'event',
                'initialStartDate' => $source->getStartDate(),
                'initialEndDate' => $source->getEndDate(),
                'untilLocalized' => $source->getUntil()
                    ? DateHelper::parseFloatingCarbon($source->getUntil())->shiftTimezone(\Craft::$app->getTimeZone())
                    : null,
                'freq' => self::legacyRulePart($source, 'FREQ')
                    ?? ($source->getRRuleObject()?->getDates() ? 'SELECT_DATES' : null),
                'interval', 'count' => self::legacyRulePart($source, strtoupper($fieldName)),
                'byMonth', 'byYearDay', 'byMonthDay', 'byDay' => self::legacyRulePart($source, strtoupper($fieldName)),
                default => parent::resolve($source, $arguments, $context, $resolveInfo),
            };
        }

        return parent::resolve($source, $arguments, $context, $resolveInfo);
    }

    private static function legacyRulePart(Event $event, string $part): mixed
    {
        $rules = $event->getRRuleObject()?->getRRules() ?? [];
        $value = isset($rules[0]) ? ($rules[0]->getRule()[$part] ?? null) : null;

        return \is_array($value) ? implode(',', $value) : $value;
    }
}
