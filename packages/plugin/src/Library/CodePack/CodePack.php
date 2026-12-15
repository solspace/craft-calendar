<?php

namespace Solspace\Calendar\Library\CodePack;

use Solspace\Calendar\Library\CodePack\Components\AssetsFileComponent;
use Solspace\Calendar\Library\CodePack\Components\RoutesComponent;
use Solspace\Calendar\Library\CodePack\Components\TemplatesFileComponent;
use Solspace\Calendar\Library\CodePack\Exceptions\CodePackException;

class CodePack
{
    public const MANIFEST_NAME = 'manifest.json';

    private ?string $location = null;

    private ?Manifest $manifest = null;

    private ?TemplatesFileComponent $templates = null;

    private ?AssetsFileComponent $assets = null;

    private ?RoutesComponent $routes = null;

    /**
     * CodePack constructor.
     *
     * @throws CodePackException
     */
    public function __construct(string $location)
    {
        if (!file_exists($location)) {
            throw new CodePackException(
                \sprintf(
                    "CodePack folder does not exist in '%s'",
                    $location
                )
            );
        }

        $this->location = $location;
        $this->manifest = $this->assembleManifest();
        $this->templates = $this->assembleTemplates();
        $this->assets = $this->assembleAssets();
        $this->routes = $this->assembleRoutes();
    }

    public static function getCleanPrefix(string $prefix): string
    {
        $prefix = (string) preg_replace('/\/+/', '/', $prefix);

        return trim($prefix, '/');
    }

    /**
     * @throws CodePackException
     */
    public static function getValidatedPrefix(string $prefix): string
    {
        if (!preg_match('/\A[a-zA-Z0-9_-]+(?:\/[a-zA-Z0-9_-]+)*\z/D', $prefix)) {
            throw new CodePackException(
                'Install path must be a non-empty relative directory containing only letters, numbers, underscores, and hyphens.'
            );
        }

        return $prefix;
    }

    public function hasInstallDestination(string $prefix): bool
    {
        $prefix = self::getValidatedPrefix($prefix);

        return $this->templates->hasDestination($prefix) || $this->assets->hasDestination($prefix);
    }

    public function install(string $prefix, bool $allowReinstall = false): void
    {
        $prefix = self::getValidatedPrefix($prefix);
        $runtimePath = \Craft::$app->getRuntimePath();
        if (!is_dir($runtimePath) && !@mkdir($runtimePath, 0777, true) && !is_dir($runtimePath)) {
            throw new CodePackException('Could not create the Calendar demo installer runtime directory.');
        }

        $lock = @fopen($runtimePath.'/calendar-demo-install.lock', 'c');
        if (false === $lock) {
            throw new CodePackException('Could not lock the Calendar demo installer.');
        }

        try {
            if (!flock($lock, \LOCK_EX | \LOCK_NB)) {
                throw new CodePackException('A Calendar demo installation is already in progress.');
            }

            $this->installFilesAndRoutes($prefix, $allowReinstall);
        } finally {
            fclose($lock);
        }
    }

    public function getManifest(): Manifest
    {
        return $this->manifest;
    }

    public function getTemplates(): TemplatesFileComponent
    {
        return $this->templates;
    }

    public function getAssets(): AssetsFileComponent
    {
        return $this->assets;
    }

    public function getRoutes(): RoutesComponent
    {
        return $this->routes;
    }

    private function installFilesAndRoutes(string $prefix, bool $allowReinstall): void
    {
        $directories = [];
        $addedRoutes = [];
        $committed = false;
        $routes = \Craft::$app->getRoutes();

        try {
            $directories[] = $this->templates->stage($prefix);
            $directories[] = $this->assets->stage($prefix);
            $reinstall = [];
            foreach ($directories as $directory) {
                $reinstall[] = $directory->validate($allowReinstall);
            }
            $newRoutes = $this->routes->prepareInstall($prefix, \in_array(true, $reinstall, true));

            foreach ($directories as $index => $directory) {
                $directory->publish($reinstall[$index]);
            }
            foreach ($newRoutes as $uid => [$uriParts, $template]) {
                $addedRoutes[] = $uid;
                $routes->saveRoute($uriParts, $template, null, $uid);
            }
            $committed = true;
        } catch (\Throwable $exception) {
            $rollbackFailed = false;
            foreach (array_reverse($addedRoutes) as $uid) {
                try {
                    $routes->deleteRouteByUid($uid);
                } catch (\Throwable $rollbackException) {
                    $rollbackFailed = true;
                    \Craft::error($rollbackException->getMessage(), __METHOD__);
                }
            }
            foreach (array_reverse($directories) as $directory) {
                try {
                    $directory->rollback();
                } catch (\Throwable $rollbackException) {
                    $rollbackFailed = true;
                    \Craft::error($rollbackException->getMessage(), __METHOD__);
                }
            }

            if ($rollbackFailed) {
                throw new CodePackException('The Calendar demo install could not be rolled back completely. Check the Craft logs before retrying.', 0, $exception);
            }
            if ($exception instanceof CodePackException) {
                throw $exception;
            }

            \Craft::error($exception->getMessage(), __METHOD__);

            throw new CodePackException('Could not install the Calendar demo. Check the Craft logs for details.', 0, $exception);
        } finally {
            foreach ($directories as $directory) {
                try {
                    $directory->discard($committed);
                } catch (\Throwable $cleanupException) {
                    \Craft::warning($cleanupException->getMessage(), __METHOD__);
                }
            }
        }
    }

    /**
     * Assembles a Manifest object based on the manifest file.
     */
    private function assembleManifest(): Manifest
    {
        return new Manifest($this->location.'/'.self::MANIFEST_NAME);
    }

    /**
     * Gets a TemplatesComponent object with all installable templates found.
     */
    private function assembleTemplates(): TemplatesFileComponent
    {
        return new TemplatesFileComponent($this->location);
    }

    /**
     * Gets an AssetsComponent object with all installable assets found.
     */
    private function assembleAssets(): AssetsFileComponent
    {
        return new AssetsFileComponent($this->location);
    }

    /**
     * Gets a RoutesComponent object with all installable routes.
     */
    private function assembleRoutes(): RoutesComponent
    {
        return new RoutesComponent($this->location);
    }
}
