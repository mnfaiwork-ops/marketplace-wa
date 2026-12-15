<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Site images were converted from JPG to WebP, so rows that still name a .jpg point at the WebP file. */
    public function up(): void
    {
        foreach ([['promos', 'key_visual'], ['promos', 'poster'], ['guide_steps', 'image'], ['products', 'image']] as [$table, $column]) {
            DB::table($table)->where($column, 'like', '%.jpg')->update([
                $column => DB::raw("regexp_replace({$column}, '\\.jpg$', '.webp')"),
            ]);
        }

        DB::statement("update bundles set story = replace(story::text, '.jpg\"', '.webp\"')::jsonb where story::text like '%.jpg\"%'");
    }

    public function down(): void
    {
        // The JPG originals were removed; nothing to restore.
    }
};
