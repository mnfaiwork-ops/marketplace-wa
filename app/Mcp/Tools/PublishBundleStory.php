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

#[Description('Terbitkan halaman cerita untuk paket: daftar chapter berisi title, body, dan facts opsional.')]
class PublishBundleStory extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => 'required|exists:bundles,slug',
            'chapters' => 'required|array|min:2|max:8',
            'chapters.*.title' => 'required|string|max:120',
            'chapters.*.body' => 'nullable|string|max:500',
            'chapters.*.facts' => 'sometimes|array|max:4',
            'chapters.*.facts.*' => 'array|size:2',
            'chapters.*.facts.*.*' => 'string|max:80',
        ]);
        $chapters = array_map(fn ($c) => $c + ['body' => ''], $data['chapters']);
        $chapters[array_key_last($chapters)]['price'] = true;
        Bundle::where('slug', $data['slug'])->firstOrFail()->update(['story' => $chapters]);

        return Response::text('Cerita terbit di /paket/'.$data['slug']);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->required(),
            'chapters' => $schema->array()->items($schema->object([
                'title' => $schema->string()->required(),
                'body' => $schema->string(),
                'facts' => $schema->array()->items($schema->array()->items($schema->string())),
            ]))->required(),
        ];
    }
}
