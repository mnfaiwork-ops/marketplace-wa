<?php

namespace App\Services;

use App\Models\Bundle;
use App\Models\Product;

/** Copies the old bundles.routine JSON into guide_steps and guide_tips. Does nothing when the bundle already has steps. */
class GuideImport
{
    /** @param  array<int, array{title: string, body: string}>  $tips */
    public static function fromRoutine(Bundle $bundle, array $tips = []): void
    {
        if ($bundle->guideSteps()->exists() || ! $bundle->routine) {
            return;
        }

        $products = Product::whereIn('slug', $bundle->product_slugs ?? [])->get();

        foreach ($bundle->routine as $time => $steps) {
            foreach (array_values($steps) as $i => [$title, $how]) {
                $product = $products->first(fn ($p) => str_contains(mb_strtolower($title), mb_strtolower($p->short)));
                $bundle->guideSteps()->create([
                    'time_of_day' => mb_strtolower($time),
                    'position' => $i + 1,
                    'title' => $title,
                    'how' => $how,
                    'product_slug' => $product?->slug,
                    'image' => ! $product && str_contains(mb_strtolower($title), 'cuci muka') && is_file(public_path('img/'.config('brand.key').'/produk-cleanser.webp')) ? 'produk-cleanser.webp' : null,
                ]);
            }
        }

        if (! $bundle->guideTips()->exists()) {
            foreach (array_values($tips) as $i => $tip) {
                $bundle->guideTips()->create($tip + ['position' => $i + 1]);
            }
        }
    }
}
