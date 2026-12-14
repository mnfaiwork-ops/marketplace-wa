<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TokenAuth
{
    public function handle(Request $request, Closure $next, string $kind): Response
    {
        $token = ApiToken::findActive($request->bearerToken(), $kind);
        if (! $token) {
            return response()->json(['message' => 'Token tidak valid, dicabut, atau sudah lewat masa berlaku.'], 401)
                ->header('WWW-Authenticate', 'Bearer');
        }
        $token->touchUsed();
        $request->attributes->set('token', $token);

        return $next($request);
    }
}
