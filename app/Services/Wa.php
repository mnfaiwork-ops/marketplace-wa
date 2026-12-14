<?php

namespace App\Services;

use App\Models\CsAgent;

/** Picks the WhatsApp number: the CS whose link the visitor came through, else the main number. */
class Wa
{
    public static function agent(): ?CsAgent
    {
        $code = session('cs');

        return $code ? CsAgent::where('code', $code)->where('active', true)->first() : null;
    }

    public static function url(string $text): string
    {
        $number = self::agent()?->wa_number ?? config('brand.wa_number');

        return 'https://wa.me/'.preg_replace('/\D/', '', (string) $number).'?text='.rawurlencode($text);
    }
}
