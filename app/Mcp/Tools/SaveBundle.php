<?php

namespace App\Mcp\Tools;

use App\Models\Bundle;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Tambah atau ubah paket berdasarkan slug. Slug baru membuat paket baru (butuh name, contents, price); slug yang ada hanya mengubah field yang dikirim. Sembunyikan dengan published=false, tandai habis dengan available=false.')]
class SaveBundle extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => ['required', 'regex:/^[a-z0-9-]{2,60}$/'],
            'name' => 'sometimes|string|max:160',
            'contents' => 'sometimes|string|max:500',
            'price' => 'sometimes|integer|min:1000|max:50000000',
            'was_price' => 'sometimes|nullable|integer|min:1000|max:50000000',
            'price_ends_on' => 'sometimes|nullable|date',
            'tag' => 'sometimes|nullable|string|max:60',
            'code' => 'sometimes|nullable|string|max:20',
            'product_slugs' => 'sometimes|array|max:12',
            'product_slugs.*' => 'string|exists:products,slug',
            'promo_slug' => 'sometimes|nullable|exists:promos,slug',
            'published' => 'sometimes|boolean',
            'available' => 'sometimes|boolean',
            'draft' => 'sometimes|boolean',
            'position' => 'sometimes|integer|min:1|max:999',
        ]);
        $slug = $data['slug'];
        unset($data['slug']);

        $bundle = Bundle::where('slug', $slug)->first();
        $price = $data['price'] ?? $bundle?->price;
        $was = array_key_exists('was_price', $data) ? $data['was_price'] : $bundle?->was_price;
        if ($was !== null && $price !== null && $was < $price) {
            return Response::error('was_price (harga normal) tidak boleh lebih kecil dari price.');
        }

        if (! $bundle) {
            foreach (['name', 'contents', 'price'] as $required) {
                if (! isset($data[$required])) {
                    return Response::error("Paket baru butuh {$required}.");
                }
            }
            $data += ['position' => ((int) Bundle::max('position')) + 1];
            Bundle::create(['slug' => $slug] + $data);

            return Response::text("Paket {$slug} dibuat: /paket/{$slug}");
        }
        $bundle->update($data);

        return Response::text("Paket {$slug} diubah: /paket/{$slug}");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->description('huruf kecil, angka, strip')->required(),
            'name' => $schema->string(),
            'contents' => $schema->string()->description('isi paket dalam satu kalimat'),
            'price' => $schema->integer()->description('harga jual saat ini'),
            'was_price' => $schema->integer()->description('harga normal, dicoret selama price_ends_on belum lewat; null menghapus'),
            'price_ends_on' => $schema->string()->description('YYYY-MM-DD, null berarti tanpa batas'),
            'tag' => $schema->string(),
            'code' => $schema->string(),
            'product_slugs' => $schema->array()->items($schema->string())->description('slug produk isi paket'),
            'promo_slug' => $schema->string()->description('slug promo tempat paket ini tampil'),
            'published' => $schema->boolean(),
            'available' => $schema->boolean(),
            'draft' => $schema->boolean(),
            'position' => $schema->integer(),
        ];
    }
}
