<?php

namespace Solspace\Calendar\Library\CodePack\Components;

use craft\helpers\ArrayHelper;
use craft\helpers\StringHelper;
use craft\services\ProjectConfig;
use Solspace\Calendar\Library\CodePack\CodePack;
use Solspace\Calendar\Library\CodePack\Exceptions\CodePackException;

class RoutesComponent extends AbstractJsonComponent
{
    /**
     * Calls the installation of this component.
     */
    public function install(?string $prefix = null): void
    {
        foreach ($this->prepareInstall(CodePack::getValidatedPrefix($prefix ?? ''), false) as $uid => [$urlParts, $template]) {
            \Craft::$app->getRoutes()->saveRoute($urlParts, $template, null, $uid);
        }
    }

    /**
     * @throws CodePackException
     */
    public function prepareInstall(string $prefix, bool $reinstall): array
    {
        $existingRoutes = \Craft::$app->getProjectConfig()->get(ProjectConfig::PATH_ROUTES) ?? [];
        $newRoutes = [];

        foreach ($this->getPreparedRoutes($prefix) as [$uriParts, $template]) {
            $matchingRoutes = array_filter(
                $existingRoutes,
                static fn (array $route) => ($route['uriParts'] ?? null) === $uriParts
            );
            if ([] === $matchingRoutes) {
                $newRoutes[StringHelper::UUID()] = [$uriParts, $template];

                continue;
            }

            $existingRoute = reset($matchingRoutes);
            if (
                !$reinstall
                || 1 !== \count($matchingRoutes)
                || ($existingRoute['template'] ?? null) !== $template
                || isset($existingRoute['siteUid'])
            ) {
                throw new CodePackException('A CodePack route already exists.');
            }
        }

        return $newRoutes;
    }

    /**
     * This is the method that sets all vital properties
     * ::$fileName.
     */
    protected function setProperties(): void
    {
        $this->fileName = 'routes.json';
    }

    private function getPreparedRoutes(string $prefix): iterable
    {
        $demoFolder = $prefix.'/';

        foreach ($this->getData() as $route) {
            if (!isset($route->urlParts, $route->template) || !\is_array($route->urlParts)) {
                continue;
            }

            $urlParts = $route->urlParts;
            array_walk_recursive($urlParts, static function (&$value) {
                $value = stripslashes($value);
            });

            $urlParts[0] = $demoFolder.$urlParts[0];
            $template = preg_replace('/(\/?)(.*)/', "$1{$demoFolder}$2", $route->template, 1);

            yield [ArrayHelper::filterEmptyStringsFromArray($urlParts), $template];
        }
    }
}
