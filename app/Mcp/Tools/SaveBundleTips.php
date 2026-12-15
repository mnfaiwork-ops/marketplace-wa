<?php

namespace App\Mcp\Tools;

use App\Models\Bundle;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Ganti seluruh tips Bundle Knowledge satu paket (pertanyaan dan jawaban di akhir panduan). Daftar kosong menghapus semua tips.')]
class SaveBundleTips extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => 'required|exists:bundles,slug',
            'tips' => 'present|array|max:10',
            'tips.*.title' => 'required|string|max:120',
            'tips.*.body' => 'required|string|max:500',
        ]);
        self::replace(Bundle::where('slug', $data['slug'])->firstOrFail(), $data['tips']);

        return Response::text('Tips tersimpan: '.count($data['tips']).' item.');
    }

    /** @param  array<int, array{title: string, body: string}>  $tips */
    public static function replace(Bundle $bundle, array $tips): void
    {
        $bundle->guideTips()->delete();
        foreach (array_values($tips) as $i => $t) {
            $bundle->guideTips()->create(['title' => $t['title'], 'body' => $t['body'], 'position' => $i + 1]);
        }
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->required(),
            'tips' => $schema->array()->items($schema->object(['title' => $schema->string()->required(), 'body' => $schema->string()->required()]))->required(),
        ];
    }
}
