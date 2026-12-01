<?php

namespace Solspace\Calendar\Bundles\Mcp;

use craft\controllers\McpController;
use craft\services\Mcp;

final class BookingPrivacy
{
    public static function isMcpRequest(): bool
    {
        if (!class_exists(Mcp::class)) {
            return false;
        }

        $app = \Craft::$app;
        $request = $app->getRequest();
        if ($request->getIsConsoleRequest()) {
            return 'mcp/serve' === trim($request->getParams()[0] ?? '', '/');
        }

        $mcp = $app->get('mcp');

        return null !== $mcp->tokenScopes
            || ($app->controller instanceof McpController && 'public' === $app->controller->action?->id)
            || ['mcp/public', []] === $mcp->getSettings()->requestRoute($request);
    }
}
