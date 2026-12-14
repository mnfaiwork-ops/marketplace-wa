<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Anonymous device and visit ids. The device cookie is random and lives about a year;
 * the visit cookie ends after 30 minutes without a request. No IP, phone or name is kept.
 */
class Track
{
    public const DEVICE = 'did';

    public const VISIT = 'vid';

    public const VISIT_MINUTES = 30;

    public static function skip(Request $request): bool
    {
        return Auth::check() || (bool) preg_match('/bot|crawl|spider|preview|facebookexternalhit|whatsapp\/|headless|curl\/|wget|python-|go-http/i', (string) $request->userAgent());
    }

    public static function deviceType(Request $request): string
    {
        $ua = (string) $request->userAgent();

        return match (true) {
            (bool) preg_match('/ipad|tablet|android(?!.*mobile)/i', $ua) => 'tablet',
            (bool) preg_match('/mobi|android|iphone/i', $ua) => 'mobile',
            default => 'desktop',
        };
    }

    /**
     * Returns [deviceId, visitId] and slides the visit window. With $start, a missing
     * visit opens a new one and logs a `visit` event; without it, returns nulls.
     */
    public static function ids(Request $request, bool $start = true): array
    {
        if ($request->attributes->has('track.ids')) {
            return $request->attributes->get('track.ids');
        }

        $device = self::uuid($request->cookie(self::DEVICE));
        $visit = self::uuid($request->cookie(self::VISIT));

        if (! $visit && ! $start) {
            return [null, null];
        }

        $returning = $device !== null;
        $device ??= (string) Str::uuid();

        if (! $visit) {
            $visit = (string) Str::uuid();
            $last = $returning ? Event::where('device_id', $device)->where('type', 'visit')->max('created_at') : null;
            Event::create(self::base($request, $device, $visit) + [
                'type' => 'visit',
                'meta' => ['returning' => $returning, 'gap_days' => $last ? (int) now()->diffInDays($last, true) : null],
            ]);
        }

        Cookie::queue(Cookie::make(self::DEVICE, $device, 60 * 24 * 400, null, null, null, true, false, 'lax'));
        Cookie::queue(Cookie::make(self::VISIT, $visit, self::VISIT_MINUTES, null, null, null, true, false, 'lax'));
        $request->attributes->set('track.ids', [$device, $visit]);

        return [$device, $visit];
    }

    /** Logs an event inside the current visit. Returns null for bots and admins. */
    public static function log(Request $request, string $type, array $attrs = []): ?Event
    {
        if (self::skip($request)) {
            return null;
        }
        [$device, $visit] = self::ids($request);

        return Event::create(self::base($request, $device, $visit) + ['type' => $type] + $attrs);
    }

    private static function base(Request $request, string $device, string $visit): array
    {
        return [
            'device_id' => $device,
            'visit_id' => $visit,
            'device' => self::deviceType($request),
            'cs' => session('cs'),
            'src' => session('src'),
            'created_at' => now(),
        ];
    }

    private static function uuid(mixed $value): ?string
    {
        return is_string($value) && Str::isUuid($value) ? $value : null;
    }
}
