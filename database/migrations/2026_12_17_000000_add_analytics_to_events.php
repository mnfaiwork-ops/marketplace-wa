<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $t) {
            // Random ids from first-party cookies. Nothing here points to a person.
            $t->uuid('device_id')->nullable()->index();
            $t->uuid('visit_id')->nullable()->index();
            $t->string('page', 30)->nullable();
            $t->string('detail', 80)->nullable();
            $t->string('device', 8)->nullable();
            $t->unsignedTinyInteger('depth')->nullable();
            $t->unsignedInteger('active_s')->nullable();
            $t->jsonb('meta')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $t) {
            $t->dropColumn(['device_id', 'visit_id', 'page', 'detail', 'device', 'depth', 'active_s', 'meta']);
        });
    }
};
