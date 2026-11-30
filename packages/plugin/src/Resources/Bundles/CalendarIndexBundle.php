<?php

namespace Solspace\Calendar\Resources\Bundles;

class CalendarIndexBundle extends CalendarIcsBundle
{
    public function getScripts(): array
    {
        return [...parent::getScripts(), 'js/scripts/calendars/index.js'];
    }

    protected function getClientEntry(): ?string
    {
        return 'calendars-ai';
    }
}
