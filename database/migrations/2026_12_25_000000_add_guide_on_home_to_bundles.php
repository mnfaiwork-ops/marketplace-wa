<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bundles', fn (Blueprint $t) => $t->boolean('guide_on_home')->default(true));
    }

    public function down(): void
    {
        Schema::table('bundles', fn (Blueprint $t) => $t->dropColumn('guide_on_home'));
    }
};
