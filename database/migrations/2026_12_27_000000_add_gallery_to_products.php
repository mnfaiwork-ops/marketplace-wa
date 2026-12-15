<?php

use App\Services\ImageLibrary;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->jsonb('gallery')->nullable());

        foreach (DB::table('products')->pluck('slug') as $slug) {
            if ($gallery = ImageLibrary::defaultsFor($slug)) {
                DB::table('products')->where('slug', $slug)->update(['gallery' => json_encode($gallery)]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('gallery'));
    }
};
