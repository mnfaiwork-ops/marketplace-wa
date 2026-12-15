<?php

namespace App\Mcp\Tools;

use App\Models\Bundle;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Atur tampilan Bundle Knowledge satu paket tanpa menyentuh langkahnya: guide_live (halaman /cara-pakai) dan guide_on_home (kartu di Home). Halaman cara pakai butuh minimal satu langkah.')]
class SetBundleKnowledge extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => 'required|exists:bundles,slug',
            'guide_live' => 'nullable|boolean',
            'guide_on_home' => 'nullable|boolean',
        ]);

        $bundle = Bundle::where('slug', $data['slug'])->firstOrFail();

        if (($data['guide_live'] ?? false) && ! $bundle->guideSteps()->exists()) {
            return Response::error('Paket ini belum punya langkah. Isi dulu lewat save_guide.');
        }

        $changes = array_filter(
            ['guide_live' => $data['guide_live'] ?? null, 'guide_on_home' => $data['guide_on_home'] ?? null],
            fn ($v) => $v !== null,
        );
        $bundle->update($changes);

        return Response::json($bundle->only(['slug', 'guide_live', 'guide_on_home']) + ['steps' => $bundle->guideSteps()->count()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->required(),
            'guide_live' => $schema->boolean(),
            'guide_on_home' => $schema->boolean(),
        ];
    }
}
