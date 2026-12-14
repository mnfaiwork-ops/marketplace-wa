<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('name');
            $t->string('short');
            $t->unsignedInteger('price');
            $t->string('summary', 500)->nullable();
            $t->jsonb('ingredients')->nullable();
            $t->string('bpom')->nullable();
            $t->string('how_to', 500)->nullable();
            $t->string('image')->nullable();
            $t->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('bundles', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('code')->nullable();
            $t->string('name');
            $t->string('contents', 500);
            $t->unsignedInteger('price');
            $t->unsignedInteger('was_price')->nullable();
            $t->date('price_ends_on')->nullable();
            $t->string('tag')->nullable();
            $t->jsonb('needs')->nullable();
            $t->jsonb('product_slugs')->nullable();
            $t->jsonb('items')->nullable();
            $t->jsonb('routine')->nullable();
            $t->jsonb('story')->nullable();
            $t->boolean('published')->default(true);
            $t->boolean('draft')->default(false);
            $t->boolean('available')->default(true);
            $t->boolean('pinned')->default(false);
            $t->unsignedSmallInteger('position')->default(0);
            $t->unsignedInteger('units_30d')->nullable();
            $t->unsignedBigInteger('gmv_30d')->nullable();
            $t->decimal('repeat_rate', 5, 2)->nullable();
            $t->timestamp('metrics_at')->nullable();
        });

        Schema::create('promos', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->string('body', 500);
            $t->string('when_label');
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->string('price_prefix')->nullable();
            $t->unsignedInteger('was_price')->nullable();
            $t->unsignedInteger('price')->nullable();
            $t->string('key_visual')->nullable();
            $t->string('poster')->nullable();
            $t->string('poster_alt', 500)->nullable();
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('cs_agents', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('wa_number');
            $t->boolean('active')->default(true);
        });

        // No IP, user agent, name or phone number: visitors stay anonymous.
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20);
            $t->string('bundle_slug')->nullable();
            $t->unsignedSmallInteger('chapter')->nullable();
            $t->string('cs', 40)->nullable();
            $t->string('src', 40)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
            $t->index(['type', 'created_at']);
        });

        Schema::create('recent_orders', function (Blueprint $t) {
            $t->id();
            $t->string('honorific', 10);
            $t->string('city', 60);
            $t->string('bundle_name');
            $t->timestamp('ordered_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['recent_orders', 'events', 'cs_agents', 'promos', 'bundles', 'products'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
