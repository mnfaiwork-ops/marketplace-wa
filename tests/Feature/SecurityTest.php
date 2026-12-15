<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\SkinCheck;
use App\Models\User;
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
}
