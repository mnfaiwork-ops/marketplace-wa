<?php

namespace App\Mcp\Tools;

use App\Models\Product;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Tambah atau ubah produk satuan berdasarkan slug. Slug baru membuat produk baru; slug yang ada hanya mengubah field yang dikirim. Foto diatur lewat set_product_image.')]
class SaveProduct extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => ['required', 'regex:/^[a-z0-9-]{2,60}$/'],
            'name' => 'sometimes|string|max:160',
            'short' => 'sometimes|string|max:40',
            'price' => 'sometimes|integer|min:1000|max:10000000',
            'summary' => 'sometimes|nullable|string|max:600',
            'how_to' => 'sometimes|nullable|string|max:600',
            'bpom' => 'sometimes|nullable|string|max:120',
            'ingredients' => 'sometimes|nullable|array|max:12',
            'ingredients.*' => 'array|min:1|max:2',
            'ingredients.*.*' => 'nullable|string|max:120',
            'published' => 'sometimes|boolean',
            'position' => 'sometimes|integer|min:1|max:999',
        ]);
        $slug = $data['slug'];
        unset($data['slug']);

        $product = Product::where('slug', $slug)->first();
        if (! $product) {
            foreach (['name', 'price'] as $required) {
                if (! isset($data[$required])) {
                    return Response::error("Produk baru butuh {$required}.");
                }
            }
            $data += ['short' => mb_substr($data['name'], 0, 40), 'position' => ((int) Product::max('position')) + 1];
            $product = Product::create(['slug' => $slug] + $data);
            $verb = 'dibuat';
        } else {
            $product->update($data);
            $verb = 'diubah';
        }

        return Response::text("Produk {$slug} {$verb}: /produk/{$slug}".($product->image ? '' : ' (belum ada foto, pakai set_product_image)'));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->description('huruf kecil, angka, strip')->required(),
            'name' => $schema->string(),
            'short' => $schema->string(),
            'price' => $schema->integer(),
            'summary' => $schema->string(),
            'how_to' => $schema->string(),
            'bpom' => $schema->string(),
            'ingredients' => $schema->array()->items($schema->array()->items($schema->string()))->description('daftar [nama, catatan opsional]'),
            'published' => $schema->boolean()->description('false menyembunyikan produk dari situs'),
            'position' => $schema->integer(),
        ];
    }
}
