<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Event;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\RecentOrder;
use App\Models\SkinCheck;
use App\Services\SkinQuiz;
use App\Services\Track;
use App\Services\Wa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\Rule;

class SiteController extends Controller
{
    public const NEEDS = [
        'amura' => ['flek' => 'Flek dan noda', 'cerah' => 'Kulit kusam', 'lengkap' => 'Pagi sampai malam'],
        'reglow' => ['flek' => 'Ada flek', 'malam' => 'Rapi di malam hari', 'pagi' => 'Pagi buru-buru'],
    ];

    public function __construct()
    {
        // Real orders only, last 48 hours. Empty table means no notification at all.
        View::composer('layout', fn ($view) => $view->with('recentOrders', RecentOrder::where('ordered_at', '>=', now()->subHours(48))->latest('ordered_at')->limit(10)->get()));
    }

    public function home()
    {
        $bundles = Bundle::ranked()->load('guideSteps');

        return view('home', [
            'bundles' => $bundles,
            'products' => Product::published()->orderBy('position')->get(),
            'promos' => Promo::visible()->get(),
            'hasMetrics' => $bundles->contains(fn ($b) => $b->units_30d !== null),
            'hasRoutine' => $bundles->contains(fn ($b) => $b->hasLiveGuide()),
            'showGuide' => Setting::flag('home_guide'),
            'guided' => $bundles->filter(fn ($b) => $b->hasLiveGuide() && $b->guide_on_home)->values(),
            'guideProducts' => Product::all()->keyBy('slug'),
            'showBundles' => Setting::flag('home_bundles'),
            'showSkinCheck' => Setting::flag('skin_check'),
        ]);
    }

    public function bundles(Request $request)
    {
        $needs = self::NEEDS[config('brand.key')];
        $need = array_key_exists((string) $request->query('butuh'), $needs) ? $request->query('butuh') : null;
        $bundles = Bundle::ranked();

        return view('bundles', [
            'needs' => $needs,
            'need' => $need,
            'bundles' => $need ? $bundles->filter(fn ($b) => in_array($need, $b->needs ?? [])) : $bundles,
        ]);
    }

    public function bundle(string $slug)
    {
        $bundle = Bundle::where('slug', $slug)->where('published', true)->firstOrFail();

        return view($bundle->story ? 'story' : 'bundle', [
            'bundle' => $bundle,
            'others' => Bundle::ranked()->where('slug', '!=', $slug)->take(3),
        ]);
    }

    public function product(string $slug)
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();

