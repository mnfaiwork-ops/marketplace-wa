<?php

namespace App\Mcp\Tools;

use App\Models\Bundle;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Ubah urutan langkah panduan di satu waktu. Kirim semua id langkah waktu itu (dari get_guide) dalam urutan baru.')]
class ReorderGuideSteps extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => 'required|exists:bundles,slug',
            'time_of_day' => ['required', Rule::in(Bundle::TIMES)],
            'ids' => 'required|array|min:1|max:30',
            'ids.*' => 'integer',
        ]);
        $bundle = Bundle::where('slug', $data['slug'])->firstOrFail();
        $current = $bundle->guideSteps()->where('time_of_day', $data['time_of_day'])->pluck('id')->all();

        if (count($data['ids']) !== count(array_unique($data['ids'])) || array_diff($current, $data['ids']) || array_diff($data['ids'], $current)) {
            return Response::error('ids harus persis semua langkah di waktu ini, tanpa duplikat. Lihat get_guide.');
        }
        DB::transaction(fn () => collect($data['ids'])->each(fn ($id, $i) => $bundle->guideSteps()->whereKey($id)->update(['position' => $i + 1])));

        return Response::text('Urutan '.$data['time_of_day'].' diperbarui.');
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->required(),
            'time_of_day' => $schema->string()->description('pagi, siang, atau malam')->required(),
            'ids' => $schema->array()->items($schema->integer())->required(),
        ];
    }
}
