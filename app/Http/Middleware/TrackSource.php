<?php

namespace App\Http\Middleware;

use App\Models\Event;
use Closure;
use Illuminate\Http\Request;

/** Remembers ?cs= / ?src= for the session and counts one visit per session. */
class TrackSource
{
    public function handle(Request $request, Closure $next)
    {
        foreach (['cs', 'src'] as $key) {
            $value = $request->query($key);
            if (is_string($value) && preg_match('/^[A-Za-z0-9_-]{1,40}$/', $value)) {
                $request->session()->put($key, $value);
            }
        }

        $response = $next($request);

        if ($request->isMethod('GET') && $response->getStatusCode() === 200 && ! $request->session()->has('visited') && ! $this->isBot($request)) {
            $request->session()->put('visited', true);
            Event::create(['type' => 'visit', 'cs' => session('cs'), 'src' => session('src')]);
        }

        return $response;
    }

    private function isBot(Request $request): bool
    {
        return (bool) preg_match('/bot|crawl|spider|preview|facebookexternalhit|whatsapp\//i', (string) $request->userAgent());
    }
}
