<?php

namespace Solspace\Calendar\Resources\Bundles;

class EventEditBundle extends CalendarAssetBundle
{
    public function getScripts(): array
    {
        return ['js/action-confirmation.js'];
    }

    protected function getClientEntry(): ?string
    {
        return 'event-builder';
    }
}
