<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Quiz answers only: no photo, name, phone, IP or session id. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skin_checks', function (Blueprint $table) {
            $table->id();
            $table->string('concern', 20);
            $table->string('skin', 20);
            $table->string('time', 20);
            $table->string('bundle_slug', 80)->nullable();
            $table->boolean('clicked_wa')->default(false);
            $table->string('cs', 40)->nullable();
            $table->string('src', 40)->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skin_checks');
    }
};
