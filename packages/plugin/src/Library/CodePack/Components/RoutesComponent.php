<?php

namespace Solspace\Calendar\Library\CodePack\Components;

use craft\db\Query;
use craft\helpers\Json;
use craft\services\ProjectConfig;
use Solspace\Calendar\Library\CodePack\Exceptions\CodePackException;

class RoutesComponent extends AbstractJsonComponent
{
    /**
     * Calls the installation of this component.
     */
    public function install(?string $prefix = null): void
    {
        $routeService = \Craft::$app->routes;

        foreach ($this->getPreparedRoutes($prefix) as [$urlParts, $template]) {
            $routeService->saveRoute($urlParts, $template, null, null);
        }
    }

    /**
     * @throws CodePackException
     */
    public function assertCanInstall(string $prefix): void
    {
        if (version_compare(\Craft::$app->getVersion(), '3.1', '>=')) {
            /** @var ProjectConfig $config */
            $config = \Craft::$app->getProjectConfig();
            $existingRoutes = $config->get('routes');

            foreach ($this->getPreparedRoutes($prefix) as [, , $uriParts]) {
                if (null !== $this->findExistingRoute($uriParts, $existingRoutes)) {
                    throw new CodePackException('A CodePack route already exists.');
                }
            }

            return;
        }

        foreach ($this->getPreparedRoutes($prefix) as [, , $uriParts]) {
            $id = (new Query())
                ->select('id')
                ->from('{{%routes}}')
                ->where(['uriParts' => Json::encode($uriParts)])
                ->scalar()
            ;

            if ($id) {
                throw new CodePackException('A CodePack route already exists.');
            }
        }
    }

    /**
     * This is the method that sets all vital properties
     * ::$fileName.
     */
    protected function setProperties(): void
    {
        $this->fileName = 'routes.json';
    }

    private function findExistingRoute(array $uriParts, ?array $existingRoutes = null): int|string|null
    {
        if (!$existingRoutes) {
            return null;
        }

        foreach ($existingRoutes as $uuid => $route) {
            if (Json::encode($route['uriParts']) === Json::encode($uriParts)) {
                return $uuid;
            }
        }

        return null;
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

            yield [$urlParts, $template, array_filter($urlParts)];
        }
    }
}
