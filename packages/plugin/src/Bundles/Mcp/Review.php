<?php

namespace Solspace\Calendar\Bundles\Mcp;

use craft\db\Query;
use craft\db\Table;
use craft\helpers\Json;
use Mcp\Exception\ToolCallException;

final class Review
{
    /** @internal Run a preview or apply exactly the reviewed proposal as the same actor. */
    public static function run(string $operation, array $proposal, array $preview, ?string $token, callable $apply): array
    {
        $app = \Craft::$app;
        $cache = $app->getCache();
        $digest = hash_hmac('sha256', Json::encode([$app->getUser()->getId(), $operation, $proposal]), $app->getConfig()->getGeneral()->securityKey);
        if (null === $token) {
            $token = bin2hex(random_bytes(24));
            if (!$cache->set(['calendar-mcp-review', $token], $digest, 600)) {
                throw new ToolCallException('Could not store the preview. Try again.');
            }

            return ['confirmationToken' => $token, ...$preview];
        }
        if (!preg_match('/^[a-f0-9]{48}$/D', $token)) {
            throw new ToolCallException('Preview the change again for a valid confirmation token.');
        }

        $key = ['calendar-mcp-review', $token];
        $mutex = $app->getMutex();
        $lock = 'calendar-mcp-review-'.$token;
        if (!$mutex->acquire($lock, 0)) {
            throw new ToolCallException('This change is already being applied.');
        }

        try {
            if ($cache->get($key) !== $digest) {
                throw new ToolCallException('The preview expired, was used, or the proposed change no longer matches. Preview it again.');
            }
            $result = $apply();
            $cache->delete($key);

            return $result;
        } finally {
            $mutex->release($lock);
        }
    }

    /** Match the row-lock order used by native element saves and booking history. */
    public static function lockElement(int $id, callable $operation): array
    {
        $db = \Craft::$app->getDb();

        return $db->transaction(static function () use ($db, $id, $operation): array {
            if (\in_array($db->getDriverName(), ['mysql', 'pgsql'], true)) {
                $command = (new Query())->select(['id'])->from(Table::ELEMENTS)->where(['id' => $id])->createCommand($db);
                $db->createCommand($command->getSql().' FOR UPDATE', $command->params)->queryScalar();
            }

            return $operation();
        });
    }
}
