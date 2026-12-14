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

#[Description('Kunjungan, klik WhatsApp, kedalaman scroll cerita, dan klik per link CS.')]
class GetClickStats extends ScopedTool
{
    protected string $scope = 'analytics:read';

    public function handle(Request $request): Response
    {
        $data = $request->validate(['days' => 'sometimes|integer|between:1,180']);

        return Response::json(Stats::summary($data['days'] ?? 7));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['days' => $schema->integer()];
    }
}
