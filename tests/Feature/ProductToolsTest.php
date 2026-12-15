<?php

namespace Tests\Feature;

use App\Mcp\Servers\CatalogServer;
use App\Mcp\Tools\AddRecentOrders;
use App\Mcp\Tools\DeleteProduct;
use App\Mcp\Tools\SaveProduct;
use App\Mcp\Tools\SetProductImage;
use App\Models\Product;
use App\Models\RecentOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_mask_hides_letters_and_keeps_only_first_word(): void
    {
        $this->assertSame('Bi*****', RecentOrder::mask('Bintang'));
        $this->assertSame('B******', RecentOrder::mask('Bintang', 1));
        $this->assertSame('Pu***', RecentOrder::mask('Putri Lestari'));
        $this->assertSame('A***', RecentOrder::mask('Al', 5));
        $this->assertSame('', RecentOrder::mask('   '));
    }

    public function test_popup_shows_censored_name_and_never_stores_full_name(): void
    {
        CatalogServer::tool(AddRecentOrders::class, ['rows' => [['honorific' => 'Bunda', 'first_name' => 'Bintang', 'city' => 'Bogor', 'bundle' => 'spot-and-sun', 'ordered_at' => '2026-12-14 09:00:00']]])->assertOk();

        $this->assertSame('Bi*****', RecentOrder::first()->buyer_name);
        $this->get('/')->assertSee('Bunda Bi***** di Bogor membeli', false)->assertDontSee('Bintang');
    }

    public function test_full_catalogue_is_seeded_and_every_product_page_renders(): void
    {
        $this->assertGreaterThanOrEqual(20, Product::count());
        foreach (Product::all() as $product) {
            $this->get('/produk/'.$product->slug)->assertOk()->assertSee($product->name);
            $this->assertTrue(is_file(public_path('img/amura/'.$product->image)), "foto {$product->slug}");
            $this->assertNotEmpty($product->summary, "deskripsi {$product->slug}");
        }
    }

    public function test_save_product_creates_edits_and_hides(): void
    {
        CatalogServer::tool(SaveProduct::class, ['slug' => 'produk-uji', 'name' => 'Produk Uji 10 mL', 'price' => 55000, 'summary' => 'Ringkasan.', 'ingredients' => [['Niacinamide', 'Bantu mencerahkan'], ['Allantoin']]])->assertOk();
        $this->get('/produk/produk-uji')->assertOk()->assertSee('Niacinamide');

        CatalogServer::tool(SaveProduct::class, ['slug' => 'produk-uji', 'price' => 60000])->assertOk();
        $this->assertSame(60000, Product::where('slug', 'produk-uji')->value('price'));
        $this->assertSame('Produk Uji 10 mL', Product::where('slug', 'produk-uji')->value('name'));

        CatalogServer::tool(SaveProduct::class, ['slug' => 'produk-uji', 'published' => false])->assertOk();
        $this->get('/produk/produk-uji')->assertNotFound();

        CatalogServer::tool(SaveProduct::class, ['slug' => 'baru-tanpa-harga'])->assertHasErrors();
        CatalogServer::tool(SaveProduct::class, ['slug' => 'Salah Slug', 'name' => 'x', 'price' => 5000])->assertHasErrors();
    }

    public function test_delete_refuses_products_in_use(): void
    {
        CatalogServer::tool(DeleteProduct::class, ['slug' => 'new-gold-serum'])->assertHasErrors();
        $this->assertDatabaseHas('products', ['slug' => 'new-gold-serum']);

        CatalogServer::tool(SaveProduct::class, ['slug' => 'produk-uji', 'name' => 'Produk Uji', 'price' => 55000]);
        CatalogServer::tool(DeleteProduct::class, ['slug' => 'produk-uji'])->assertOk();
        $this->assertDatabaseMissing('products', ['slug' => 'produk-uji']);
    }

    public function test_set_product_image_converts_and_rejects_junk(): void
    {
        CatalogServer::tool(SaveProduct::class, ['slug' => 'produk-foto', 'name' => 'Produk Foto', 'price' => 55000]);
        $png = base64_encode(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));

        CatalogServer::tool(SetProductImage::class, ['slug' => 'produk-foto', 'image_base64' => $png])->assertOk();
        $file = public_path('img/amura/produk-produk-foto.webp');
        $this->assertFileExists($file);
        $this->assertSame('produk-produk-foto.webp', Product::where('slug', 'produk-foto')->value('image'));
        @unlink($file);

        CatalogServer::tool(SetProductImage::class, ['slug' => 'produk-foto', 'image_base64' => base64_encode('bukan gambar')])->assertHasErrors();
        CatalogServer::tool(SetProductImage::class, ['slug' => 'tidak-ada', 'image_base64' => $png])->assertHasErrors();
    }
}
