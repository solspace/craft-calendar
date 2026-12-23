<?php

namespace Solspace\Calendar\Resources\Bundles;

class CalendarIcsBundle extends CalendarAssetBundle
{
    public function getStylesheets(): array
    {
        return ['css/ics-feed.css'];
    }

    public function getScripts(): array
    {
        return ['js/scripts/calendars/ics-feed.js'];
    }

    protected function getDependencies(): array
    {
        return [ActionConfirmationBundle::class];
    }
}
