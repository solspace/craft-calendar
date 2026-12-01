<?php

namespace Solspace\Tests\Unit\Calendar\GraphQL;

use GraphQL\Error\UserError;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Bundles\GraphQL\Resolvers\Mutations\EventMutationResolver;
use Solspace\Calendar\Elements\Event;

/**
 * @internal
 *
 * @coversNothing
 */
class EventMutationResolverTest extends TestCase
{
    public function testCountAndUntilRulesSetTheMatchingRepeatOptions(): void
    {
        $count = $this->applyRule("DTSTART:20270602T153000\nRRULE:FREQ=DAILY;COUNT=3");
        self::assertSame(Event::REPEAT_DAILY, $count->repeatType);
        self::assertSame(Event::REPEAT_END_AFTER, $count->repeatEndType);
        self::assertNull($count->until);

        $until = $this->applyRule("DTSTART:20270602T153000\nRRULE:FREQ=WEEKLY;BYDAY=WE;UNTIL=20270630T153000");
        self::assertSame(Event::REPEAT_CUSTOM, $until->repeatType);
        self::assertSame(Event::REPEAT_END_ON_DATE, $until->repeatEndType);
        self::assertSame('2027-06-30 15:30:00', $until->until->format('Y-m-d H:i:s'));
    }

    public function testDateSetsAndClearingARecurrenceKeepRepeatOptionsConsistent(): void
    {
        $dates = $this->applyRule("DTSTART:20270602T153000\nRDATE:20270602T153000,20270612T153000");
        self::assertNotNull($dates->rrule);
        self::assertSame(Event::REPEAT_NEVER, $dates->repeatType);
        self::assertSame(Event::REPEAT_END_NEVER, $dates->repeatEndType);

        $cleared = $this->applyRule(null);
        self::assertNull($cleared->rrule);
        self::assertSame(Event::REPEAT_NEVER, $cleared->repeatType);
        self::assertSame(Event::REPEAT_END_NEVER, $cleared->repeatEndType);
    }

    public function testInvalidRuleReturnsAGraphQlInputError(): void
    {
        $this->expectException(UserError::class);
        $this->applyRule("DTSTART:20270602T153000\nRRULE:FREQ=NOT_A_FREQUENCY");
    }

    private function applyRule(?string $rule): Event
    {
        $event = (new \ReflectionClass(Event::class))->newInstanceWithoutConstructor();
        $event->timezone = 'UTC';
        $event->rrule = $rule;
        (new \ReflectionMethod(EventMutationResolver::class, 'applyRecurrence'))->invoke(new EventMutationResolver(), $event);

        return $event;
    }
}
