<?php

namespace App\Mcp\Tools;

use App\Models\Bundle;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Hapus paket beserta panduan pakainya. Paket harus disembunyikan dulu (save_bundle published=false) dan tidak boleh disematkan.')]
class DeleteBundle extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $slug = $request->validate(['slug' => 'required|exists:bundles,slug'])['slug'];
        $bundle = Bundle::where('slug', $slug)->firstOrFail();

        if ($bundle->published) {
            return Response::error('Paket masih tampil. Sembunyikan dulu dengan save_bundle published=false.');
        }
        if ($bundle->pinned) {
            return Response::error('Paket masih disematkan. Lepas sematan dengan set_featured dulu.');
        }
        $steps = $bundle->guideSteps()->count();
        $bundle->delete();

        return Response::text("Paket {$slug} dihapus, termasuk {$steps} langkah panduan.");
    }

    public function schema(JsonSchema $schema): array
    {
        return ['slug' => $schema->string()->required()];
    }
}
