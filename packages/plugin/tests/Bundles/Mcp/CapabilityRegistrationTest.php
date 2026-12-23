<?php

namespace Solspace\Tests\Calendar\Bundles\Mcp;

use craft\events\RegisterComponentTypesEvent;
use craft\mcp\attributes\PublicMcp;
use craft\mcp\attributes\RequiresPermission;
use craft\mcp\CapabilityRegistry;
use craft\mcp\events\DiscoveringCapability;
use craft\services\Mcp;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Bundles\Mcp\McpRegistration;
use Solspace\Calendar\Calendar;
use yii\base\Event;

/**
 * @internal
 *
 * @coversNothing
 */
class CapabilityRegistrationTest extends TestCase
{
    public function testRegistersPrivateToolsWithReadAndWriteScopes(): void
    {
        new McpRegistration();

        if (!class_exists(Mcp::class)) {
            self::assertFalse(Event::hasHandlers(Mcp::class, 'registerCapabilityTypes'));

            return;
        }

        $event = new RegisterComponentTypesEvent();
        Event::trigger(Mcp::class, Mcp::EVENT_REGISTER_CAPABILITY_TYPES, $event);
        $tools = (new CapabilityRegistry($event->types))->definitions()->getTools();
        self::assertSame([
            'calendar.sites.list',
            'calendar.calendars.list',
            'calendar.calendars.create',
            'calendar.resources.get-rules',
            'calendar.resources.change-rules',
            'calendar.bookings.preview-notification',
            'calendar.events.list',
            'calendar.events.get',
            'calendar.events.field-schema',
            'calendar.occurrences.list',
            'calendar.events.create',
            'calendar.events.update',
            'calendar.events.change-schedule',
            'calendar.occurrences.change',
            'calendar.events.edit-following',
            'calendar.bookings.availability',
            'calendar.bookings.list',
            'calendar.bookings.field-schema',
            'calendar.bookings.create',
            'calendar.bookings.change',
            'calendar.bookings.activity',
            'calendar.bookings.trash',
            'calendar.bookings.restore',
            'calendar.bookings.set-status',
            'calendar.bookings.spam',
            'calendar.bookings.review-spam',
        ], array_keys($tools));

        $writes = [
            'calendar.calendars.create',
            'calendar.resources.change-rules',
            'calendar.events.create',
            'calendar.events.update',
            'calendar.events.change-schedule',
            'calendar.occurrences.change',
            'calendar.events.edit-following',
            'calendar.bookings.create',
            'calendar.bookings.change',
            'calendar.bookings.trash',
            'calendar.bookings.restore',
            'calendar.bookings.set-status',
            'calendar.bookings.review-spam',
        ];
        foreach ($tools as $name => $reference) {
            $method = new \ReflectionMethod(...$reference->handler);
            self::assertSame([], $method->getAttributes(PublicMcp::class), $name);
            self::assertSame(['accessCp', 'accessPlugin-calendar'], array_map(
                static fn (\ReflectionAttribute $attribute) => $attribute->newInstance()->permission,
                $method->getAttributes(RequiresPermission::class),
            ), $name);
            self::assertSame(!\in_array($name, $writes, true), true === $reference->tool->annotations?->readOnlyHint, $name);
        }

        $create = $tools['calendar.events.create']->tool->inputSchema;
        self::assertSame(['site', 'calendar', 'start', 'end'], $create['required']);
        self::assertFalse($create['properties']['enabled']['default']);
        self::assertSame('object', $create['properties']['fields']['type']);
        self::assertSame(['day', 'start', 'end'], $tools['calendar.resources.change-rules']->tool->inputSchema['properties']['hours']['items']['required']);
        self::assertSame([null, 'DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY'], $create['properties']['repeat']['enum']);

        $previousApp = \Craft::$app;
        $previousPlugin = Calendar::getInstance();

        try {
            \Craft::$app = new class {
                public array $loadedModules = [];
            };
            $plugin = (new \ReflectionClass(Calendar::class))->newInstanceWithoutConstructor();
            Calendar::setInstance($plugin);
            foreach ([Calendar::EDITION_LITE, Calendar::EDITION_PRO] as $edition) {
                $plugin->edition = $edition;
                foreach ($tools as $name => $reference) {
                    $discovery = new DiscoveringCapability(['reference' => $reference]);
                    Event::trigger(Mcp::class, Mcp::EVENT_DISCOVERING_CAPABILITY, $discovery);
                    $proOnly = str_starts_with($name, 'calendar.bookings.') || str_starts_with($name, 'calendar.resources.');
                    self::assertSame(!$proOnly || Calendar::EDITION_PRO === $edition, $discovery->allowed, $edition.' '.$name);
                }
            }
        } finally {
            \Craft::$app = $previousApp;
            Calendar::setInstance($previousPlugin);
        }
    }
}
