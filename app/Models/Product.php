<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['ingredients' => 'array', 'gallery' => 'array', 'published' => 'boolean'];

    public function scopePublished($query)
    {
        return $query->where('published', true);
    }
}
