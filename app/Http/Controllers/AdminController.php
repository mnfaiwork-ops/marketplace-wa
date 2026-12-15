<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Models\Bundle;
use App\Models\CsAgent;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Setting;
use App\Services\Stats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function loginForm()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended(route('admin'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function index(Request $request, string $page = 'ringkasan')
    {
        return view('admin.'.$page, [
            'analytics' => $page === 'analitik' ? Stats::analytics($request->integer('hari') === 30 ? 30 : 7) : null,
            'page' => $page,
            'bundles' => Bundle::ranked()->concat(Bundle::where('published', false)->get()),
            'promos' => Promo::orderBy('position')->get(),
            'agents' => CsAgent::orderBy('code')->get(),
            'stats' => Stats::summary(7),
            'showBundles' => Setting::flag('home_bundles'),
            'showSkinCheck' => Setting::flag('skin_check'),
            'showGuide' => Setting::flag('home_guide'),
            'showCat' => Setting::flag('chat_cat'),
            'skin' => Stats::skinCheck(7),
            'tokens' => $page === 'api' ? ApiToken::latest()->get() : collect(),
        ]);
    }

    public function homeBundles()
    {
        $on = ! Setting::flag('home_bundles');
        Setting::setFlag('home_bundles', $on);

        return back()->with('ok', $on ? 'Paket bulan ini sekarang tampil di Home.' : 'Paket bulan ini disembunyikan dari Home.');
    }

    public function chatCat()
    {
        $on = ! Setting::flag('chat_cat');
        Setting::setFlag('chat_cat', $on);

        return back()->with('ok', $on ? 'Tombol kucing Chat Prioritas sekarang tampil.' : 'Tombol kucing Chat Prioritas disembunyikan.');
    }

    public function homeGuide()
    {
        $on = ! Setting::flag('home_guide');
        Setting::setFlag('home_guide', $on);

        return back()->with('ok', $on ? 'Bundle Knowledge sekarang tampil di Home.' : 'Bundle Knowledge disembunyikan dari Home.');
    }

    public function guideEdit(Bundle $bundle)
    {
        return view('admin.panduan-edit', [
            'page' => 'panduan',
            'bundle' => $bundle->load('guideSteps', 'guideTips'),
            'products' => Product::orderBy('position')->get(),
        ]);
    }

    public function guideSave(Request $request, Bundle $bundle)
    {
        $data = $request->validate([
            'steps' => 'nullable|array|max:30',
            'steps.*.time_of_day' => ['required', Rule::in(Bundle::TIMES)],
            'steps.*.title' => 'nullable|string|max:120',
            'steps.*.how' => 'nullable|string|max:500',
            'steps.*.product_slug' => 'nullable|exists:products,slug',
            'steps.*.image' => ['nullable', 'regex:/^[a-z0-9-]+\.(webp|jpg|png)$/'],
            'tips' => 'nullable|array|max:10',
            'tips.*.title' => 'nullable|string|max:120',
            'tips.*.body' => 'nullable|string|max:500',
            'guide_live' => 'nullable|boolean',
            'guide_on_home' => 'nullable|boolean',
        ]);

        $steps = collect($data['steps'] ?? [])->filter(fn ($s) => filled($s['title'] ?? null))->values();
        $tips = collect($data['tips'] ?? [])->filter(fn ($t) => filled($t['title'] ?? null) && filled($t['body'] ?? null))->values();

        DB::transaction(function () use ($bundle, $steps, $tips, $request) {
            $bundle->update(collect(['guide_live', 'guide_on_home'])->filter(fn ($k) => $request->has($k))->mapWithKeys(fn ($k) => [$k => $request->boolean($k)])->all());
            $bundle->guideSteps()->delete();
            $bundle->guideTips()->delete();
            $bundle->guideSteps()->createMany($steps->map(fn ($s, $i) => [
                'time_of_day' => $s['time_of_day'],
                'position' => $i + 1,
                'title' => $s['title'],
                'how' => $s['how'] ?? '',
                'product_slug' => $s['product_slug'] ?? null,
                'image' => ($s['product_slug'] ?? null) ? null : ($s['image'] ?? null),
            ])->all());
            $bundle->guideTips()->createMany($tips->map(fn ($t, $i) => ['title' => $t['title'], 'body' => $t['body'], 'position' => $i + 1])->all());
        });

        return redirect()->route('admin.guide', $bundle)->with('ok', "Panduan {$bundle->name} disimpan.");
    }

    public function guideToggle(Bundle $bundle)
    {
        $bundle->update(['guide_live' => ! $bundle->guide_live]);

        return back()->with('ok', $bundle->guide_live ? "Panduan {$bundle->name} tampil." : "Panduan {$bundle->name} disembunyikan.");
    }

    public function skinCheck()
    {
        $on = ! Setting::flag('skin_check');
        Setting::setFlag('skin_check', $on);

        return back()->with('ok', $on ? 'Cek kulit sekarang tampil di Home.' : 'Cek kulit disembunyikan. Link langsung ke halamannya juga ditutup.');
    }

    public function toggle(Bundle $bundle, string $field)
    {
        abort_unless(in_array($field, ['pinned', 'published', 'available', 'draft'], true), 404);
        $bundle->update([$field => ! $bundle->$field]);

        return back()->with('ok', "{$bundle->name} diperbarui.");
    }

    public function bundle(Request $request, Bundle $bundle)
    {
        $bundle->update($request->validate([
            'price' => 'required|integer|min:1000',
            'was_price' => 'nullable|integer|min:1000',
            'price_ends_on' => 'nullable|date',
            'position' => 'required|integer|min:0|max:999',
        ]));

        return back()->with('ok', "{$bundle->name} disimpan.");
    }

    public function promo(Request $request, Promo $promo)
    {
        $data = $request->validate([
            'title' => 'required|string|max:120',
            'body' => 'required|string|max:500',
            'when_label' => 'required|string|max:80',
            'starts_on' => 'nullable|date',
            'ends_on' => ['nullable', 'date', Rule::when($request->filled('starts_on'), 'after_or_equal:starts_on')],
        ]);
        $promo->update($data + ['active' => $request->boolean('active')]);

        return back()->with('ok', "{$promo->title} disimpan.");
    }

    public function agent(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|alpha_dash|max:40',
            'name' => 'required|string|max:60',
            'wa_number' => ['required', 'regex:/^62\d{8,14}$/'],
        ], ['wa_number.regex' => 'Nomor WA diawali 62, angka saja.']);
        CsAgent::updateOrCreate(['code' => $data['code']], $data + ['active' => true]);

        return back()->with('ok', "CS {$data['name']} disimpan.");
    }

    public function agentToggle(CsAgent $agent)
    {
        $agent->update(['active' => ! $agent->active]);

        return back()->with('ok', "CS {$agent->name} diperbarui.");
    }

    public function tokenCreate(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'kind' => ['required', Rule::in(array_keys(ApiToken::KINDS))],
            'scopes' => 'required|array|min:1',
            'scopes.*' => [Rule::in(array_keys(ApiToken::SCOPES))],
            'days' => 'required|integer|in:0,30,90,365',
        ], ['scopes.required' => 'Pilih minimal satu akses.']);
        if ($data['kind'] === 'api' && array_intersect($data['scopes'], ApiToken::MCP_ONLY)) {
            return back()->withInput()->withErrors(['scopes' => 'Ubah katalog hanya bisa untuk token MCP. REST API hanya membaca.']);
        }
        [$token, $plain] = ApiToken::issue($data['name'], $data['kind'], array_unique($data['scopes']), $data['days'] ?: null, $request->user()->id);

        return back()->with('ok', "Token {$token->name} dibuat. Salin sekarang, token ini tidak akan tampil lagi.")->with('issued', ['kind' => $token->kind, 'plain' => $plain]);
    }

    public function tokenRevoke(ApiToken $token)
    {
        $token->update(['revoked_at' => $token->revoked_at ?? now()]);

        return back()->with('ok', "Token {$token->name} dicabut. Aplikasi yang memakainya langsung ditolak.");
    }
}
