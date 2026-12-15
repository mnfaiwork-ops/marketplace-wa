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

#[Description('Tambah order asli dari FairTrack untuk notifikasi pembelian. Kirim sapaan, kota, dan opsional nama depan. Nama disensor di server (Bintang jadi Bi*****) dan hanya bentuk sensor yang disimpan. Jangan kirim nama belakang atau nomor HP.')]
class AddRecentOrders extends ScopedTool
{
    protected string $scope = 'catalog:write';

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'rows' => 'required|array|min:1|max:50',
            'rows.*.honorific' => 'required|in:Bunda,Kak',
            'rows.*.first_name' => 'nullable|string|max:40',
            'rows.*.keep' => 'nullable|integer|min:0|max:3',
            'rows.*.city' => 'required|string|max:60',
            'rows.*.bundle' => 'required|exists:bundles,slug',
            'rows.*.ordered_at' => 'required|date|before_or_equal:now',
        ]);
        foreach ($data['rows'] as $row) {
            RecentOrder::create([
                'honorific' => $row['honorific'], 'buyer_name' => ($row['first_name'] ?? null) ? RecentOrder::mask($row['first_name'], $row['keep'] ?? 2) : null, 'city' => $row['city'], 'ordered_at' => $row['ordered_at'],
                'bundle_name' => Bundle::where('slug', $row['bundle'])->value('name'),
            ]);
        }

        return Response::text(count($data['rows']).' order ditambahkan.');
    }

    public function schema(JsonSchema $schema): array
    {
        return ['rows' => $schema->array()->items($schema->object([
            'honorific' => $schema->string()->enum(['Bunda', 'Kak'])->required(),
            'first_name' => $schema->string()->description('opsional, nama depan saja'),
            'keep' => $schema->integer()->description('huruf awal yang tampil, 0 sampai 3, default 2'),
            'city' => $schema->string()->required(),
            'bundle' => $schema->string()->description('slug paket')->required(),
            'ordered_at' => $schema->string()->description('ISO 8601')->required(),
        ]))->required()];
    }
}
