<?php

use App\Services\GuideDrafts;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        GuideDrafts::load();
    }

    public function down(): void {}
};
