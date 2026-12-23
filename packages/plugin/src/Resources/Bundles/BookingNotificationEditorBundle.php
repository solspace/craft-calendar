<?php

namespace Solspace\Calendar\Resources\Bundles;

class BookingNotificationEditorBundle extends CalendarAssetBundle
{
    public function getScripts(): array
    {
        return [
            'js/vendor/ace/ace.js',
            'js/vendor/ace/mode-twig.js',
            'js/vendor/ace/theme-textmate.js',
            'js/vendor/ace/theme-tomorrow_night.js',
            'js/scripts/bookings/notification-editor.js',
        ];
    }
}
