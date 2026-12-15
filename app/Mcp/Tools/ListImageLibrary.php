<?php

namespace App\Mcp\Tools;

use App\Services\ImageLibrary;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Daftar foto siap pakai di server (WebP). Nama diawali slug produk lalu jenisnya: kemasan, depan, tangan, model, duo. Pakai nama ini di set_product_image, set_product_gallery, set_promo_image, atau save_guide, tanpa upload.')]
class ListImageLibrary extends ScopedTool
{
    protected string $scope = 'catalog:read';

    public function handle(Request $request): Response
    {
        $search = (string) ($request->validate(['search' => 'nullable|string|max:80'])['search'] ?? '');
        $files = array_values(array_filter(ImageLibrary::all(), fn ($f) => $search === '' || str_contains($f, $search)));

        return Response::json(['count' => count($files), 'files' => $files]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['search' => $schema->string()->description('saring nama, misalnya slug produk atau "model"')];
    }
}
