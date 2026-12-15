<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\Product;
use App\Models\Promo;
use App\Services\GuideDrafts;
use App\Services\GuideImport;
use App\Services\ImageLibrary;
use Illuminate\Database\Seeder;

/** Starting catalogue per brand. firstOrCreate keeps admin edits on re-deploy. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $data = require __DIR__.'/data/'.config('brand.key').'.php';

        foreach (['products' => Product::class, 'bundles' => Bundle::class, 'promos' => Promo::class] as $key => $model) {
            foreach ($data[$key] as $position => $row) {
                $tips = $row['tips'] ?? [];
                unset($row['tips']);
                $item = $model::firstOrCreate(['slug' => $row['slug']], $row + ['position' => $position + 1]);
                if ($item instanceof Product && $item->wasRecentlyCreated) {
                    $item->update(['gallery' => ImageLibrary::defaultsFor($item->slug) ?: null]);
                }
                if ($item instanceof Bundle) {
                    GuideImport::fromRoutine($item, $tips);
                }
                if (isset($row['promo_slug']) && ! $item->promo_slug) {
                    $item->update(['promo_slug' => $row['promo_slug']]);
                }
            }
        }

        GuideDrafts::load();
    }
}
