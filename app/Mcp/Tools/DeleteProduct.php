<?php

namespace App\Mcp\Tools;

use App\Models\Bundle;
use App\Models\GuideStep;
use App\Models\Product;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Hapus produk satuan. Ditolak kalau masih dipakai paket atau panduan; sembunyikan dengan save_product published=false.')]
class DeleteProduct extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $slug = $request->validate(['slug' => 'required|exists:products,slug'])['slug'];

        $bundles = Bundle::all()->filter(fn ($b) => in_array($slug, $b->product_slugs ?? []))->pluck('slug');
        if ($bundles->isNotEmpty()) {
            return Response::error("Masih dipakai paket: {$bundles->implode(', ')}. Lepas dari paket dulu atau sembunyikan produk.");
        }
        if (GuideStep::where('product_slug', $slug)->exists()) {
            return Response::error('Masih dipakai di langkah panduan. Ubah langkahnya dulu atau sembunyikan produk.');
        }

        $product = Product::where('slug', $slug)->firstOrFail();
        $product->delete();

        return Response::text("Produk {$slug} dihapus. File fotonya dibiarkan di folder gambar.");
    }

    public function schema(JsonSchema $schema): array
    {
        return ['slug' => $schema->string()->required()];
    }
}
