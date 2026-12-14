<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class McpToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) config('brand.mcp_token');
        // An unset or short token keeps the endpoint closed.
        abort_unless(strlen($token) >= 32 && hash_equals($token, (string) $request->bearerToken()), 401);

        return $next($request);
    }
}
