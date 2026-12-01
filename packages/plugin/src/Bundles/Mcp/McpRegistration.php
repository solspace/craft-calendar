<?php

namespace Solspace\Calendar\Bundles\Mcp;

use craft\events\RegisterComponentTypesEvent;
use craft\services\Mcp;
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
            },
        );
    }
}
