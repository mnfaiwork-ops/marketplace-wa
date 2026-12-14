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
}
