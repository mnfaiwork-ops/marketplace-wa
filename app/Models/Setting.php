<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $guarded = [];

    /** Switches shown in admin, with their default when never set. */
    public const FLAGS = ['home_bundles' => false, 'skin_check' => false, 'home_guide' => false, 'chat_cat' => true];

    public static function flag(string $key): bool
    {
        $value = static::find($key)?->value;

        return $value === null ? self::FLAGS[$key] : $value === '1';
    }

    public static function setFlag(string $key, bool $on): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $on ? '1' : '0']);
    }
}
