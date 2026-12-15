<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'active' => 'boolean'];

    public function scopeVisible($query)
    {
        return $query->where('active', true)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', today()->toDateString()))
            ->orderBy('position');
    }

    public function started(): bool
    {
        return ! $this->starts_on || $this->starts_on->lte(today());
    }

    /** Rupiah saved at the advertised price. Null when the promo has no was_price to compare with. */
    public function savedAmount(): ?int
    {
        return $this->was_price && $this->price && $this->was_price > $this->price ? $this->was_price - $this->price : null;
    }

    public function savingPercent(): ?int
    {
        return $this->savedAmount() ? (int) round($this->savedAmount() / $this->was_price * 100) : null;
    }

    /** Whole days left including today; null for promos with no end date. */
    public function daysLeft(): ?int
    {
        return $this->ends_on ? max(0, today()->diffInDays($this->ends_on, false)) : null;
    }

    /** Countdown line built from dates only, so it never claims urgency the data does not have. */
    public function countdown(): string
    {
        if (! $this->started()) {
            return 'Mulai '.$this->starts_on->translatedFormat('j M');
        }
        $left = $this->daysLeft();
        if ($left === null) {
            return $this->when_label;
        }

        return match (true) {
            $left === 0 => 'Hari terakhir',
            $left <= 5 => "Tinggal {$left} hari",
            default => 'Sampai '.$this->ends_on->translatedFormat('j M'),
        };
    }
}
