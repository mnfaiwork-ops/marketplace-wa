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

#[Description('Ubah judul, isi, label waktu, periode, atau status aktif satu promo.')]
class UpdatePromo extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => 'required|exists:promos,slug',
            'title' => 'sometimes|string|max:120',
            'body' => 'sometimes|string|max:500',
            'when_label' => 'sometimes|string|max:80',
            'starts_on' => 'sometimes|nullable|date',
            'ends_on' => 'sometimes|nullable|date',
            'active' => 'sometimes|boolean',
        ]);
        Promo::where('slug', $data['slug'])->firstOrFail()->update(collect($data)->except('slug')->all());

        return Response::text('Tersimpan.');
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->required(),
            'title' => $schema->string(),
            'body' => $schema->string(),
            'when_label' => $schema->string(),
            'starts_on' => $schema->string()->description('YYYY-MM-DD'),
            'ends_on' => $schema->string()->description('YYYY-MM-DD'),
            'active' => $schema->boolean(),
        ];
    }
}
