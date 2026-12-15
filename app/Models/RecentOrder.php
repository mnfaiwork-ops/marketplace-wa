<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecentOrder extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['ordered_at' => 'datetime'];

    /** "Bintang" with keep=2 gives "Bi*****". Only the first word counts; at least one letter is always hidden. */
    public static function mask(string $name, int $keep = 2): string
    {
        $first = mb_substr(trim(preg_split('/\s+/u', trim($name))[0] ?? ''), 0, 20);
        $len = mb_strlen($first);
        if ($len === 0) {
            return '';
        }
        $keep = max(0, min($keep, $len - 1));

        return mb_substr($first, 0, $keep).str_repeat('*', max($len - $keep, 3));
    }

    public function label(): string
    {
        return trim("{$this->honorific} {$this->buyer_name}");
    }
}
