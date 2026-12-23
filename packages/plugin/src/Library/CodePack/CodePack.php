<?php

namespace Solspace\Calendar\Library\CodePack;

use Solspace\Calendar\Library\CodePack\Components\AssetsFileComponent;
use Solspace\Calendar\Library\CodePack\Components\RoutesComponent;
use Solspace\Calendar\Library\CodePack\Components\TemplatesFileComponent;
use Solspace\Calendar\Library\CodePack\Exceptions\CodePackException;

class CodePack
{
    public const MANIFEST_NAME = 'manifest.json';
    public const DEFAULT_INSTALL_PREFIX = 'calendar-demo';
    public const INVALID_PREFIX = 'Enter a folder name using letters, numbers, hyphens, underscores, or dots. Start with a letter or number.';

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
        if (!preg_match('/\A[\pL\pN][\pL\pN._-]*\z/u', $prefix)) {
            throw new CodePackException(self::INVALID_PREFIX);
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
            $directories['templates'] = $this->templates->stage($prefix);
            $directories['assets'] = $this->assets->stage($prefix);
            // Stock 5.0.x hashes use the default path; the manifest records where to normalize custom paths.
            $legacyFingerprints = json_decode(
                file_get_contents(__DIR__.'/legacy-fingerprints.json'),
                true,
                flags: \JSON_THROW_ON_ERROR,
            );
            $reinstall = [];
            foreach ($directories as $component => $directory) {
                $reinstall[$component] = $directory->validate($allowReinstall, $legacyFingerprints[$component], $prefix);
            }
            $newRoutes = $this->routes->prepareInstall($prefix, \in_array(true, $reinstall, true));

            foreach ($directories as $component => $directory) {
                $directory->publish($reinstall[$component]);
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
