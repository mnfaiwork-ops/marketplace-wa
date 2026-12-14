<?php

namespace App\Http\Middleware;

use App\Services\Track;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Remembers ?cs= / ?src= for the session and logs each page view inside the visit. */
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

        $view = null;
        if ($request->isMethod('GET')) {
            $slug = $request->route('slug');
            $view = Track::log($request, 'page', [
                'page' => $request->route()?->getName(),
                'detail' => is_string($slug) ? Str::limit($slug, 80, '') : null,
                'bundle_slug' => $request->routeIs('bundle', 'order') ? $slug : null,
            ]);
            $request->attributes->set('pv', $view?->id);
        }

        $response = $next($request);

        if ($view && $response->getStatusCode() !== 200) {
            $view->delete();
        }

        return $response;
    }
}
