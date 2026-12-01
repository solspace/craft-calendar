<?php

namespace Solspace\Tests\Calendar\Bundles\Mcp;

use craft\services\Mcp;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Bundles\Mcp\BookingPrivacy;
use Solspace\Calendar\Elements\Db\BookingQuery;

/**
 * @internal
 *
 * @coversNothing
 */
class BookingPrivacyTest extends TestCase
{
    public function testGenericBookingQueriesAbortInStdioAndAuthenticatedMcp(): void
    {
        if (!class_exists(Mcp::class)) {
            self::markTestSkipped('Craft MCP requires Craft 5.12.');
        }

        $previous = \Craft::$app;
        $request = new class {
            public bool $console = true;
            public array $params = ['resave/elements'];

            public function getIsConsoleRequest(): bool
            {
                return $this->console;
            }

            public function getParams(): array
            {
                return $this->params;
            }
        };
        $mcp = new Mcp(['tokenScopes' => [Mcp::SCOPE_READ]]);
        \Craft::$app = new class($request, $mcp) {
            public function __construct(private object $request, private Mcp $mcp) {}

            public function getRequest(): object
            {
                return $this->request;
            }

            public function get(string $id): Mcp
            {
                return $this->mcp;
            }
        };

        try {
            $query = $this->getMockBuilder(BookingQuery::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
            $prepare = new \ReflectionMethod(BookingQuery::class, 'beforePrepare');
            self::assertFalse(BookingPrivacy::isMcpRequest());

            $request->params = ['mcp/serve', '--user=editor'];
            self::assertTrue(BookingPrivacy::isMcpRequest());
            self::assertFalse($prepare->invoke($query));

            $request->console = false;
            self::assertTrue(BookingPrivacy::isMcpRequest());
            self::assertFalse($prepare->invoke($query));
        } finally {
            \Craft::$app = $previous;
        }
    }
}
