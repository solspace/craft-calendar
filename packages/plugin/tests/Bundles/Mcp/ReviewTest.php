<?php

namespace Solspace\Tests\Calendar\Bundles\Mcp;

use Mcp\Exception\ToolCallException;
use PHPUnit\Framework\TestCase;
use Solspace\Calendar\Bundles\Mcp\Review;
use yii\caching\ArrayCache;

/**
 * @internal
 *
 * @coversNothing
 */
class ReviewTest extends TestCase
{
    public function testConfirmationCannotBeUsedForAnotherActorOrProposalOrReplayed(): void
    {
        if (!class_exists(ToolCallException::class)) {
            self::markTestSkipped('Craft MCP requires Craft 5.12.');
        }

        $previous = \Craft::$app;
        $app = new class {
            public int $actor = 1;

            public function __construct(private readonly ArrayCache $cache = new ArrayCache()) {}

            public function getCache(): ArrayCache
            {
                return $this->cache;
            }

            public function getUser(): object
            {
                return $this;
            }

            public function getId(): int
            {
                return $this->actor;
            }

            public function getConfig(): object
            {
                return $this;
            }

            public function getGeneral(): object
            {
                return (object) ['securityKey' => 'calendar-test-key'];
            }

            public function getMutex(): object
            {
                return new class {
                    public function acquire(): bool
                    {
                        return true;
                    }

                    public function release(): void {}
                };
            }
        };
        \Craft::$app = $app;

        try {
            $writes = 0;
            $apply = static function () use (&$writes): array {
                return ['writes' => ++$writes];
            };
            $preview = Review::run('schedule', ['event' => 1], ['proposed' => true], null, $apply);
            $token = $preview['confirmationToken'];
            self::assertTrue($preview['proposed']);
            self::assertSame(0, $writes);

            $app->actor = 2;
            $this->assertRejected($token, ['event' => 1], $apply);
            $app->actor = 1;
            $this->assertRejected($token, ['event' => 2], $apply);

            self::assertSame(['writes' => 1], Review::run('schedule', ['event' => 1], [], $token, $apply));
            $this->assertRejected($token, ['event' => 1], $apply);
            self::assertSame(1, $writes);
        } finally {
            \Craft::$app = $previous;
        }
    }

    private function assertRejected(string $token, array $proposal, callable $apply): void
    {
        try {
            Review::run('schedule', $proposal, [], $token, $apply);
            self::fail('Expected confirmation to be rejected.');
        } catch (ToolCallException $exception) {
            self::assertStringContainsString('Preview it again', $exception->getMessage());
        }
    }
}
