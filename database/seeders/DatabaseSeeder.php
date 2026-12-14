<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\Product;
use App\Models\Promo;
use Illuminate\Database\Seeder;

/** Starting catalogue per brand. firstOrCreate keeps admin edits on re-deploy. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $data = require __DIR__.'/data/'.config('brand.key').'.php';

        foreach (['products' => Product::class, 'bundles' => Bundle::class, 'promos' => Promo::class] as $key => $model) {
            foreach ($data[$key] as $position => $row) {
                $item = $model::firstOrCreate(['slug' => $row['slug']], $row + ['position' => $position + 1]);
                if (isset($row['promo_slug']) && ! $item->promo_slug) {
                    $item->update(['promo_slug' => $row['promo_slug']]);
                }
            }
        }
    }
}
