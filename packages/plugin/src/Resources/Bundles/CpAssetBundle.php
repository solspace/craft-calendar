<?php

namespace Solspace\Calendar\Resources\Bundles;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

abstract class CpAssetBundle extends AssetBundle
{
    final public function init(): void
    {
        $this->sourcePath = $this->getSourcePath();
        $this->depends = $this->getDependencies();

        $this->js = $this->getScripts();
        $this->css = $this->getStylesheets();

        parent::init();
    }

    public function getScripts(): array
    {
        return [];
    }

    public function getStylesheets(): array
    {
        return [];
    }

    protected function getDependencies(): array
    {
        return [CpAsset::class];
    }

    abstract protected function getSourcePath(): string;
}
