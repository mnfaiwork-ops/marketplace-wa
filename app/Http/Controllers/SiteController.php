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
use App\Services\Wa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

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
        $bundles = Bundle::ranked();

        return view('home', [
            'bundles' => $bundles,
            'products' => Product::orderBy('position')->get(),
            'promos' => Promo::visible()->get(),
            'hasMetrics' => $bundles->contains(fn ($b) => $b->units_30d !== null),
            'hasRoutine' => $bundles->contains(fn ($b) => (bool) $b->routine),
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
        $product = Product::where('slug', $slug)->firstOrFail();

        return view('product', [
            'product' => $product,
            'bundles' => Bundle::ranked()->filter(fn ($b) => in_array($slug, $b->product_slugs ?? [])),
        ]);
    }

    public function routine(Request $request)
    {
        $bundles = Bundle::ranked()->filter(fn ($b) => (bool) $b->routine)->values();
        abort_if($bundles->isEmpty(), 404);

        return view('routine', [
            'bundles' => $bundles,
            'bundle' => $bundles->firstWhere('slug', $request->query('paket')) ?? $bundles->first(),
        ]);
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
            'bundles' => Bundle::ranked()->where('promo_slug', $slug),
        ]);
    }

    public function skin()
    {
        abort_unless(config('brand.skin_quiz') && config('brand.key') === 'amura', 404);

        return view('skin', ['bundles' => Bundle::ranked()->keyBy('slug')]);
    }

    public function skinCheck()
    {
        abort_unless(Setting::flag('skin_check'), 404);
        Event::create(['type' => 'skin_view', 'cs' => session('cs'), 'src' => session('src')]);

        return view('cek-kulit', ['questions' => SkinQuiz::QUESTIONS]);
    }

    public function skinCheckSubmit(Request $request)
    {
        abort_unless(Setting::flag('skin_check'), 404);
        $answers = $request->validate(SkinQuiz::rules(), ['required' => 'Jawab ketiga pertanyaan dulu, ya.']);
        $bundle = SkinQuiz::bundle($answers, Bundle::ranked());
        $check = SkinCheck::create($answers + ['bundle_slug' => $bundle?->slug, 'cs' => session('cs'), 'src' => session('src')]);

        return redirect()->route('skin_check.result', $check);
    }

    public function skinCheckResult(SkinCheck $check)
    {
        abort_unless(Setting::flag('skin_check'), 404);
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
        $product = isset($input['produk']) ? Product::where('slug', $input['produk'])->first() : null;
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

        if (isset($input['cek'])) {
            SkinCheck::whereKey($input['cek'])->update(['clicked_wa' => true]);
        }

        Event::create(['type' => 'wa_click', 'bundle_slug' => $bundle?->slug, 'cs' => session('cs'), 'src' => session('src')]);

        return redirect()->away(Wa::url($message));
    }

    /** Story scroll depth, sent by the browser. */
    public function track(Request $request)
    {
        $data = $request->validate([
            'bundle' => 'required|string|exists:bundles,slug',
            'chapter' => 'required|integer|min:1|max:12',
        ]);

        Event::create(['type' => 'chapter', 'bundle_slug' => $data['bundle'], 'chapter' => $data['chapter'], 'cs' => session('cs'), 'src' => session('src')]);

        return response()->noContent();
    }

    private function message(Bundle $bundle): string
    {
        $code = $bundle->code ? " (kode {$bundle->code})" : '';
        $brand = config('brand.key') === 'reglow' ? 'Reglow ' : '';

        return "Halo kak, aku mau pesan paket {$brand}{$bundle->name}{$code}. Harga di web ".rupiah($bundle->currentPrice()).'.';
    }
}
