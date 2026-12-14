<?php

namespace App\Services;

use App\Models\Bundle;
use App\Models\Promo;

/** Read-only data shared by the REST API and the MCP tools. No customer data lives here. */
class ApiData
{
    public static function days(mixed $value): int
    {
        return (int) $value === 30 ? 30 : 7;
    }

    public static function summary(int $days): array
    {
        return ['brand' => config('brand.key')] + Stats::summary($days);
    }

    public static function analytics(int $days): array
    {
        return ['brand' => config('brand.key')] + Stats::analytics($days);
    }

    public static function bundles(): array
    {
        return Bundle::ranked()->map(fn (Bundle $b) => [
            'slug' => $b->slug,
            'name' => $b->name,
            'contents' => $b->contents,
            'price' => (int) $b->price,
            'was_price' => $b->was_price ? (int) $b->was_price : null,
            'price_ends_on' => $b->price_ends_on?->toDateString(),
            'available' => (bool) $b->available,
            'pinned' => (bool) $b->pinned,
            'url' => route('bundle', $b->slug),
        ])->all();
    }

    public static function promos(): array
    {
        return Promo::orderBy('position')->get()->map(fn (Promo $p) => [
            'slug' => $p->slug,
            'title' => $p->title,
            'body' => $p->body,
            'when' => $p->when_label,
            'starts_on' => $p->starts_on?->toDateString(),
            'ends_on' => $p->ends_on?->toDateString(),
            'active' => (bool) $p->active,
        ])->all();
    }
}
