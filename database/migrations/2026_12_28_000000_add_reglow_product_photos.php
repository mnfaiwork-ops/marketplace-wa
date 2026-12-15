<?php

use App\Services\ImageLibrary;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (config('brand.key') !== 'reglow') {
            return;
        }

        // Only empty fields are filled, so photos chosen by an admin or through MCP stay as they are.
        foreach (DB::table('products')->get(['slug', 'image', 'gallery']) as $product) {
            $photos = [];
            if (! $product->image && ($main = ImageLibrary::resolve("{$product->slug}-kemasan.webp"))) {
                $photos['image'] = $main;
            }
            if (! $product->gallery && ($gallery = ImageLibrary::defaultsFor($product->slug))) {
                $photos['gallery'] = json_encode($gallery);
            }
            if ($photos) {
                DB::table('products')->where('slug', $product->slug)->update($photos);
            }
        }
    }

    public function down(): void {}
};
