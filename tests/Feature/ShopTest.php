<?php

namespace Tests\Feature;

use App\Mcp\Servers\CatalogServer;
use App\Mcp\Tools\AddRecentOrders;
use App\Mcp\Tools\SetFeatured;
use App\Mcp\Tools\SetMetrics;
use App\Models\Bundle;
use App\Models\CsAgent;
use App\Models\Event;
use App\Models\Setting;
use App\Models\SkinCheck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-14 10:00:00');
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/paket', '/paket?butuh=flek', '/paket/spot-and-sun', '/paket/gold-lawan-flek', '/produk/cerabright', '/cara-pakai/spot-and-sun', '/promo', '/pilih', '/pesan/spot-and-sun', '/admin/login'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/paket/tidak-ada')->assertNotFound()->assertSee('Lihat paket yang ada');
    }

    public function test_chat_cat_shows_only_when_the_chat_url_is_set(): void
    {
        $this->get('/')->assertDontSee('class="catchat"', false);

        config(['brand.chat_url' => 'https://prioritas.amura.id']);
        $this->get('/')->assertSee('class="catchat" href="https://prioritas.amura.id"', false);
    }

    public function test_admin_can_hide_and_show_the_chat_cat(): void
    {
        config(['brand.chat_url' => 'https://prioritas.amura.id']);
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/tampilan')->assertOk()->assertSee('Tombol kucing Chat Prioritas');
        $this->get('/')->assertSee('class="catchat"', false)->assertSee('has-cat', false);

        $this->actingAs($admin)->post('/admin/chat-kucing')->assertRedirect();
        $this->get('/')->assertDontSee('class="catchat"', false)->assertDontSee('has-cat', false);

        $this->actingAs($admin)->post('/admin/chat-kucing')->assertRedirect();
        $this->get('/')->assertSee('class="catchat"', false);

        config(['brand.chat_url' => '']);
        $this->actingAs($admin)->get('/admin/tampilan')->assertDontSee('Tombol kucing Chat Prioritas');
    }

    public function test_home_bundles_hidden_until_admin_shows_them(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="paket"', false)->assertSee('Semua paket');

        $admin = User::factory()->create();
        $this->actingAs($admin)->post('/admin/home-paket')->assertRedirect();
        $this->get('/')->assertSee('id="paket"', false)->assertSee('Gold Lawan Flek');

        $this->post('/admin/home-paket');
        $this->get('/')->assertDontSee('id="paket"', false);
    }

    public function test_skin_check_hidden_until_admin_shows_it(): void
    {
        $this->get('/')->assertDontSee('/cek-kulit', false);
        $this->get('/cek-kulit')->assertNotFound();
        $this->post('/cek-kulit', ['concern' => 'flek', 'skin' => 'normal', 'time' => 'pagi'])->assertNotFound();

        $this->actingAs(User::factory()->create())->post('/admin/cek-kulit')->assertRedirect();
        $this->get('/admin')->assertSee('Cek kulit, 7 hari terakhir');
        $this->get('/')->assertSee('/cek-kulit', false)->assertSee('Mulai cek kulit');
        $this->get('/cek-kulit')->assertOk()->assertSee('Yang paling mengganggu sekarang?');

        $this->post('/admin/cek-kulit');
        $this->get('/cek-kulit')->assertNotFound();
    }

    public function test_skin_check_recommends_bundle_and_carries_answers_to_wa(): void
    {
        Setting::setFlag('skin_check', true);

        $this->post('/cek-kulit', ['concern' => 'flek'])->assertSessionHasErrors();
        $this->assertSame(0, SkinCheck::count());

        $response = $this->post('/cek-kulit', ['concern' => 'flek', 'skin' => 'tzone', 'time' => 'pagi']);
        $check = SkinCheck::sole();
        $response->assertRedirect("/cek-kulit/hasil/{$check->id}");
        $this->assertContains('flek', Bundle::where('slug', $check->bundle_slug)->value('needs'));

        $this->get("/cek-kulit/hasil/{$check->id}")->assertOk()
            ->assertSee('Fokus ke flek dulu')->assertSee('Tanya paket ini di WhatsApp')->assertSee('Ini bukan diagnosis');

        $wa = $this->get('/wa?'.http_build_query(['paket' => $check->bundle_slug, 'catatan' => 'Hasil cek kulit: flek atau noda gelap.', 'cek' => $check->id]));
        $this->assertStringContainsString(rawurlencode('Hasil cek kulit: flek atau noda gelap.'), $wa->headers->get('Location'));
        $this->assertTrue($check->fresh()->clicked_wa);
    }

    public function test_skin_check_sends_sensitive_skin_to_cs(): void
    {
        Setting::setFlag('skin_check', true);
        $this->post('/cek-kulit', ['concern' => 'sensitif', 'skin' => 'kering', 'time' => 'malam']);
        $check = SkinCheck::sole();
        $this->assertNull($check->bundle_slug);
        $this->get("/cek-kulit/hasil/{$check->id}")->assertSee('Konsultasi di WhatsApp')->assertDontSee('Tanya paket ini di WhatsApp');
    }

    public function test_promo_page_lists_only_its_bundles(): void
    {
        $this->get('/promo')->assertOk()->assertSee('Lihat 3 paketnya')->assertSee('/promo/mega-sale-gold-serum', false);
        $this->get('/promo/mega-sale-gold-serum')->assertOk()
            ->assertSee('Gold Lawan Flek')->assertSee('Gold Sampai Malam')
            ->assertDontSee('Spot &amp; Sun', false)->assertDontSee('Beli 2 New Gold Serum');
        $this->get('/promo/tebus-seribu-liburan')->assertOk()->assertSee('mulai 21 Desember');
        $this->travelTo('2026-12-21 10:00:00');
        $this->get('/promo/mega-sale-gold-serum')->assertNotFound();
    }

    public function test_reglow_catalogue_renders(): void
    {
        config(['brand.key' => 'reglow']);
        Bundle::query()->delete();
        \App\Models\Product::query()->delete();
        \App\Models\Promo::query()->delete();
        $this->seed();

        $this->get('/')->assertOk()->assertSee('Glow Pagi Malam')->assertDontSee('Spot &amp; Sun', false);
        $this->get('/paket/glow-siang-hari')->assertOk()->assertSee('Rp253.200');
        $this->get('/pilih')->assertNotFound();
        $this->get('/cara-pakai')->assertNotFound();
    }

    public function test_campaign_price_lapses_after_its_end_date(): void
    {
        $this->get('/paket/gold-lawan-flek')->assertSee('Rp298.600')->assertSee('Rp343.000');
        $this->travelTo('2026-12-21 00:30:00');
        $this->get('/paket/gold-lawan-flek')->assertDontSee('Rp298.600')->assertSee('Rp343.000');
        $this->get('/promo')->assertDontSee('Mega Sale Gold Serum')->assertSee('Tebus Seribu Liburan');
    }

    public function test_wa_click_goes_to_the_cs_who_sent_the_link_and_is_logged(): void
    {
        CsAgent::create(['code' => 'cs1', 'name' => 'Indah', 'wa_number' => '628222222222']);

        $this->keep($this->get('/?cs=cs1')->assertOk());
        $location = $this->get('/wa?paket=spot-and-sun&catatan=Bandung')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://wa.me/628222222222?text=', $location);
        $this->assertStringContainsString('Spot & Sun (kode B4). Harga di web Rp263.000. Catatan: Bandung', rawurldecode($location));
        $this->assertDatabaseHas('events', ['type' => 'wa_click', 'bundle_slug' => 'spot-and-sun', 'cs' => 'cs1']);
        $this->assertSame(1, Event::where('type', 'visit')->count());
    }

    public function test_without_cs_link_the_main_number_is_used(): void
    {
        $this->assertStringStartsWith('https://wa.me/628111111111?', $this->get('/wa')->headers->get('Location'));
    }

    public function test_story_scroll_is_recorded(): void
    {
        $this->post('/t', ['bundle' => 'spot-and-sun', 'chapter' => 2])->assertNoContent();
        $this->assertDatabaseMissing('events', ['type' => 'chapter']);

        $this->keep($this->get('/paket/gold-lawan-flek')->assertOk());
        $this->post('/t', ['bundle' => 'spot-and-sun', 'chapter' => 3])->assertNoContent();
        $this->assertDatabaseHas('events', ['type' => 'chapter', 'chapter' => 3]);
        $this->postJson('/t', ['bundle' => 'x', 'chapter' => 99])->assertUnprocessable();
    }

    public function test_no_purchase_notification_without_real_orders(): void
    {
        $this->get('/')->assertDontSee('class="notif"', false);

        CatalogServer::tool(AddRecentOrders::class, ['rows' => [['honorific' => 'Bunda', 'city' => 'Bogor', 'bundle' => 'spot-and-sun', 'ordered_at' => '2026-12-14 09:00:00']]])->assertOk();
        $this->get('/')->assertSee('class="notif"', false)->assertSee('Bogor');
    }

    public function test_pin_and_metrics_change_home_order(): void
    {
        $this->assertSame('spot-and-sun', Bundle::ranked()->first()->slug);

        CatalogServer::tool(SetMetrics::class, ['rows' => [['slug' => 'gold-siang-cerah', 'units_30d' => 90, 'gmv_30d' => 20000000, 'repeat_rate' => 12.5]]])->assertOk();
        $this->assertSame('gold-siang-cerah', Bundle::ranked()->first()->slug);

        CatalogServer::tool(SetFeatured::class, ['slug' => 'gold-sampai-malam', 'pinned' => true])->assertOk();
        $this->assertSame('gold-sampai-malam', Bundle::ranked()->first()->slug);
    }

    public function test_hidden_bundle_is_not_reachable(): void
    {
        Bundle::where('slug', 'spot-and-sun')->update(['published' => false]);

        $this->get('/paket/spot-and-sun')->assertNotFound();
        $this->get('/pesan/spot-and-sun')->assertNotFound();
    }

    public function test_admin_needs_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $bundle = Bundle::first();
        $this->post("/admin/paket/{$bundle->id}/pinned")->assertRedirect('/admin/login');

        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Link per CS');
        $this->actingAs($admin)->post("/admin/paket/{$bundle->id}/pinned")->assertRedirect();
        $this->assertTrue($bundle->fresh()->pinned);
        $this->actingAs($admin)->post('/admin/cs', ['code' => 'cs2', 'name' => 'Agita', 'wa_number' => '628333333333'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/cs', ['code' => 'cs3', 'name' => 'X', 'wa_number' => '0812'])->assertSessionHasErrors('wa_number');
    }

    public function test_reseeding_keeps_admin_edits(): void
    {
        Bundle::where('slug', 'spot-and-sun')->update(['price' => 250000]);
        $this->seed();
        $this->assertSame(250000, Bundle::where('slug', 'spot-and-sun')->value('price'));
    }

    public function test_mcp_endpoint_needs_the_token(): void
    {
        $call = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];

        $this->postJson('/mcp', $call)->assertUnauthorized();
        $this->withToken('salah')->postJson('/mcp', $call)->assertUnauthorized();
        $this->withToken(config('brand.mcp_token'))->postJson('/mcp', $call)->assertOk()->assertSee('get-click-stats');
    }

    /** Carries the analytics cookies to the next request, like a browser would. */
    private function keep(TestResponse $response): TestResponse
    {
        foreach (['did', 'vid'] as $name) {
            if ($cookie = $response->getCookie($name)) {
                $this->withCookie($name, $cookie->getValue());
            }
        }

        return $response;
    }

    public function test_device_and_visit_are_anonymous_cookies_and_pages_join_one_visit(): void
    {
        $first = $this->keep($this->get('/?cs=cs1')->assertOk());
        $device = $first->getCookie('did')->getValue();
        $this->keep($this->get('/paket/spot-and-sun')->assertOk());
        $this->get('/paket/tidak-ada')->assertNotFound();

        $this->assertSame(1, Event::where('type', 'visit')->count());
        $this->assertSame(['home', 'bundle'], Event::where('type', 'page')->orderBy('id')->pluck('page')->all());
        $this->assertSame(1, Event::distinct()->count('visit_id'));
        $this->assertFalse(Event::where('type', 'visit')->first()->meta['returning']);

        // 31 minutes later the visit has expired in the browser; the device cookie stays.
        $this->travel(31)->minutes();
        $this->withCookies(['did' => $device, 'vid' => '']);
        $this->get('/promo')->assertOk();
        $this->assertSame(2, Event::where('type', 'visit')->count());
        $this->assertTrue(Event::where('type', 'visit')->latest('id')->first()->meta['returning']);
        $this->assertSame(1, Event::distinct()->count('device_id'));
    }

    public function test_wa_click_records_where_it_came_from(): void
    {
        $this->keep($this->get('/paket')->assertOk());
        $this->travel(40)->seconds();
        $this->keep($this->get('/paket/spot-and-sun')->assertOk());
        $this->get('/wa?paket=spot-and-sun')->assertRedirect();

        $click = Event::where('type', 'wa_click')->sole();
        $this->assertSame('bundle', $click->page);
        $this->assertEquals(['secs' => 40, 'pages' => 2, 'bundles' => 1, 'nth' => 1], $click->meta);
    }

    public function test_page_end_beacon_updates_only_its_own_visit(): void
    {
        $this->keep($this->get('/paket/spot-and-sun')->assertOk());
        $pv = Event::where('type', 'page')->sole()->id;

        $this->post('/t', ['k' => 'end', 'pv' => $pv, 'depth' => 75, 'active' => 42])->assertNoContent();
        $this->post('/t', ['k' => 'end', 'pv' => $pv, 'depth' => 25, 'active' => 30])->assertNoContent();
        $this->post('/t', ['k' => 'ui', 'pv' => $pv, 'a' => 'zoom'])->assertNoContent();
        $this->assertDatabaseHas('events', ['id' => $pv, 'depth' => 75, 'active_s' => 42]);
        $this->assertDatabaseHas('events', ['type' => 'ui', 'detail' => 'zoom', 'page' => 'bundle']);

        $this->withCookies(['did' => '', 'vid' => (string) \Illuminate\Support\Str::uuid()]);
        $this->post('/t', ['k' => 'end', 'pv' => $pv, 'depth' => 100, 'active' => 900])->assertNoContent();
        $this->assertDatabaseHas('events', ['id' => $pv, 'depth' => 75, 'active_s' => 42]);
    }

    public function test_bots_and_admins_are_not_tracked(): void
    {
        $this->withHeader('User-Agent', 'WhatsApp/2.23 A')->get('/')->assertOk();
        $this->withHeader('User-Agent', 'curl/8.5.0')->get('/')->assertOk();
        $this->assertSame(0, Event::count());

        $this->actingAs(User::factory()->create())->get('/paket')->assertOk();
        $this->assertSame(0, Event::count());
    }

    public function test_analytics_page_shows_funnel_and_exits(): void
    {
        $this->keep($this->get('/paket')->assertOk());
        $this->keep($this->get('/paket/spot-and-sun')->assertOk());
        $this->get('/wa?paket=spot-and-sun');
        $this->withCookies(['did' => '', 'vid' => '']);
        $this->get('/promo')->assertOk();

        $stats = \App\Services\Stats::analytics(7);
        $this->assertSame(2, $stats['devices']);
        $this->assertSame([2, 2, 1, 1, 1], array_column($stats['funnel'], 'n'));
        $this->assertSame(['promos' => 1], $stats['exits']);

        $this->actingAs(User::factory()->create())->get('/admin/analitik?hari=30')->assertOk()
            ->assertSee('Sampai mana orang masuk')->assertSee('Daftar promo');
    }
}
