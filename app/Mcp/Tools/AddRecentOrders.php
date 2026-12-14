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

#[Description('Tambah order asli dari FairTrack untuk notifikasi pembelian. Kirim sapaan dan kota saja, tanpa nama atau nomor HP.')]
class AddRecentOrders extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'rows' => 'required|array|min:1|max:50',
            'rows.*.honorific' => 'required|in:Bunda,Kak',
            'rows.*.city' => 'required|string|max:60',
            'rows.*.bundle' => 'required|exists:bundles,slug',
            'rows.*.ordered_at' => 'required|date|before_or_equal:now',
        ]);
        foreach ($data['rows'] as $row) {
            RecentOrder::create([
                'honorific' => $row['honorific'], 'city' => $row['city'], 'ordered_at' => $row['ordered_at'],
                'bundle_name' => Bundle::where('slug', $row['bundle'])->value('name'),
            ]);
        }

        return Response::text(count($data['rows']).' order ditambahkan.');
    }

    public function schema(JsonSchema $schema): array
    {
        return ['rows' => $schema->array()->items($schema->object([
            'honorific' => $schema->string()->enum(['Bunda', 'Kak'])->required(),
            'city' => $schema->string()->required(),
            'bundle' => $schema->string()->description('slug paket')->required(),
            'ordered_at' => $schema->string()->description('ISO 8601')->required(),
        ]))->required()];
    }
}
