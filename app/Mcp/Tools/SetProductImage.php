<?php

namespace App\Mcp\Tools;

use App\Models\Product;
use App\Services\ImageLibrary;
use App\Services\ImageStore;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Ganti foto utama produk. Pilih dari library lewat library_file (lihat list_image_library), atau kirim gambar PNG, JPG, atau WebP sebagai image_base64 (maks 3 MB, disimpan sebagai WebP sisi terpanjang 900 px).')]
class SetProductImage extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => 'required|exists:products,slug',
            'library_file' => 'required_without:image_base64|nullable|string|max:120',
            'image_base64' => 'required_without:library_file|nullable|string|max:4200000',
        ]);

        if ($name = $data['library_file'] ?? null) {
            if (! $path = ImageLibrary::resolve($name)) {
                return Response::error("Foto {$name} tidak ada di library. Cek list_image_library.");
            }
            Product::where('slug', $data['slug'])->update(['image' => $path]);

            return Response::text("Foto {$data['slug']} diganti ({$path}).");
        }
        $file = 'produk-'.$data['slug'].'.webp';
        if ($error = ImageStore::saveWebp($data['image_base64'], $file)) {
            return Response::error($error);
        }
        Product::where('slug', $data['slug'])->update(['image' => $file]);

        return Response::text("Foto {$data['slug']} diganti ({$file}).");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->required(),
            'library_file' => $schema->string()->description('nama foto di library'),
            'image_base64' => $schema->string()->description('isi file gambar dalam base64, kalau fotonya belum ada di library'),
        ];
    }
}
