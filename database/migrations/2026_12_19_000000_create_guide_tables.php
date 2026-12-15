<?php

use App\Models\Bundle;
use App\Services\GuideImport;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guide_steps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bundle_id')->constrained()->cascadeOnDelete();
            $t->string('time_of_day', 10);
            $t->unsignedSmallInteger('position')->default(0);
            $t->string('title');
            $t->string('how', 500);
            $t->string('product_slug')->nullable();
            $t->index(['bundle_id', 'time_of_day', 'position']);
        });

        Schema::create('guide_tips', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bundle_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('position')->default(0);
            $t->string('title');
            $t->string('body', 500);
            $t->index(['bundle_id', 'position']);
        });

        // Existing deployments already hold routines and the spot-and-sun notes: carry them over.
        $file = database_path('seeders/data/'.config('brand.key').'.php');
        $seed = is_file($file) ? (require $file)['bundles'] : [];
        foreach (Bundle::whereNotNull('routine')->get() as $bundle) {
            $tips = collect($seed)->firstWhere('slug', $bundle->slug)['tips'] ?? [];
            GuideImport::fromRoutine($bundle, $tips);
        }

        // Catalogue photos for the products the guide shows.
        foreach (['new-gold-serum', 'dark-spot', 'cerabright'] as $slug) {
            if (is_file(public_path("img/amura/produk-{$slug}.webp"))) {
                DB::table('products')->where('slug', $slug)->whereNull('image')->update(['image' => "produk-{$slug}.webp"]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_tips');
        Schema::dropIfExists('guide_steps');
    }
};
