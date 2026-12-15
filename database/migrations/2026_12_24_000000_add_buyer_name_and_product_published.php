<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recent_orders', function (Blueprint $t) {
            // Only the censored form is stored, e.g. "Bi*****". The full name never reaches this database.
            $t->string('buyer_name', 40)->nullable()->after('honorific');
        });
        Schema::table('products', function (Blueprint $t) {
            $t->boolean('published')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('recent_orders', fn (Blueprint $t) => $t->dropColumn('buyer_name'));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('published'));
    }
};
