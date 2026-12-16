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

    // Fingerprints of stock Calendar 5.0 release bundles installed at the default path.
    private const LEGACY_DEFAULT_FINGERPRINTS = [
        'templates' => [
            'ac476b4c700169c8659ad9bddd59aa42f6ddeb48cf627fc38a0937bf212c3a15', // 5.0.0–5.0.3
            'a623efff40bb85037991450ef4b8b5c5a7c837217b2a1717550f3ffcee22a4f9', // 5.0.4
            '20d863f08dde5b35d9e69bcb4788c557734cdc648e05dc6dd39a1759a780c294', // 5.0.5–5.0.12
            'f6294e5fe081f8ac8cefa3887f3d3751ed4e59e58eab88b0ff55d9e8fad62ffb', // 5.0.13–5.0.27
            '0e117840341e708617f0e505e80a590ae7931dcff4ad57040c62aa2fa4778f9d', // 5.0.28–5.0.34
        ],
        'assets' => [
            'f5655dfe84536a76dab97da9f09c9bc957fa0cb94cb68d2cfd78097d0ce13dbb', // 5.0.0–5.0.3
            '7e09e75b2285717e3f6003e1b951fd1e71803769001678a37d60f8fe6c1bca86', // 5.0.4
            '9281d5acf3ad003a0e5951a6f7a4dd180e4cedf21cd5d9a9d01047369a0863c0', // 5.0.5–5.0.27
            '08b2d3032828aac33b41e0cc79ac8c3f092dbfe2fe7e106cd8507a1f06d75dcd', // 5.0.28–5.0.34
        ],
    ];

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
            $directories['templates'] = $this->templates->stage($prefix);
            $directories['assets'] = $this->assets->stage($prefix);
            $legacyFingerprints = self::DEFAULT_INSTALL_PREFIX === $prefix ? self::LEGACY_DEFAULT_FINGERPRINTS : [];
            $reinstall = [];
            foreach ($directories as $component => $directory) {
                $reinstall[$component] = $directory->validate($allowReinstall, $legacyFingerprints[$component] ?? []);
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
