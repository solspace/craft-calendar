<?php

namespace Solspace\Tests\Unit\Calendar\Library\CodePack;

use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Library\CodePack\CodePack;
use Solspace\Calendar\Library\CodePack\Exceptions\CodePackException;

/**
 * @internal
 *
 * @coversNothing
 */
class CodePackTest extends TestCase
{
    /**
     * @dataProvider validPrefixDataProvider
     */
    public function testValidInstallPrefixesRemainUnchanged(string $prefix): void
    {
        self::assertSame($prefix, CodePack::getValidatedPrefix($prefix));
    }

    public function validPrefixDataProvider(): array
    {
        return [
            ['calendar-demo'],
            ['calendar_demo'],
            ['Calendar123'],
            ['examples/calendar-demo'],
        ];
    }

    /**
     * @dataProvider invalidPrefixDataProvider
     */
    public function testUnsafeInstallPrefixesAreRejected(string $prefix): void
    {
        $this->expectException(CodePackException::class);

        CodePack::getValidatedPrefix($prefix);
    }

    public function invalidPrefixDataProvider(): array
    {
        return [
            [''],
            ['/'],
            ['///'],
            ['/calendar-demo'],
            ['calendar-demo/'],
            ['calendar//demo'],
            ['../calendar-demo'],
            ['calendar demo'],
            ['calendar.demo'],
        ];
    }
}
