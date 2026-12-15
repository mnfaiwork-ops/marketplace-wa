<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Bundle extends Model
{
    public $timestamps = false;

    public const TIMES = ['pagi', 'siang', 'malam'];

    protected $guarded = [];

    protected $casts = [
        'needs' => 'array', 'product_slugs' => 'array', 'items' => 'array', 'routine' => 'array', 'story' => 'array',
        'price_ends_on' => 'date', 'metrics_at' => 'datetime',
        'published' => 'boolean', 'guide_live' => 'boolean', 'guide_on_home' => 'boolean', 'draft' => 'boolean', 'available' => 'boolean', 'pinned' => 'boolean',
    ];

    public function guideSteps(): HasMany
    {
        return $this->hasMany(GuideStep::class)->orderBy('position')->orderBy('id');
    }

    public function guideTips(): HasMany
    {
        return $this->hasMany(GuideTip::class)->orderBy('position')->orderBy('id');
    }

    /** A guide is public when it is switched on and has at least one step. */
    public function hasLiveGuide(): bool
    {
        return $this->guide_live && $this->guideSteps->isNotEmpty();
    }

    /**
     * Published bundles: pinned first, then by FT score, then by manual position.
     * Bundles without metrics score 0, so position decides until FT data arrives.
     */
    public static function ranked(): Collection
    {
        $all = static::where('published', true)->get();
        $max = fn (string $col) => max((float) $all->max($col), 1);
        [$units, $gmv, $repeat] = [$max('units_30d'), $max('gmv_30d'), $max('repeat_rate')];

        return $all->sortBy(fn (Bundle $b) => [
            $b->pinned ? 0 : 1,
            -($b->units_30d / $units + $b->gmv_30d / $gmv + $b->repeat_rate / $repeat),
            $b->position,
        ])->values();
    }

    /** A campaign price lapses after price_ends_on; the normal total (was_price) applies again. */
    public function promoRunning(): bool
    {
        return ! $this->price_ends_on || $this->price_ends_on->gte(today());
    }

    public function currentPrice(): int
    {
        return $this->promoRunning() ? $this->price : ($this->was_price ?? $this->price);
    }

    public function strikePrice(): ?int
    {
        return $this->promoRunning() && $this->was_price > $this->price ? $this->was_price : null;
    }

    public function currentTag(): ?string
    {
        return $this->promoRunning() ? $this->tag : null;
    }
}
