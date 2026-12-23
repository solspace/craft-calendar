<?php

namespace Solspace\Calendar\Resources\Bundles;

class MainAssetBundle extends CalendarAssetBundle
{
    public function getStylesheets(): array
    {
        return ['css/main.css'];
    }

    protected function getDependencies(): array
    {
        return [ActionConfirmationBundle::class];
    }
}
