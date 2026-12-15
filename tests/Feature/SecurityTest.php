<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SkinCheck;
use App\Models\User;
use App\Services\ImageStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_beacons_do_not_use_up_the_order_or_login_limit(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/t', ['k' => 'ui']);
        }

        $this->get('/wa')->assertRedirect();
        $this->post('/admin/login', ['email' => 'a@b.test', 'password' => 'salah'])->assertStatus(302);
    }

    public function test_login_is_still_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'a@b.test', 'password' => 'salah'])->assertStatus(302);
        }

        $this->post('/admin/login', ['email' => 'a@b.test', 'password' => 'salah'])->assertStatus(429);
    }

    public function test_password_reset_ends_open_admin_sessions(): void
    {
        User::factory()->create(['email' => 'admin@toko.test', 'password' => 'password-lama-123']);
        $this->post('/admin/login', ['email' => 'admin@toko.test', 'password' => 'password-lama-123'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();

        $this->artisan('admin:create', ['email' => 'admin@toko.test'])
            ->expectsQuestion('Password (minimal 12 karakter)', 'password-baru-456')
            ->assertSuccessful();
        Auth::forgetGuards();

        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_another_visitor_cannot_read_or_mark_a_skin_check(): void
    {
        Setting::setFlag('skin_check', true);
        $this->post('/cek-kulit', ['concern' => 'flek', 'skin' => 'normal', 'time' => 'pagi']);
        $check = SkinCheck::sole();
        $this->get("/cek-kulit/hasil/{$check->id}")->assertOk();

        $this->flushSession();

        $this->get("/cek-kulit/hasil/{$check->id}")->assertNotFound();
        $this->get('/wa?cek='.$check->id)->assertRedirect();
        $this->assertFalse((bool) $check->fresh()->clicked_wa);
    }

    public function test_wa_does_not_disclose_unpublished_products(): void
    {
        $product = Product::firstOrFail();
        $product->update(['published' => false]);

        $res = $this->get('/wa?produk='.$product->slug)->assertRedirect();
        $location = (string) $res->headers->get('Location');

        $this->assertStringNotContainsString(rawurlencode($product->name), $location);
    }

    public function test_beacon_rejects_unpublished_bundles_and_incomplete_chapter(): void
    {
        $bundle = Bundle::firstOrFail();
        $bundle->update(['published' => false]);

        $this->postJson('/t', ['bundle' => $bundle->slug, 'chapter' => 1])->assertUnprocessable();
        $this->postJson('/t', ['k' => 'chapter'])->assertUnprocessable();
    }

    public function test_unauthenticated_mcp_requests_are_rate_limited(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
        }

        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertStatus(429);
    }

    public function test_admin_pages_send_no_store_cache_header(): void
    {
        $admin = User::factory()->create();
        $res = $this->actingAs($admin)->get('/admin/api')->assertOk();

        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
    }

    public function test_image_store_rejects_unsafe_filenames(): void
    {
        $this->assertNotNull(ImageStore::saveWebp('invalid', '../escape.webp'));
        $this->assertNotNull(ImageStore::saveWebp('invalid', 'shell.php'));
    }
}
