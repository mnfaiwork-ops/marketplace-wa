<?php

namespace App\Services;

use App\Models\Event;

class Stats
{
    public static function summary(int $days = 7): array
    {
        $since = Event::where('created_at', '>=', now()->subDays($days));
        $count = fn (string $type) => (clone $since)->where('type', $type);

        return [
            'days' => $days,
            'visits' => $count('visit')->count(),
            'wa_clicks' => $count('wa_click')->count(),
            'wa_by_bundle' => $count('wa_click')->whereNotNull('bundle_slug')->selectRaw('bundle_slug, count(*) as n')->groupBy('bundle_slug')->orderByDesc('n')->pluck('n', 'bundle_slug')->all(),
            'story' => $count('chapter')->selectRaw('bundle_slug, chapter, count(*) as n')->groupBy('bundle_slug', 'chapter')->orderBy('bundle_slug')->orderBy('chapter')->get()
                ->map(fn ($r) => ['bundle' => $r->bundle_slug, 'chapter' => $r->chapter, 'views' => (int) $r->n])->all(),
            'by_link' => (clone $since)->whereIn('type', ['visit', 'wa_click'])
                ->selectRaw("coalesce(cs, src, '-') as link, count(*) filter (where type = 'visit') as visits, count(*) filter (where type = 'wa_click') as clicks")
                ->groupByRaw("coalesce(cs, src, '-')")->get()
                ->mapWithKeys(fn ($r) => [$r->link => ['visits' => (int) $r->visits, 'clicks' => (int) $r->clicks]])->all(),
        ];
    }
}
