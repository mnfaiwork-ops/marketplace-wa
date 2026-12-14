<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SkinCheck extends Model
{
    protected $guarded = [];

    protected $casts = ['clicked_wa' => 'boolean'];
}
