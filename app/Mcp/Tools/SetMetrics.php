<?php

namespace App\Mcp\Tools;

use App\Models\Bundle;
use App\Models\Promo;
use App\Models\RecentOrder;
use App\Services\Stats;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Isi metrik 30 hari dari FairTrack (unit, GMV, repeat rate persen) untuk mengurutkan paket.')]
class SetMetrics extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'rows' => 'required|array|min:1|max:100',
            'rows.*.slug' => 'required|exists:bundles,slug',
            'rows.*.units_30d' => 'required|integer|min:0',
            'rows.*.gmv_30d' => 'required|integer|min:0',
            'rows.*.repeat_rate' => 'required|numeric|between:0,100',
        ]);
        foreach ($data['rows'] as $row) {
            Bundle::where('slug', $row['slug'])->update(collect($row)->only(['units_30d', 'gmv_30d', 'repeat_rate'])->all() + ['metrics_at' => now()]);
        }

        return Response::text(count($data['rows']).' paket diperbarui.');
    }

    public function schema(JsonSchema $schema): array
    {
        return ['rows' => $schema->array()->items($schema->object([
            'slug' => $schema->string()->required(),
            'units_30d' => $schema->integer()->required(),
            'gmv_30d' => $schema->integer()->required(),
            'repeat_rate' => $schema->number()->required(),
        ]))->required()];
    }
}
