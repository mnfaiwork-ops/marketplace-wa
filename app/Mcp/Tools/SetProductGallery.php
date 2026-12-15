<?php

namespace App\Mcp\Tools;

use App\Models\Product;
use App\Services\ImageLibrary;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Atur foto tambahan di halaman produk, diambil dari library (lihat list_image_library). Daftar yang dikirim menggantikan yang lama, urutannya dipakai apa adanya. Daftar kosong menghapus galeri.')]
class SetProductGallery extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => 'required|exists:products,slug',
            'images' => 'present|array|max:8',
            'images.*' => 'required|string|distinct|max:120',
        ]);

        $paths = [];
        foreach ($data['images'] as $name) {
            if (! $path = ImageLibrary::resolve($name)) {
                return Response::error("Foto {$name} tidak ada di library. Cek list_image_library.");
            }
            $paths[] = $path;
        }
        Product::where('slug', $data['slug'])->firstOrFail()->update(['gallery' => $paths ?: null]);

        return Response::text('Galeri '.$data['slug'].': '.count($paths).' foto.');
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->required(),
            'images' => $schema->array()->items($schema->string())->required(),
        ];
    }
}
