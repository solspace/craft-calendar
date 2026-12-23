<?php

namespace Solspace\Calendar\Bundles\Mcp;

use craft\events\RegisterComponentTypesEvent;
use craft\mcp\events\DiscoveringCapability;
use craft\services\Mcp;
use Mcp\Capability\Registry\ToolReference;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Library\Bundles\BundleInterface;
use yii\base\Event;

final class McpRegistration implements BundleInterface
{
    public function __construct()
    {
        if (!class_exists(Mcp::class)) {
            return;
        }

        Event::on(
            Mcp::class,
            Mcp::EVENT_REGISTER_CAPABILITY_TYPES,
            static function (RegisterComponentTypesEvent $event): void {
                $event->types[] = CalendarTools::class;
                $event->types[] = EventTools::class;
                $event->types[] = BookingTools::class;
                $event->types[] = BookingLifecycleTools::class;
                $event->types[] = BookingSpamTools::class;
            },
        );

        Event::on(
            Mcp::class,
            Mcp::EVENT_DISCOVERING_CAPABILITY,
            static function (DiscoveringCapability $event): void {
                if (!$event->reference instanceof ToolReference) {
                    return;
                }

                $name = $event->reference->tool->name;
                if ((str_starts_with($name, 'calendar.bookings.') || str_starts_with($name, 'calendar.resources.')) && !Calendar::getInstance()?->isPro()) {
                    $event->allowed = false;
                }
            },
        );
    }
}
