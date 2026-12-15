<?php

namespace Tests\Feature;

use App\Mcp\Servers\CatalogServer;
use App\Mcp\Tools\DeleteBundle;
use App\Mcp\Tools\GetGuide;
use App\Mcp\Tools\ReorderGuideSteps;
use App\Mcp\Tools\SaveBundle;
use App\Mcp\Tools\SaveBundleTips;
use App\Mcp\Tools\SaveGuide;
use App\Mcp\Tools\SetBundleKnowledge;
use App\Mcp\Tools\SetHomeSections;
use App\Mcp\Tools\ListImageLibrary;
use App\Mcp\Tools\SetProductGallery;
use App\Mcp\Tools\SetProductImage;
use App\Models\Product;
use App\Mcp\Tools\SetPromoImage;
use App\Mcp\Tools\UpdatePromo;
use App\Models\Bundle;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_save_bundle_creates_edits_and_validates(): void
    {
        CatalogServer::tool(SaveBundle::class, ['slug' => 'paket-baru', 'name' => 'Paket Baru'])->assertHasErrors();
        CatalogServer::tool(SaveBundle::class, ['slug' => 'paket-baru', 'name' => 'Paket Baru', 'contents' => 'Gold Serum dan Dark Spot', 'price' => 150000, 'was_price' => 188000, 'product_slugs' => ['new-gold-serum', 'dark-spot']])->assertOk();
        $this->get('/paket/paket-baru')->assertOk()->assertSee('Paket Baru');

        CatalogServer::tool(SaveBundle::class, ['slug' => 'paket-baru', 'price' => 160000])->assertOk();
        $this->assertSame(160000, Bundle::where('slug', 'paket-baru')->value('price'));
        $this->assertSame('Paket Baru', Bundle::where('slug', 'paket-baru')->value('name'));

        CatalogServer::tool(SaveBundle::class, ['slug' => 'paket-baru', 'was_price' => 100000])->assertHasErrors();
        CatalogServer::tool(SaveBundle::class, ['slug' => 'paket-baru', 'product_slugs' => ['hantu']])->assertHasErrors();

        CatalogServer::tool(SaveBundle::class, ['slug' => 'paket-baru', 'published' => false])->assertOk();
        $this->get('/paket/paket-baru')->assertNotFound();
    }

    public function test_delete_bundle_needs_hidden_and_unpinned(): void
    {
        CatalogServer::tool(DeleteBundle::class, ['slug' => 'spot-and-sun'])->assertHasErrors();

        Bundle::where('slug', 'spot-and-sun')->update(['published' => false, 'pinned' => true]);
        CatalogServer::tool(DeleteBundle::class, ['slug' => 'spot-and-sun'])->assertHasErrors();

        $spot = Bundle::where('slug', 'spot-and-sun')->value('id');
        Bundle::where('slug', 'spot-and-sun')->update(['pinned' => false]);
        CatalogServer::tool(DeleteBundle::class, ['slug' => 'spot-and-sun'])->assertOk();
        $this->assertNull(Bundle::where('slug', 'spot-and-sun')->first());
        $this->assertDatabaseMissing('guide_steps', ['bundle_id' => $spot]);
    }

    public function test_update_promo_creates_sets_prices_and_checks_dates(): void
    {
        CatalogServer::tool(UpdatePromo::class, ['slug' => 'promo-baru', 'title' => 'Promo Baru'])->assertHasErrors();
        CatalogServer::tool(UpdatePromo::class, ['slug' => 'promo-baru', 'title' => 'Promo Baru', 'body' => 'Isi promo', 'when_label' => 'Akhir pekan', 'price' => 90000, 'was_price' => 120000])->assertOk();
        $this->assertSame(30000, Promo::where('slug', 'promo-baru')->first()->savedAmount());
        $this->get('/promo/promo-baru')->assertOk()->assertSee('Promo Baru');

        CatalogServer::tool(UpdatePromo::class, ['slug' => 'promo-baru', 'starts_on' => '2026-12-20', 'ends_on' => '2026-12-10'])->assertHasErrors();
        CatalogServer::tool(UpdatePromo::class, ['slug' => 'promo-baru', 'was_price' => 50000])->assertHasErrors();
        CatalogServer::tool(UpdatePromo::class, ['slug' => 'promo-baru', 'title' => 'Judul Baru'])->assertOk();
        $this->assertSame('Judul Baru', Promo::where('slug', 'promo-baru')->value('title'));
    }

    public function test_set_promo_image_converts_and_rejects_junk(): void
    {
        CatalogServer::tool(UpdatePromo::class, ['slug' => 'promo-foto', 'title' => 'P', 'body' => 'B', 'when_label' => 'W'])->assertOk();
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

        CatalogServer::tool(SetPromoImage::class, ['slug' => 'promo-foto', 'field' => 'key_visual', 'image_base64' => $png])->assertOk();
        $file = public_path('img/amura/promo-promo-foto-key-visual.webp');
        $this->assertFileExists($file);
        $this->assertSame('promo-promo-foto-key-visual.webp', Promo::where('slug', 'promo-foto')->value('key_visual'));
        @unlink($file);

        CatalogServer::tool(SetPromoImage::class, ['slug' => 'promo-foto', 'field' => 'logo', 'image_base64' => $png])->assertHasErrors();
        CatalogServer::tool(SetPromoImage::class, ['slug' => 'promo-foto', 'field' => 'poster', 'image_base64' => base64_encode('bukan gambar')])->assertHasErrors();
    }

    public function test_guide_tools_read_save_reorder_and_tips(): void
    {
        CatalogServer::tool(GetGuide::class, ['slug' => 'spot-and-sun'])->assertOk()->assertSee('CeraBright Sunscreen');

        CatalogServer::tool(SaveGuide::class, ['slug' => 'gold-lawan-flek', 'steps' => [
            ['time_of_day' => 'pagi', 'title' => 'Cuci muka', 'how' => 'Bilas bersih.'],
            ['time_of_day' => 'pagi', 'title' => 'New Gold Serum', 'how' => '2 tetes.', 'product_slug' => 'new-gold-serum'],
            ['time_of_day' => 'malam', 'title' => 'Dark Spot', 'product_slug' => 'dark-spot'],
        ], 'tips' => [['title' => 'Perih?', 'body' => 'Berhenti dulu.']], 'guide_live' => true])->assertOk();
        $this->get('/cara-pakai/gold-lawan-flek')->assertOk()->assertSee('Perih?');

        $bundle = Bundle::where('slug', 'gold-lawan-flek')->first();
        $pagi = $bundle->guideSteps()->where('time_of_day', 'pagi')->pluck('id')->all();
        CatalogServer::tool(ReorderGuideSteps::class, ['slug' => 'gold-lawan-flek', 'time_of_day' => 'pagi', 'ids' => array_reverse($pagi)])->assertOk();
        $this->assertSame('New Gold Serum', $bundle->guideSteps()->where('time_of_day', 'pagi')->first()->title);
        CatalogServer::tool(ReorderGuideSteps::class, ['slug' => 'gold-lawan-flek', 'time_of_day' => 'pagi', 'ids' => [$pagi[0]]])->assertHasErrors();

        CatalogServer::tool(SaveBundleTips::class, ['slug' => 'gold-lawan-flek', 'tips' => []])->assertOk();
        $this->assertSame(0, $bundle->guideTips()->count());

        CatalogServer::tool(SaveGuide::class, ['slug' => 'gold-lawan-flek', 'steps' => [['time_of_day' => 'subuh', 'title' => 'x']]])->assertHasErrors();
        CatalogServer::tool(SaveGuide::class, ['slug' => 'gold-lawan-flek', 'steps' => [['time_of_day' => 'pagi', 'title' => 'x', 'product_slug' => 'hantu']]])->assertHasErrors();
        $this->assertSame(3, $bundle->guideSteps()->count());
    }

    public function test_editor_saves_visibility_and_home_card_follows_it(): void
    {
        Setting::setFlag('home_guide', true);
        $bundle = Bundle::where('slug', 'spot-and-sun')->first();
        $this->get('/')->assertSee('Bundle Knowledge');

        $this->actingAs(User::factory()->create())
            ->post("/admin/panduan/{$bundle->id}", ['steps' => [['time_of_day' => 'pagi', 'title' => 'Cuci muka']], 'guide_live' => '1', 'guide_on_home' => '0'])->assertRedirect();
        $bundle->refresh();
        $this->assertTrue($bundle->guide_live);
        $this->assertFalse($bundle->guide_on_home);
        $this->get('/')->assertDontSee('Bundle Knowledge');
        $this->get('/cara-pakai/spot-and-sun')->assertOk();

        $this->get("/admin/panduan/{$bundle->id}")->assertOk()->assertSee('Bisa lewat MCP')->assertSee('data-count="pagi"', false);
    }

    public function test_home_sections_and_bundle_knowledge_tools(): void
    {
        CatalogServer::tool(SetHomeSections::class, ['home_guide' => true, 'skin_check' => false])->assertOk();
        $this->assertTrue(Setting::flag('home_guide'));
        $this->assertFalse(Setting::flag('skin_check'));

        $bundle = Bundle::create(['slug' => 'tes-knowledge', 'name' => 'Tes', 'contents' => 'x', 'price' => 1000, 'published' => true, 'guide_live' => false]);

        CatalogServer::tool(SetBundleKnowledge::class, ['slug' => 'tes-knowledge', 'guide_live' => true])
            ->assertHasErrors();
        $this->assertFalse($bundle->fresh()->guide_live);

        CatalogServer::tool(SaveGuide::class, ['slug' => 'tes-knowledge', 'steps' => [['time_of_day' => 'pagi', 'title' => 'Cuci muka', 'how' => 'Pijat lembut.']]])->assertOk();
        CatalogServer::tool(SetBundleKnowledge::class, ['slug' => 'tes-knowledge', 'guide_live' => true, 'guide_on_home' => false])->assertOk();

        $fresh = $bundle->fresh();
        $this->assertTrue($fresh->guide_live);
        $this->assertFalse($fresh->guide_on_home);
    }

    public function test_photos_can_be_picked_from_the_library(): void
    {
        config(['brand.key' => 'amura']);
        Product::updateOrCreate(['slug' => 'dark-spot'], ['name' => 'Dark Spot', 'short' => 'Dark Spot', 'price' => 89000, 'published' => true]);

        CatalogServer::tool(ListImageLibrary::class, ['search' => 'dark-spot'])->assertOk()->assertSee('dark-spot-kemasan');
        CatalogServer::tool(SetProductImage::class, ['slug' => 'dark-spot', 'library_file' => 'dark-spot-kemasan.webp'])->assertOk();
        CatalogServer::tool(SetProductGallery::class, ['slug' => 'dark-spot', 'images' => ['dark-spot-kemasan-2.webp']])->assertOk();
        CatalogServer::tool(SetProductGallery::class, ['slug' => 'dark-spot', 'images' => ['../.env']])->assertHasErrors();

        $product = Product::where('slug', 'dark-spot')->first();
        $this->assertSame('lib/dark-spot-kemasan.webp', $product->image);
        $this->assertSame(['lib/dark-spot-kemasan-2.webp'], $product->gallery);
        $this->get('/produk/dark-spot')->assertOk()->assertSee('lib/dark-spot-kemasan-2.webp');
    }

    public function test_draft_guides_wait_for_review(): void
    {
        $bundle = Bundle::where('slug', 'gold-sampai-malam')->first();

        $this->assertFalse($bundle->guide_live);
        $this->assertSame(5, $bundle->guideSteps()->count());
        $this->assertContains('tinted-sunscreen', $bundle->product_slugs);
        $this->assertSame('', $bundle->guideSteps()->where('product_slug', 'day-cream')->value('how'));
        $this->get('/cara-pakai/gold-sampai-malam')->assertNotFound();
    }
}
