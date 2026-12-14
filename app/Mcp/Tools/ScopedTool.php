<?php

namespace App\Mcp\Tools;

use Laravel\Mcp\Server\Tool;

/**
 * Over HTTP, McpToken always sets mcp_scopes, so a tool is listed and callable only when the token
 * carries its scope. Without that attribute the call comes from code (tests, artisan), not a client.
 */
abstract class ScopedTool extends Tool
{
    protected string $scope;

    public function shouldRegister(): bool
    {
        $scopes = request()->attributes->get('mcp_scopes');

        return $scopes === null || in_array($this->scope, $scopes, true);
    }
}