        return view('product', [
            'product' => $product,
            'bundles' => Bundle::ranked()->filter(fn ($b) => in_array($slug, $b->product_slugs ?? [])),
        ]);
    }

    /** Old entry point: /cara-pakai and /cara-pakai?paket=slug go to the per-bundle guide. */
    public function routine(Request $request)
    {
        $bundles = $this->guided();
        abort_if($bundles->isEmpty(), 404);
        $bundle = $bundles->firstWhere('slug', $request->query('paket')) ?? $bundles->first();

        return redirect()->route('guide', $bundle->slug);
    }

    public function guide(string $slug)
    {
        $bundles = $this->guided();
        $bundle = $bundles->firstWhere('slug', $slug);
        abort_unless($bundle, 404);

        $steps = $bundle->guideSteps->groupBy('time_of_day');
        $times = collect(Bundle::TIMES)->filter(fn ($t) => $steps->has($t))->values();
        $hour = (int) now()->format('G');
        $nowTime = $hour < 11 ? 'pagi' : ($hour < 17 ? 'siang' : 'malam');

        return view('guide', [
            'bundles' => $bundles,
            'bundle' => $bundle,
            'steps' => $steps,
            'times' => $times,
            'current' => $times->contains($nowTime) ? $nowTime : $times->first(),
            'products' => Product::whereIn('slug', $bundle->guideSteps->pluck('product_slug')->filter()->unique())->get()->keyBy('slug'),
        ]);
    }

    private function guided()
    {
        return Bundle::ranked()->load('guideSteps', 'guideTips')->filter(fn ($b) => $b->hasLiveGuide())->values();
    }

    public function promos()
    {
        $counts = Bundle::where('published', true)->whereNotNull('promo_slug')
            ->selectRaw('promo_slug, count(*) as n')->groupBy('promo_slug')->pluck('n', 'promo_slug');

        return view('promos', ['promos' => Promo::visible()->get(), 'counts' => $counts]);
    }

    public function promo(string $slug)
    {
        $promo = Promo::visible()->where('slug', $slug)->firstOrFail();

        return view('promo', [
            'promo' => $promo,
            'bundles' => Bundle::ranked()->where('promo_slug', $slug)->values(),
            'products' => Product::all()->keyBy('slug'),
        ]);
    }

    public function skin()
    {
        abort_unless(config('brand.skin_quiz') && config('brand.key') === 'amura', 404);

        return view('skin', ['bundles' => Bundle::ranked()->keyBy('slug')]);
    }

    public function skinCheck(Request $request)
    {
        abort_unless(Setting::flag('skin_check'), 404);
        Track::log($request, 'skin_view');

        return view('cek-kulit', ['questions' => SkinQuiz::QUESTIONS]);
    }

    public function skinCheckSubmit(Request $request)
    {
        abort_unless(Setting::flag('skin_check'), 404);
        $answers = $request->validate(SkinQuiz::rules(), ['required' => 'Jawab ketiga pertanyaan dulu, ya.']);
        $bundle = SkinQuiz::bundle($answers, Bundle::ranked());
        $check = SkinCheck::create($answers + ['bundle_slug' => $bundle?->slug, 'cs' => session('cs'), 'src' => session('src')]);
        $request->session()->push('skin_checks', $check->id);

        return redirect()->route('skin_check.result', $check);
    }

    public function skinCheckResult(Request $request, SkinCheck $check)
    {
        abort_unless(Setting::flag('skin_check'), 404);
        abort_unless(in_array($check->id, $request->session()->get('skin_checks', []), true), 404);
        $answers = $check->only(['concern', 'skin', 'time']);
        $bundle = $check->bundle_slug ? Bundle::where('slug', $check->bundle_slug)->where('published', true)->first() : null;

        return view('cek-kulit-hasil', [
            'check' => $check,
            'bundle' => $bundle,
            'headline' => SkinQuiz::HEADLINES[$check->concern],
            'labels' => SkinQuiz::labels($answers),
            'note' => SkinQuiz::note($answers),
        ]);
    }

    public function order(string $slug)
    {
        $bundle = Bundle::where('slug', $slug)->where('published', true)->where('available', true)->firstOrFail();

        return view('order', ['bundle' => $bundle, 'agent' => Wa::agent(), 'message' => $this->message($bundle)]);
    }

    /** Logs the click, then hands off to WhatsApp. */
    public function wa(Request $request)
    {
        $input = $request->validate([
            'paket' => 'nullable|string|max:80',
            'produk' => 'nullable|string|max:80',
            'promo' => 'nullable|string|max:80',
            'catatan' => 'nullable|string|max:200',
            'cek' => 'nullable|integer',
        ]);

        $bundle = isset($input['paket']) ? Bundle::where('slug', $input['paket'])->where('published', true)->first() : null;
        $product = isset($input['produk']) ? Product::published()->where('slug', $input['produk'])->first() : null;
        $promo = isset($input['promo']) ? Promo::visible()->where('slug', $input['promo'])->first() : null;

        $message = match (true) {
            $bundle !== null => $this->message($bundle),
            $product !== null => "Halo kak, aku mau pesan {$product->name}. Harga di web ".rupiah($product->price).'.',
            $promo !== null => "Halo kak, aku mau tanya {$promo->title} ".brand_name().'.',
            default => 'Halo kak, aku mau tanya soal produk '.brand_name().'.',
        };

        if (! empty($input['catatan'])) {
            $message .= ' Catatan: '.$input['catatan'];
        }

        if (isset($input['cek']) && ! Track::skip($request)
            && in_array((int) $input['cek'], $request->session()->get('skin_checks', []), true)) {
            SkinCheck::whereKey($input['cek'])->update(['clicked_wa' => true]);
        }

        $this->logGoal($request, $bundle?->slug);

        return redirect()->away(Wa::url($message));
    }

    /**
     * Beacons from the browser: story chapter seen, page end (scroll depth and active
     * seconds), or a small interaction. Only rows of the caller's own visit are touched.
     */
    public function track(Request $request)
    {
        $data = $request->validate([
            'k' => 'nullable|in:chapter,end,ui',
            'pv' => 'nullable|integer',
            'bundle' => ['required_without:k', 'required_if:k,chapter', 'string', Rule::exists('bundles', 'slug')->where('published', true)],
            'chapter' => 'required_without:k|required_if:k,chapter|integer|min:1|max:12',
            'depth' => 'nullable|integer|in:0,25,50,75,100',
            'active' => 'nullable|integer|min:0|max:86400',
            'a' => 'nullable|in:slide,zoom,back,tab',
        ]);
        // Beacons only count inside a visit that a page view opened.
        [, $visit] = Track::skip($request) ? [null, null] : Track::ids($request, start: false);
        if (! $visit) {
            return response()->noContent();
        }

        $view = isset($data['pv']) ? Event::whereKey($data['pv'])->where('visit_id', $visit)->where('type', 'page')->first() : null;

        match ($data['k'] ?? 'chapter') {
            'chapter' => Track::log($request, 'chapter', ['bundle_slug' => $data['bundle'], 'chapter' => $data['chapter'], 'page' => $view?->page]),
            'end' => $view?->update([
                'depth' => max($view->depth ?? 0, $data['depth'] ?? 0),
                'active_s' => min(1800, max($view->active_s ?? 0, $data['active'] ?? 0)),
            ]),
            'ui' => isset($data['a']) ? Track::log($request, 'ui', ['detail' => $data['a'], 'page' => $view?->page, 'bundle_slug' => $view?->bundle_slug]) : null,
        };

        return response()->noContent();
    }

    /** The goal event: where the click came from and how long the visit took to get there. */
    private function logGoal(Request $request, ?string $bundle): void
    {
        if (Track::skip($request)) {
            return;
        }
        [, $visit] = Track::ids($request);
        $events = Event::where('visit_id', $visit)->orderBy('id')->get(['id', 'type', 'page', 'detail', 'bundle_slug', 'created_at']);
        $views = $events->where('type', 'page');
        $from = $views->last();
        $start = $events->firstWhere('type', 'visit')?->created_at ?? $events->first()?->created_at;

        Track::log($request, 'wa_click', [
            'bundle_slug' => $bundle,
            'page' => $from?->page,
            'detail' => $from?->detail,
            'meta' => [
                'secs' => $start ? (int) now()->diffInSeconds($start, true) : 0,
                'pages' => $views->count(),
                'bundles' => $views->where('page', 'bundle')->pluck('detail')->unique()->count(),
                'nth' => $events->where('type', 'wa_click')->count() + 1,
            ],
        ]);
    }

    private function message(Bundle $bundle): string
    {
        $code = $bundle->code ? " (kode {$bundle->code})" : '';
        $brand = config('brand.key') === 'reglow' ? 'Reglow ' : '';

        return "Halo kak, aku mau pesan paket {$brand}{$bundle->name}{$code}. Harga di web ".rupiah($bundle->currentPrice()).'.';
    }
}
