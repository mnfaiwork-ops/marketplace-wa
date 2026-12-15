<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\GuideStep;
use App\Models\Setting;
use App\Models\User;
use App\Services\GuideImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuideTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_seed_turns_routine_into_steps_with_product_photos(): void
    {
        $bundle = Bundle::where('slug', 'spot-and-sun')->first();

        $this->assertSame(8, $bundle->guideSteps()->count());
        $this->assertSame(4, $bundle->guideTips()->count());
        $this->assertSame('cerabright', $bundle->guideSteps()->where('time_of_day', 'pagi')->reorder('position', 'desc')->first()->product_slug);

        $this->get('/cara-pakai/spot-and-sun')->assertOk()
            ->assertSee('produk-cerabright.webp')
            ->assertSee('Kapan hasilnya terlihat?')
            ->assertSee('data-time="pagi"', false)
            ->assertSee('data-time="malam"', false);
    }

    public function test_old_urls_redirect_to_the_bundle_guide(): void
    {
        $this->get('/cara-pakai')->assertRedirect('/cara-pakai/spot-and-sun');
        $this->get('/cara-pakai?paket=spot-and-sun')->assertRedirect('/cara-pakai/spot-and-sun');
        $this->get('/cara-pakai?paket=tidak-ada')->assertRedirect('/cara-pakai/spot-and-sun');
    }

    public function test_bundle_without_steps_has_no_guide(): void
    {
        $this->get('/cara-pakai/gold-lawan-flek')->assertNotFound();
        Bundle::where('slug', 'spot-and-sun')->first()->guideSteps()->delete();
        $this->get('/cara-pakai')->assertNotFound();
    }

    public function test_unpublished_bundle_guide_is_hidden(): void
    {
        Bundle::where('slug', 'spot-and-sun')->update(['published' => false]);
        $this->get('/cara-pakai/spot-and-sun')->assertNotFound();
    }

    public function test_time_tabs_follow_the_steps_that_exist(): void
    {
        $bundle = Bundle::where('slug', 'spot-and-sun')->first();
        GuideStep::create(['bundle_id' => $bundle->id, 'time_of_day' => 'siang', 'position' => 1, 'title' => 'Oles ulang sunscreen', 'how' => 'Tipis saja.', 'product_slug' => 'cerabright']);

        $this->get('/cara-pakai/spot-and-sun')->assertOk()
            ->assertSee('data-time="siang"', false)
            ->assertSee('Oles ulang sunscreen');
    }

    public function test_import_is_idempotent(): void
    {
        $bundle = Bundle::where('slug', 'spot-and-sun')->first();
        GuideImport::fromRoutine($bundle, [['title' => 'x', 'body' => 'y']]);

        $this->assertSame(8, $bundle->guideSteps()->count());
        $this->assertSame(4, $bundle->guideTips()->count());
    }

    public function test_guide_can_be_switched_off(): void
    {
        $admin = User::factory()->create();
        $bundle = Bundle::where('slug', 'spot-and-sun')->first();

        $this->actingAs($admin)->post("/admin/panduan/{$bundle->id}/tampil")->assertRedirect();
        $this->get('/cara-pakai/spot-and-sun')->assertNotFound();
        $this->get('/paket/spot-and-sun')->assertDontSee('Lihat urutan pakai');

        $this->post("/admin/panduan/{$bundle->id}/tampil");
        $this->get('/cara-pakai/spot-and-sun')->assertOk();
    }

    public function test_admin_saves_steps_in_row_order_and_moves_time(): void
    {
        $admin = User::factory()->create();
        $bundle = Bundle::where('slug', 'spot-and-sun')->first();

        $this->actingAs($admin)->get('/admin/panduan')->assertOk()->assertSee('Spot &amp; Sun', false);
        $this->get("/admin/panduan/{$bundle->id}")->assertOk()->assertSee('Cuci muka');

        $this->post("/admin/panduan/{$bundle->id}", [
            'steps' => [
                'n1' => ['time_of_day' => 'malam', 'title' => 'Serum dulu', 'how' => 'Tiga tetes.', 'product_slug' => 'new-gold-serum'],
                'n2' => ['time_of_day' => 'pagi', 'title' => 'Sunscreen', 'how' => 'Terakhir.', 'product_slug' => 'cerabright'],
                'n3' => ['time_of_day' => 'pagi', 'title' => '', 'how' => 'dibuang', 'product_slug' => ''],
                'n4' => ['time_of_day' => 'siang', 'title' => 'Oles ulang', 'how' => '', 'product_slug' => 'cerabright'],
            ],
            'tips' => [['title' => 'Catatan', 'body' => 'Isi catatan.'], ['title' => 'Tanpa isi', 'body' => '']],
        ])->assertRedirect("/admin/panduan/{$bundle->id}")->assertSessionHasNoErrors();

        $this->assertSame(['Serum dulu', 'Sunscreen', 'Oles ulang'], $bundle->guideSteps()->pluck('title')->all());
        $this->assertSame(['Catatan'], $bundle->guideTips()->pluck('title')->all());
        $this->get('/cara-pakai/spot-and-sun')->assertSee('data-time="siang"', false)->assertDontSee('Cuci muka');
    }

    public function test_admin_rejects_bad_time_and_unknown_product(): void
    {
        $bundle = Bundle::where('slug', 'spot-and-sun')->first();
        $this->actingAs(User::factory()->create())
            ->post("/admin/panduan/{$bundle->id}", ['steps' => [['time_of_day' => 'subuh', 'title' => 'x']]])->assertSessionHasErrors('steps.0.time_of_day');
        $this->post("/admin/panduan/{$bundle->id}", ['steps' => [['time_of_day' => 'pagi', 'title' => 'x', 'product_slug' => 'hantu']]])->assertSessionHasErrors('steps.0.product_slug');
        $this->assertSame(8, $bundle->guideSteps()->count());
    }

    public function test_guide_admin_needs_login(): void
    {
        $bundle = Bundle::where('slug', 'spot-and-sun')->first();
        $this->get('/admin/panduan')->assertRedirect('/admin/login');
        $this->get("/admin/panduan/{$bundle->id}")->assertRedirect('/admin/login');
        $this->post("/admin/panduan/{$bundle->id}", ['steps' => []])->assertRedirect('/admin/login');
        $this->assertSame(8, $bundle->guideSteps()->count());
    }

    public function test_home_shows_bundle_knowledge_only_when_switched_on(): void
    {
        $this->get('/')->assertDontSee('Bundle Knowledge');

        $this->actingAs(User::factory()->create())->post('/admin/home-panduan')->assertRedirect();
        $this->assertTrue(Setting::flag('home_guide'));
        $this->get('/')->assertSee('Bundle Knowledge')->assertSee('/cara-pakai/spot-and-sun', false)->assertSee('produk-cerabright.webp');

        Bundle::where('slug', 'spot-and-sun')->update(['guide_live' => false]);
        $this->get('/')->assertDontSee('Bundle Knowledge');
    }
}
