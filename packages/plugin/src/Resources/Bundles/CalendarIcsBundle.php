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
        return ['js/action-confirmation.js', 'js/scripts/calendars/ics-feed.js'];
    }
}
