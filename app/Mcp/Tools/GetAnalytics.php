<?php

namespace App\Mcp\Tools;

use App\Services\Stats;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Analitik pengunjung anonim: device unik, kunjungan baru dan kembali, funnel sampai klik WhatsApp, halaman terakhir sebelum keluar, per sumber dan device, scroll dan waktu aktif per halaman. days 7 atau 30.')]
class GetAnalytics extends ScopedTool
{
    protected string $scope = 'analytics:read';

    public function handle(Request $request): Response
    {
        $data = $request->validate(['days' => 'sometimes|integer|in:7,30']);

        return Response::json(Stats::analytics($data['days'] ?? 7));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['days' => $schema->integer()->enum([7, 30])];
    }
}
