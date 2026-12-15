<?php

namespace App\Mcp\Tools;

use App\Models\Bundle;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Ganti seluruh langkah panduan satu paket. Urutan langkah di tiap waktu mengikuti urutan di daftar. Tips tidak diubah kecuali dikirim (atau pakai save_bundle_tips). Foto langkah mengikuti product_slug.')]
class SaveGuide extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => 'required|exists:bundles,slug',
            'steps' => 'required|array|min:1|max:30',
            'steps.*.time_of_day' => ['required', Rule::in(Bundle::TIMES)],
            'steps.*.title' => 'required|string|max:120',
            'steps.*.how' => 'nullable|string|max:500',
            'steps.*.product_slug' => 'nullable|exists:products,slug',
            'steps.*.image' => ['nullable', 'regex:#^(lib/)?[a-z0-9-]+\.(webp|jpg|png)$#'],
            'tips' => 'sometimes|array|max:10',
            'tips.*.title' => 'required|string|max:120',
            'tips.*.body' => 'required|string|max:500',
            'guide_live' => 'sometimes|boolean',
            'guide_on_home' => 'sometimes|boolean',
        ]);
        $bundle = Bundle::where('slug', $data['slug'])->firstOrFail();

        DB::transaction(function () use ($bundle, $data) {
            $bundle->update(collect($data)->only(['guide_live', 'guide_on_home'])->all());
            $bundle->guideSteps()->delete();
            $perTime = [];
            foreach ($data['steps'] as $s) {
                $t = $s['time_of_day'];
                $perTime[$t] = ($perTime[$t] ?? 0) + 1;
                $bundle->guideSteps()->create([
                    'time_of_day' => $t,
                    'position' => $perTime[$t],
                    'title' => $s['title'],
                    'how' => $s['how'] ?? '',
                    'product_slug' => $s['product_slug'] ?? null,
                    'image' => ($s['product_slug'] ?? null) ? null : ($s['image'] ?? null),
                ]);
            }
            if (isset($data['tips'])) {
                SaveBundleTips::replace($bundle, $data['tips']);
            }
        });

        return Response::text('Panduan tersimpan: /cara-pakai/'.$data['slug'].' ('.count($data['steps']).' langkah).');
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->required(),
            'steps' => $schema->array()->items($schema->object([
                'time_of_day' => $schema->string()->description('pagi, siang, atau malam')->required(),
                'title' => $schema->string()->required(),
                'how' => $schema->string(),
                'product_slug' => $schema->string(),
                'image' => $schema->string(),
            ]))->required(),
            'tips' => $schema->array()->items($schema->object(['title' => $schema->string()->required(), 'body' => $schema->string()->required()])),
            'guide_live' => $schema->boolean(),
            'guide_on_home' => $schema->boolean(),
        ];
    }
}
