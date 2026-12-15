<?php

namespace Solspace\Calendar\FieldTypes;

use craft\base\ElementInterface;
use craft\elements\db\OrderByPlaceholderExpression;
use craft\elements\ElementCollection;
use craft\fields\BaseRelationField;
use craft\helpers\Gql as GqlHelper;
use craft\services\Gql as GqlService;
use GraphQL\Type\Definition\Type;
use Solspace\Calendar\Bundles\GraphQL\Arguments\EventArguments;
use Solspace\Calendar\Bundles\GraphQL\GqlPermissions;
use Solspace\Calendar\Bundles\GraphQL\Interfaces\EventInterface;
use Solspace\Calendar\Bundles\GraphQL\Resolvers\EventResolver;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Db\EventQuery;
use Solspace\Calendar\Elements\Event;

class EventFieldType extends BaseRelationField
{
    public static function displayName(): string
    {
        return Calendar::t('Calendar Events');
    }

    public static function defaultSelectionLabel(): string
    {
        return Calendar::t('Add an event');
    }

    public static function icon(): string
    {
        return Calendar::controlPanelIcon();
    }

    // Craft 4
    public static function valueType(): string
    {
        return EventQuery::class;
    }

    // Craft 5
    public static function phpType(): string
    {
        return EventQuery::class;
    }

    public function getPreviewHtml(mixed $value, ElementInterface $element): string
    {
        return parent::getPreviewHtml(\is_array($value) ? ElementCollection::make($value) : $value, $element);
    }

    public function getContentGqlType(): array|Type
    {
        $gqlType = [
            'name' => $this->handle,
            'type' => Type::listOf(EventInterface::getType()),
            'args' => EventArguments::getArguments(),
            'resolve' => EventResolver::class.'::resolve',
        ];

        if (version_compare(\Craft::$app->getVersion(), '3.6', '>=')) {
            $gqlType['complexity'] = GqlHelper::relatedArgumentComplexity(GqlService::GRAPHQL_COMPLEXITY_EAGER_LOAD);
        }

        return $gqlType;
    }

    public function getEagerLoadingGqlConditions(): ?array
    {
        $calendarUids = GqlPermissions::allowedEventCalendarUids();

        return match ($calendarUids) {
            null => [],
            [] => null,
            default => ['calendarUid' => $calendarUids],
        };
    }

    public function normalizeValue(mixed $value, ?ElementInterface $element = null): mixed
    {
        $query = parent::normalizeValue($value, $element);
        if (null === $value && $this->sortable && $query instanceof EventQuery) {
            // Craft uses its order placeholder to restore the saved order of legacy relations.
            $query->orderBy(new OrderByPlaceholderExpression());
        }

        return $query;
    }

    public static function elementType(): string
    {
        return Event::class;
    }
}
