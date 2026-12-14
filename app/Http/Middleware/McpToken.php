<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;

/**
 * Accepts the server token from .env (full access, used by the FT sync) or an MCP token
 * made in admin, whose scopes decide which tools the caller sees.
 */
class McpToken
{
    public function handle(Request $request, Closure $next)
    {
        $plain = (string) $request->bearerToken();
        $server = (string) config('brand.mcp_token');

        if (strlen($server) >= 32 && hash_equals($server, $plain)) {
            $scopes = array_keys(ApiToken::SCOPES);
        } elseif ($token = ApiToken::findActive($plain, 'mcp')) {
            $token->touchUsed();
            $scopes = $token->scopes;
        } else {
            abort(401);
        }
        $request->attributes->set('mcp_scopes', $scopes);

        return $next($request);
    }
}
