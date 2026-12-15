<?php

namespace App\Services;

use App\Models\Event;
use App\Models\SkinCheck;
use Illuminate\Support\Facades\DB;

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

    public static function skinCheck(int $days = 7): array
    {
        $since = now()->subDays($days);
        $checks = SkinCheck::where('created_at', '>=', $since);
        $top = (clone $checks)->selectRaw('concern, count(*) as n')->groupBy('concern')->orderByDesc('n')->first();

        return [
            'views' => Event::where('type', 'skin_view')->where('created_at', '>=', $since)->count(),
            'done' => (clone $checks)->count(),
            'wa' => (clone $checks)->where('clicked_wa', true)->count(),
            'top' => $top ? SkinQuiz::QUESTIONS['concern'][1][$top->concern].' ('.$top->n.')' : null,
        ];
    }

    /** Route names grouped into funnel steps. A visit counts at the furthest step it reached. */
    public const STEPS = [
        1 => 'Masuk web',
        2 => 'Lihat pilihan',
        3 => 'Buka detail paket',
        4 => 'Buka form pesan',
        5 => 'Klik WhatsApp',
    ];

    public const PAGES = [
        'home' => 'Home',
        'bundles' => 'Daftar paket',
        'bundle' => 'Detail paket',
        'order' => 'Form pesan',
        'product' => 'Produk',
        'promos' => 'Daftar promo',
        'promo' => 'Detail promo',
        'routine' => 'Cara pakai',
        'guide' => 'Cara pakai',
        'skin' => 'Pilih kebutuhan',
        'skin_check' => 'Cek kulit',
        'skin_check.result' => 'Hasil cek kulit',
    ];

    private const STAGE_SQL = "case when type = 'wa_click' then 5 when page = 'order' then 4
        when page in ('bundle', 'product') or type = 'chapter' then 3
        when page in ('bundles', 'promos', 'promo', 'skin', 'skin_check', 'skin_check.result', 'routine', 'guide') then 2 else 1 end";

    /** Device, visit, drop-off and goal numbers for the Analitik page. */
    public static function analytics(int $days = 7): array
    {
        $since = now()->subDays($days);
        $visits = "with v as (
                select visit_id, device_id, device, coalesce(cs, src, '-') as link, coalesce((meta->>'returning')::boolean, false) as returning
                from events where type = 'visit' and created_at >= ?
            ), s as (
                select e.visit_id, max(".self::STAGE_SQL.") as stage, count(*) filter (where e.type = 'page') as pages
                from events e join v on v.visit_id = e.visit_id group by e.visit_id
            )";

        $totals = DB::selectOne("$visits select count(distinct v.device_id) as devices, count(*) as visits,
                count(distinct v.device_id) filter (where v.returning) as returning,
                count(*) filter (where s.stage = 5) as converted,
                count(*) filter (where s.pages <= 1 and s.stage < 5) as bounced
            from v join s on s.visit_id = v.visit_id", [$since]);

        $stages = collect(DB::select("$visits select stage, count(*) as n from s group by stage", [$since]))->pluck('n', 'stage');
        $funnel = collect(self::STEPS)->map(fn ($label, $k) => ['label' => $label, 'n' => (int) $stages->filter(fn ($n, $stage) => $stage >= $k)->sum()]);

        $segment = fn (string $col) => collect(DB::select("$visits select v.$col as key, count(*) as visits,
                count(*) filter (where s.stage >= 3) as detail, count(*) filter (where s.stage = 5) as wa
            from v join s on s.visit_id = v.visit_id group by v.$col order by visits desc", [$since]))
            ->map(fn ($r) => ['key' => $r->key, 'visits' => (int) $r->visits, 'detail' => (int) $r->detail, 'wa' => (int) $r->wa]);

        $exits = collect(DB::select("$visits select page, count(*) as n from (
                select distinct on (e.visit_id) e.visit_id, e.page from events e
                join s on s.visit_id = e.visit_id and s.stage < 5
                where e.type = 'page' order by e.visit_id, e.id desc
            ) last group by page order by n desc", [$since]))->pluck('n', 'page')->map(fn ($n) => (int) $n);

        $pages = collect(DB::select("select page, count(*) as views,
                count(*) filter (where depth >= 50) as half, count(*) filter (where depth = 100) as full,
                count(depth) as measured,
                percentile_cont(0.5) within group (order by active_s) as median_s
            from events where type = 'page' and created_at >= ? group by page order by views desc", [$since]))
            ->map(fn ($r) => ['page' => $r->page, 'views' => (int) $r->views, 'measured' => (int) $r->measured,
                'half' => (int) $r->half, 'full' => (int) $r->full, 'median_s' => $r->median_s === null ? null : (int) round($r->median_s)]);

        $clicks = "from events where type = 'wa_click' and visit_id is not null and created_at >= ?";
        $goal = DB::selectOne("select count(*) as n, percentile_cont(0.5) within group (order by (meta->>'secs')::int) as median_s,
                count(*) filter (where (meta->>'nth')::int = 1) as first $clicks", [$since]);

        return [
            'days' => $days,
            'devices' => (int) $totals->devices,
            'visits' => (int) $totals->visits,
            'returning' => (int) $totals->returning,
            'converted' => (int) $totals->converted,
            'bounced' => (int) $totals->bounced,
            'funnel' => $funnel->values()->all(),
            'by_link' => $segment('link')->all(),
            'by_device' => $segment('device')->all(),
            'exits' => $exits->all(),
            'pages' => $pages->all(),
            'goal' => [
                'clicks' => (int) $goal->n,
                'first' => (int) $goal->first,
                'median_s' => $goal->median_s === null ? null : (int) round($goal->median_s),
                'from' => collect(DB::select("select coalesce(page, '-') as page, count(*) as n $clicks group by 1 order by n desc", [$since]))->pluck('n', 'page')->map(fn ($n) => (int) $n)->all(),
                'by_bundles' => collect(DB::select("select least((meta->>'bundles')::int, 2) as k, count(*) as n $clicks group by 1 order by 1", [$since]))->pluck('n', 'k')->map(fn ($n) => (int) $n)->all(),
                'by_bundle' => collect(DB::select("select bundle_slug, count(*) as n $clicks and bundle_slug is not null group by 1 order by n desc", [$since]))->pluck('n', 'bundle_slug')->map(fn ($n) => (int) $n)->all(),
            ],
        ];
    }
}
