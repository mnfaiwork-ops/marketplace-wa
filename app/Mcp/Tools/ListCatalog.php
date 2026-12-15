<?php

namespace App\Mcp\Tools;

use App\Models\Bundle;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\RecentOrder;
use App\Services\Stats;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Daftar paket (urutan tampil), produk satuan, dan promo beserta slug, harga, metrik, dan status.')]
class ListCatalog extends ScopedTool
{
    protected string $scope = 'catalog:read';

    public function handle(Request $request): Response
    {
        return Response::json([
            'brand' => config('brand.key'),
            'home_sections' => collect(Setting::FLAGS)->map(fn ($default, $key) => Setting::flag($key))->all(),
            'bundles' => Bundle::ranked()->concat(Bundle::where('published', false)->get())->map->only(['slug', 'name', 'price', 'was_price', 'price_ends_on', 'published', 'pinned', 'available', 'draft', 'guide_live', 'guide_on_home', 'promo_slug', 'units_30d', 'gmv_30d', 'repeat_rate', 'metrics_at'])->values(),
            'products' => Product::orderBy('position')->get()->map->only(['slug', 'name', 'short', 'price', 'image', 'gallery', 'published', 'position'])->values(),
            'promos' => Promo::orderBy('position')->get()->map->only(['slug', 'title', 'when_label', 'starts_on', 'ends_on', 'price', 'was_price', 'key_visual', 'poster', 'active']),
        ]);
    }
}
