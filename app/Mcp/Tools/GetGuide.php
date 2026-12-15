<?php

namespace App\Mcp\Tools;

use App\Models\Bundle;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Lihat panduan pakai satu paket: langkah per waktu (pagi, siang, malam) dengan id, tips, dan status tampil.')]
class GetGuide extends ScopedTool
{
    protected string $scope = 'catalog:read';

    public function handle(Request $request): Response
    {
        $slug = $request->validate(['slug' => 'required|exists:bundles,slug'])['slug'];
        $bundle = Bundle::where('slug', $slug)->with('guideSteps', 'guideTips')->firstOrFail();

        return Response::json([
            'slug' => $slug,
            'guide_live' => $bundle->guide_live,
            'guide_on_home' => $bundle->guide_on_home,
            'steps' => collect(Bundle::TIMES)->mapWithKeys(fn ($t) => [
                $t => $bundle->guideSteps->where('time_of_day', $t)->map->only(['id', 'position', 'title', 'how', 'product_slug', 'image'])->values(),
            ]),
            'tips' => $bundle->guideTips->map->only(['id', 'position', 'title', 'body'])->values(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['slug' => $schema->string()->required()];
    }
}
