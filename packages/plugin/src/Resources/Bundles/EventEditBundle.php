<?php

namespace Solspace\Calendar\Resources\Bundles;

class EventEditBundle extends CalendarAssetBundle
{
    protected function getDependencies(): array
    {
        return [ActionConfirmationBundle::class];
    }

    protected function getClientEntry(): ?string
    {
        return 'event-builder';
    }
}
