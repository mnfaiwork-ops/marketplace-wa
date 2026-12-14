<?php

namespace App\Mcp\Tools;

use App\Models\Bundle;
use App\Models\Promo;
use App\Models\RecentOrder;
use App\Services\Stats;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Daftar paket (urutan tampil) dan promo beserta slug, harga, metrik, dan status.')]
class ListCatalog extends Tool
{
    public function handle(Request $request): Response
    {
        return Response::json([
            'brand' => config('brand.key'),
            'bundles' => Bundle::ranked()->concat(Bundle::where('published', false)->get())->map->only(['slug', 'name', 'price', 'was_price', 'price_ends_on', 'published', 'pinned', 'available', 'draft', 'units_30d', 'gmv_30d', 'repeat_rate', 'metrics_at'])->values(),
            'promos' => Promo::orderBy('position')->get()->map->only(['slug', 'title', 'when_label', 'starts_on', 'ends_on', 'active']),
        ]);
    }
}
