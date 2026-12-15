<?php

namespace App\Mcp\Tools;

use App\Models\Promo;
use App\Services\ImageLibrary;
use App\Services\ImageStore;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Ganti gambar promo: key_visual (gambar di kartu dan halaman promo) atau poster. Kirim PNG, JPG, atau WebP base64 (maks 3 MB). Disimpan sebagai WebP sisi terpanjang 1400 px.')]
class SetPromoImage extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => 'required|exists:promos,slug',
            'field' => 'required|in:key_visual,poster',
            'library_file' => 'required_without:image_base64|nullable|string|max:120',
            'image_base64' => 'required_without:library_file|nullable|string|max:4200000',
        ]);

        if ($name = $data['library_file'] ?? null) {
            if (! $path = ImageLibrary::resolve($name)) {
                return Response::error("Foto {$name} tidak ada di library. Cek list_image_library.");
            }
            Promo::where('slug', $data['slug'])->update([$data['field'] => $path]);

            return Response::text("{$data['field']} promo {$data['slug']} diganti ({$path}).");
        }
        $file = 'promo-'.$data['slug'].'-'.str_replace('_', '-', $data['field']).'.webp';
        if ($error = ImageStore::saveWebp($data['image_base64'], $file, 1400)) {
            return Response::error($error);
        }
        Promo::where('slug', $data['slug'])->update([$data['field'] => $file]);

        return Response::text("{$data['field']} promo {$data['slug']} diganti ({$file}).");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->required(),
            'field' => $schema->string()->description('key_visual atau poster')->required(),
            'library_file' => $schema->string()->description('nama foto di library'),
            'image_base64' => $schema->string()->description('isi file gambar dalam base64, kalau fotonya belum ada di library'),
        ];
    }
}
