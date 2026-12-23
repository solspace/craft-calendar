<?php

namespace Solspace\Tests\Unit\Calendar\Library\CodePack;

use craft\console\Application;
use craft\services\Path;
use craft\services\ProjectConfig;
use craft\services\Routes;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Library\CodePack\CodePack;
use Solspace\Calendar\Library\CodePack\Components\InstallDirectory;
use Solspace\Calendar\Library\CodePack\Exceptions\CodePackException;
use Symfony\Component\Filesystem\Filesystem;
use yii\base\Component;

/**
 * @internal
 *
 * @coversNothing
 */
class CodePackInstallTest extends TestCase
{
    private string $root;
    private Filesystem $filesystem;
    private mixed $originalApp;
    private mixed $originalDocumentRoot;
    private array $routes = [];
    private bool $failSavingRoute = false;

    protected function setUp(): void
    {
        if (!class_exists(\Yii::class)) {
            require \dirname((new \ReflectionClass(Component::class))->getFileName()).'/../Yii.php';
        }
        if (!class_exists(\Craft::class)) {
            require \dirname((new \ReflectionClass(\craft\base\Component::class))->getFileName()).'/../Craft.php';
        }

        $this->originalApp = \Craft::$app;
        $this->originalDocumentRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;
        $this->filesystem = new Filesystem();
        $this->root = sys_get_temp_dir().'/calendar-codepack-'.bin2hex(random_bytes(8));
        $this->filesystem->mkdir([$this->root.'/package/templates', $this->root.'/package/assets', $this->root.'/public']);
        $_SERVER['DOCUMENT_ROOT'] = $this->root.'/public';

        $this->filesystem->dumpFile($this->root.'/package/manifest.json', '{"package_name":"Demo","package_desc":"Fixture","package_version":"1.0","vendor":"Solspace","vendor_url":"https://example.com","docs_url":"https://example.com"}');
        $this->filesystem->dumpFile($this->root.'/package/routes.json', '[{"urlParts":["calendar"],"template":"/index"}]');
        $this->filesystem->dumpFile($this->root.'/package/templates/index.twig', 'Demo template');
        $this->filesystem->dumpFile($this->root.'/package/assets/demo.css', '.demo { color: black; }');

        $path = $this->createMock(Path::class);
        $path->method('getSiteTemplatesPath')->willReturn($this->root.'/templates');
        $projectConfig = $this->createMock(ProjectConfig::class);
        $projectConfig->method('get')->with(ProjectConfig::PATH_ROUTES)->willReturnCallback(fn () => $this->routes);
        $routes = $this->createMock(Routes::class);
        $routes->method('saveRoute')->willReturnCallback(function (array $parts, string $template, ?string $siteUid, string $uid): string {
            $this->routes[$uid] = ['uriParts' => $parts, 'template' => $template, 'siteUid' => $siteUid];
            if ($this->failSavingRoute) {
                throw new \RuntimeException('Simulated route installation failure.');
            }

            return $uid;
        });
        $routes->method('deleteRouteByUid')->willReturnCallback(function (string $uid): bool {
            unset($this->routes[$uid]);

            return true;
        });
        $app = $this->getMockBuilder(Application::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getPath', 'getProjectConfig', 'getRoutes', 'getRuntimePath'])
            ->getMock()
        ;
        $app->method('getPath')->willReturn($path);
        $app->method('getProjectConfig')->willReturn($projectConfig);
        $app->method('getRoutes')->willReturn($routes);
        $app->method('getRuntimePath')->willReturn($this->root.'/runtime');
        \Craft::$app = $app;
    }

    protected function tearDown(): void
    {
        \Craft::$app = $this->originalApp;
        if (null === $this->originalDocumentRoot) {
            unset($_SERVER['DOCUMENT_ROOT']);
        } else {
            $_SERVER['DOCUMENT_ROOT'] = $this->originalDocumentRoot;
        }
        $this->filesystem->remove($this->root);
    }

    public function testReinstallUpdatesOwnedFilesAndKeepsExistingDemoRoutes(): void
    {
        $installer = new CodePack($this->root.'/package');
        $installer->install('calendar-demo');
        $routes = $this->routes;
        self::assertTrue($installer->hasInstallDestination('calendar-demo'));
        $this->filesystem->dumpFile($this->root.'/package/templates/index.twig', 'Updated example');

        (new CodePack($this->root.'/package'))->install('calendar-demo', true);

        self::assertSame('Updated example', file_get_contents($this->root.'/templates/calendar-demo/index.twig'));
        self::assertSame($routes, $this->routes);
    }

    public function testReinstallPreservesModifiedDemoFilesAndRoutes(): void
    {
        $installer = new CodePack($this->root.'/package');
        $installer->install('calendar-demo');
        $routes = $this->routes;
        $template = $this->root.'/templates/calendar-demo/index.twig';
        $this->filesystem->dumpFile($template, 'Edited by the site owner');

        $this->expectException(CodePackException::class);
        $this->expectExceptionMessage('unrecognized or modified files');

        try {
            $installer->install('calendar-demo', true);
        } finally {
            self::assertSame('Edited by the site owner', file_get_contents($template));
            self::assertSame($routes, $this->routes);
        }
    }

    public function testIdenticalLegacyInstallCanBeRecognizedWithoutMarkers(): void
    {
        $installer = new CodePack($this->root.'/package');
        $installer->install('calendar-demo');
        $this->filesystem->remove([
            $this->root.'/templates/calendar-demo/.calendar-demo.sha256',
            $this->root.'/public/assets/calendar-demo/.calendar-demo.sha256',
        ]);

        $installer->install('calendar-demo', true);

        self::assertFileExists($this->root.'/templates/calendar-demo/.calendar-demo.sha256');
        self::assertCount(1, $this->routes);
    }

    public function testBundledV6DemoCanBeInstalledAndReinstalled(): void
    {
        $installer = new CodePack(__DIR__.'/../../../src/codepack');
        $prefix = 'booking-demo.v6';
        $installer->install($prefix);
        $routes = $this->routes;
        $destination = $this->root.'/templates/'.$prefix;

        self::assertFileExists($destination.'/bootstrap/manage-booking.twig');
        self::assertFileExists($destination.'/tailwind/manage-booking.twig');
        self::assertStringContainsString($prefix.'/_manage-booking', file_get_contents($destination.'/bootstrap/manage-booking.twig'));
        self::assertCount(20, $routes);

        $installer->install($prefix, true);
        self::assertSame($routes, $this->routes);
    }

    /** @dataProvider legacyInstallCases */
    public function testLegacyFingerprintDoesNotBypassReinstallChecks(
        bool $confirmReinstall,
        bool $modified,
        bool $hasInvalidMarker,
        bool $accepted,
    ): void {
        $root = $this->root.'/templates';
        $destination = $root.'/calendar-demo';
        $marker = $destination.'/.calendar-demo.sha256';
        $original = new InstallDirectory($root, 'calendar-demo');
        $this->filesystem->dumpFile($original->getStagingPath().'/index.twig', 'Old bundled template');
        self::assertFalse($original->validate(false));
        $original->publish(false);
        $legacyFingerprint = file_get_contents($marker);
        self::assertIsString($legacyFingerprint);
        $this->filesystem->remove($marker);

        if ($modified) {
            $this->filesystem->dumpFile($destination.'/index.twig', 'Customized template');
        }
        if ($hasInvalidMarker) {
            $this->filesystem->dumpFile($marker, 'invalid marker');
        }

        $update = new InstallDirectory($root, 'calendar-demo');
        $this->filesystem->dumpFile($update->getStagingPath().'/index.twig', 'New bundled template');

        if (!$accepted) {
            $this->expectException(CodePackException::class);
        }

        try {
            self::assertTrue($update->validate($confirmReinstall, [$legacyFingerprint => []]));
            $update->publish(true);
            self::assertSame('New bundled template', file_get_contents($destination.'/index.twig'));
            self::assertFileExists($marker);
        } finally {
            $update->discard(true);
            if (!$accepted) {
                self::assertSame($modified ? 'Customized template' : 'Old bundled template', file_get_contents($destination.'/index.twig'));
            }
        }
    }

    public static function legacyInstallCases(): array
    {
        return [
            'confirmed exact stock install' => [true, false, false, true],
            'missing confirmation' => [false, false, false, false],
            'customized template' => [true, true, false, false],
            'invalid existing marker' => [true, false, true, false],
        ];
    }

    public function testLegacyFingerprintNormalizesOnlyExpectedCustomPathLocations(): void
    {
        $root = $this->root.'/templates';
        $prefix = 'custom/demo';
        $destination = $root.'/'.$prefix;
        $template = '<a href="/calendar-demo/events">Calendar</a>{% set baseUrlSegments = 1 %}';
        $fingerprint = hash('sha256', json_encode(['index.twig' => hash('sha256', $template)], \JSON_THROW_ON_ERROR));
        $legacy = [$fingerprint => [
            'index.twig' => [
                'prefix' => [strpos($template, 'calendar-demo')],
                'depth' => [strpos($template, '1 %}')],
            ],
        ]];
        $this->filesystem->dumpFile($destination.'/index.twig', str_replace(
            ['calendar-demo', '1 %}'],
            [$prefix, '2 %}'],
            $template,
        ));

        $update = new InstallDirectory($root, $prefix);

        try {
            $this->filesystem->dumpFile($update->getStagingPath().'/index.twig', 'New template');
            self::assertTrue($update->validate(true, $legacy, $prefix));
            file_put_contents($destination.'/index.twig', 'Site owner changes', \FILE_APPEND);
            $this->expectException(CodePackException::class);
            $update->validate(true, $legacy, $prefix);
        } finally {
            $update->discard();
        }
    }

    public function testExistingUnrelatedRouteStopsInstallation(): void
    {
        $installer = new CodePack($this->root.'/package');
        $this->routes['existing'] = ['uriParts' => ['calendar-demo/calendar'], 'template' => 'site/calendar'];

        $this->expectException(CodePackException::class);
        $this->expectExceptionMessage('A CodePack route already exists.');

        try {
            $installer->install('calendar-demo', true);
        } finally {
            self::assertFalse($installer->hasInstallDestination('calendar-demo'));
            self::assertSame('site/calendar', $this->routes['existing']['template']);
        }
    }

    public function testRouteFailureRollsBackFilesAndAllowsRetry(): void
    {
        $installer = new CodePack($this->root.'/package');
        $this->failSavingRoute = true;

        try {
            $installer->install('calendar-demo');
            self::fail('The simulated route failure should abort installation.');
        } catch (CodePackException) {
            self::assertFalse($installer->hasInstallDestination('calendar-demo'));
            self::assertSame([], $this->routes);
        }

        $this->failSavingRoute = false;
        $installer->install('calendar-demo');
        self::assertTrue($installer->hasInstallDestination('calendar-demo'));
        self::assertCount(1, $this->routes);
    }

    public function testRouteFailureDuringReinstallRestoresPreviousFiles(): void
    {
        $installer = new CodePack($this->root.'/package');
        $installer->install('calendar-demo');
        $originalRoutes = $this->routes;
        $this->filesystem->dumpFile($this->root.'/package/templates/index.twig', 'Updated example');
        $this->filesystem->dumpFile($this->root.'/package/assets/demo.css', '.demo { color: white; }');
        $this->filesystem->dumpFile($this->root.'/package/routes.json', '[{"urlParts":["calendar"],"template":"/index"},{"urlParts":["new"],"template":"/new"}]');
        $this->failSavingRoute = true;

        $this->expectException(CodePackException::class);

        try {
            (new CodePack($this->root.'/package'))->install('calendar-demo', true);
        } finally {
            self::assertSame('Demo template', file_get_contents($this->root.'/templates/calendar-demo/index.twig'));
            self::assertSame('.demo { color: black; }', file_get_contents($this->root.'/public/assets/calendar-demo/demo.css'));
            self::assertSame($originalRoutes, $this->routes);
        }
    }
}
