<?php

namespace App\Services;

use App\Models\Bundle;
use App\Models\Product;

/**
 * Loads database/seeders/data/{brand}-guides.php. Only empty product fields and bundles without steps are
 * filled, and new guides stay switched off until someone reviews them in the admin or through MCP.
 */
class GuideDrafts
{
    public static function load(): void
    {
        $file = database_path('seeders/data/'.config('brand.key').'-guides.php');
        if (! is_file($file)) {
            return;
        }
        $data = require $file;

        foreach ($data['products'] as $slug => $fields) {
            $product = Product::where('slug', $slug)->first();
            $product?->update(array_filter($fields, fn ($k) => ! $product->{$k}, ARRAY_FILTER_USE_KEY));
        }

        $products = Product::all()->keyBy('slug');
        foreach ($data['bundles'] as $slug => $steps) {
            $bundle = Bundle::where('slug', $slug)->first();
            if (! $bundle || $bundle->guideSteps()->exists()) {
                continue;
            }

            $perTime = [];
            foreach ($steps as $step) {
                $time = $step['time_of_day'];
                $perTime[$time] = ($perTime[$time] ?? 0) + 1;
                $bundle->guideSteps()->create($step + [
                    'position' => $perTime[$time],
                    'how' => $products->get($step['product_slug'] ?? '')?->how_to ?? '',
                ]);
            }

            $inGuide = collect($steps)->pluck('product_slug')->filter()->all();
            $bundle->update([
                'guide_live' => false,
                'guide_on_home' => false,
                'product_slugs' => array_values(array_unique(array_merge($bundle->product_slugs ?? [], $inGuide))),
            ]);
        }
    }
}
