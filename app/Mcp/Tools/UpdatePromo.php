<?php

namespace App\Mcp\Tools;

use Illuminate\Support\Carbon;
use App\Models\Promo;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Buat atau ubah promo berdasarkan slug. Slug baru membuat promo baru (butuh title, body, when_label). Bisa mengatur judul, isi, label, periode, harga mulai (price) dan harga normal (was_price), awalan harga, dan aktif. Gambar lewat set_promo_image.')]
class UpdatePromo extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => ['required', 'regex:/^[a-z0-9-]{2,60}$/'],
            'title' => 'sometimes|string|max:120',
            'body' => 'sometimes|string|max:500',
            'when_label' => 'sometimes|string|max:80',
            'starts_on' => 'sometimes|nullable|date',
            'ends_on' => 'sometimes|nullable|date',
            'price_prefix' => 'sometimes|nullable|string|max:20',
            'price' => 'sometimes|nullable|integer|min:1000|max:50000000',
            'was_price' => 'sometimes|nullable|integer|min:1000|max:50000000',
            'poster_alt' => 'sometimes|nullable|string|max:500',
            'active' => 'sometimes|boolean',
            'position' => 'sometimes|integer|min:1|max:999',
        ]);
        $slug = $data['slug'];
        unset($data['slug']);

        $promo = Promo::where('slug', $slug)->first();
        $starts = array_key_exists('starts_on', $data) ? $data['starts_on'] : $promo?->starts_on;
        $ends = array_key_exists('ends_on', $data) ? $data['ends_on'] : $promo?->ends_on;
        if ($starts && $ends && Carbon::parse($ends)->lt(Carbon::parse($starts))) {
            return Response::error('ends_on tidak boleh sebelum starts_on.');
        }
        $price = array_key_exists('price', $data) ? $data['price'] : $promo?->price;
        $was = array_key_exists('was_price', $data) ? $data['was_price'] : $promo?->was_price;
        if ($price && $was && $was < $price) {
            return Response::error('was_price (harga normal) tidak boleh lebih kecil dari price.');
        }

        if (! $promo) {
            foreach (['title', 'body', 'when_label'] as $required) {
                if (! isset($data[$required])) {
                    return Response::error("Promo baru butuh {$required}.");
                }
            }
            $data += ['position' => ((int) Promo::max('position')) + 1];
            Promo::create(['slug' => $slug] + $data);

            return Response::text("Promo {$slug} dibuat: /promo/{$slug} (belum ada gambar, pakai set_promo_image)");
        }
        $promo->update($data);

        return Response::text('Tersimpan.');
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->required(),
            'title' => $schema->string(),
            'body' => $schema->string(),
            'when_label' => $schema->string(),
            'starts_on' => $schema->string()->description('YYYY-MM-DD'),
            'ends_on' => $schema->string()->description('YYYY-MM-DD'),
            'price_prefix' => $schema->string()->description('misal: mulai'),
            'price' => $schema->integer(),
            'was_price' => $schema->integer(),
            'poster_alt' => $schema->string(),
            'active' => $schema->boolean(),
            'position' => $schema->integer(),
        ];
    }
}
