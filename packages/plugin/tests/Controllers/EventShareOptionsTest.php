<?php

namespace Solspace\Tests\Unit\Calendar\Controllers;

use craft\config\GeneralConfig;
use craft\services\Config;
use craft\web\Application;
use craft\web\Request;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Controllers\EventsController;
use Solspace\Calendar\Elements\Event;
use yii\base\Component;

/**
 * @internal
 *
 * @coversNothing
 */
class EventShareOptionsTest extends TestCase
{
    /** @dataProvider siteVisibility */
    public function testSharingUsesVisibilityOnTheSelectedSite(bool $enabledForSite): void
    {
        if (!class_exists(\Yii::class)) {
            require \dirname((new \ReflectionClass(Component::class))->getFileName()).'/../Yii.php';
        }
        if (!class_exists(\Craft::class)) {
            require \dirname((new \ReflectionClass(\craft\base\Component::class))->getFileName()).'/../Craft.php';
        }

        $originalApp = \Craft::$app;
        $originalWebAlias = \Craft::getAlias('@web', false);
        $request = $this->createMock(Request::class);
        $request->method('getIsCpRequest')->willReturn(true);
        $request->method('getScriptUrl')->willReturn('/index.php');
        $config = $this->createMock(Config::class);
        $config->method('getGeneral')->willReturn(GeneralConfig::create());
        $app = $this->getMockBuilder(Application::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getRequest', 'getConfig', 'getIsInitialized'])
            ->getMock()
        ;
        $app->method('getRequest')->willReturn($request);
        $app->method('getConfig')->willReturn($config);
        $app->method('getIsInitialized')->willReturn(false);
        \Craft::$app = $app;
        \Craft::setAlias('@web', 'https://calendar.test');

        try {
            $publicUrl = 'https://calendar.test/events/workshop';
            $event = $this->getMockBuilder(Event::class)
                ->disableOriginalConstructor()
                ->onlyMethods(['getUrl'])
                ->getMock()
            ;
            $event->method('getUrl')->willReturn($publicUrl);
            $event->id = 42;
            $event->siteId = 5;
            $event->enabled = true;
            $event->setEnabledForSite($enabledForSite);

            $controller = (new \ReflectionClass(EventsController::class))->newInstanceWithoutConstructor();
            $options = (new \ReflectionMethod(EventsController::class, 'getEventShareOptions'))->invoke($controller, $event);

            self::assertSame(!$enabledForSite, $options['shareRequiresToken']);
            if ($enabledForSite) {
                self::assertSame($publicUrl, $options['shareUrl']);

                return;
            }

            self::assertStringContainsString('/calendar/events/share-event', $options['shareUrl']);
            parse_str(parse_url($options['shareUrl'], \PHP_URL_QUERY), $params);
            self::assertSame('42', $params['eventId']);
            self::assertSame('5', $params['siteId']);
        } finally {
            \Craft::setAlias('@web', false === $originalWebAlias ? null : $originalWebAlias);
            \Craft::$app = $originalApp;
        }
    }

    public static function siteVisibility(): array
    {
        return [
            'globally enabled and disabled on the selected site' => [false],
            'globally enabled and enabled on the selected site' => [true],
        ];
    }
}
