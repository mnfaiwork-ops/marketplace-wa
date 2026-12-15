<?php

namespace App\Mcp\Tools;

use App\Models\Setting;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Nyalakan atau matikan bagian Home: home_bundles (Paket bulan ini), skin_check (Cek kulit), home_guide (Bundle Knowledge). Hanya saklar yang dikirim yang berubah. Tanpa argumen: hanya membaca status.')]
class SetHomeSections extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate(array_fill_keys(array_keys(Setting::FLAGS), 'nullable|boolean'));

        foreach (array_filter($data, fn ($v) => $v !== null) as $key => $on) {
            Setting::setFlag($key, (bool) $on);
        }

        return Response::json(collect(Setting::FLAGS)->map(fn ($default, $key) => Setting::flag($key))->all());
    }

    public function schema(JsonSchema $schema): array
    {
        return array_map(fn () => $schema->boolean(), Setting::FLAGS);
    }
}
