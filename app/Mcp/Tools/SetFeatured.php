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

#[Description('Pin atau lepas pin satu paket di halaman Home.')]
class SetFeatured extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate(['slug' => 'required|exists:bundles,slug', 'pinned' => 'required|boolean']);
        Bundle::where('slug', $data['slug'])->update(['pinned' => $data['pinned']]);

        return Response::text('Tersimpan.');
    }

    public function schema(JsonSchema $schema): array
    {
        return ['slug' => $schema->string()->required(), 'pinned' => $schema->boolean()->required()];
    }
}
