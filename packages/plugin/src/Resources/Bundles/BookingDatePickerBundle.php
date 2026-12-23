<?php

namespace Solspace\Calendar\Resources\Bundles;

class BookingDatePickerBundle extends CalendarAssetBundle
{
    protected function getDependencies(): array
    {
        return [];
    }

    protected function getClientEntry(): ?string
    {
        return 'booking-date-picker';
    }
}
