<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Product pages showed only a photo, a name and a price. Copy the descriptions from the seed data
     * into products that have none, add products the seed lists but the table lacks, and leave anything
     * an admin already wrote untouched.
     */
    public function up(): void
    {
        $file = database_path('seeders/data/'.config('brand.key').'.php');
        if (! is_file($file)) {
            return;
        }

        foreach ((require $file)['products'] as $position => $row) {
            $product = Product::firstOrCreate(['slug' => $row['slug']], $row + ['position' => $position + 1]);
            foreach (['image', 'summary', 'how_to', 'ingredients', 'bpom'] as $field) {
                if (isset($row[$field]) && empty($product->{$field})) {
                    $product->{$field} = $row[$field];
                }
            }
            $product->save();
        }
    }

    public function down(): void
    {
    }
};
