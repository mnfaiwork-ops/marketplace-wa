<?php

namespace App\Services;

use App\Models\Bundle;
use Illuminate\Support\Collection;

/**
 * Three-question skin check. Answers map to a bundle "need"; the top ranked bundle with that need is shown.
 * DRAFT: the answer-to-need mapping waits for Prodev review. A null need means "consult CS first".
 */
class SkinQuiz
{
    public const QUESTIONS = [
        'concern' => ['Yang paling mengganggu sekarang?', [
            'flek' => 'Flek atau noda gelap',
            'kusam' => 'Kulit kusam',
            'berminyak' => 'Berminyak dan gampang jerawatan',
            'kering' => 'Kering dan terasa ketarik',
            'sensitif' => 'Gampang merah atau perih',
        ]],
        'skin' => ['Menjelang siang, wajahmu biasanya...', [
            'mengilap' => 'Mengilap di seluruh wajah',
            'tzone' => 'Mengilap di dahi dan hidung saja',
            'normal' => 'Biasa saja',
            'kering' => 'Terasa kering',
        ]],
        'time' => ['Kapan kamu paling sempat pakai skincare?', [
            'pagi' => 'Pagi',
            'malam' => 'Malam',
            'keduanya' => 'Pagi dan malam',
        ]],
    ];

    public const HEADLINES = [
        'flek' => 'Fokus ke flek dulu',
        'kusam' => 'Fokus bikin kulit lebih cerah',
        'berminyak' => 'Fokus ke minyak dan jerawat',
        'kering' => 'Fokus ke kelembapan',
        'sensitif' => 'Kulitmu perlu yang aman dulu',
    ];

    /** brand => concern => need, or [time => need] when the routine time decides. */
    private const NEED = [
        'amura' => [
            'flek' => 'flek',
            'kusam' => ['pagi' => 'cerah', 'malam' => 'lengkap', 'keduanya' => 'lengkap'],
            'berminyak' => null,
            'kering' => 'lengkap',
            'sensitif' => null,
        ],
        'reglow' => [
            'flek' => 'flek',
            'kusam' => ['pagi' => 'pagi', 'malam' => 'malam', 'keduanya' => 'flek'],
            'berminyak' => null,
            'kering' => 'malam',
            'sensitif' => null,
        ],
    ];

    public static function rules(): array
    {
        return collect(self::QUESTIONS)->map(fn ($q) => 'required|in:'.implode(',', array_keys($q[1])))->all();
    }

    public static function bundle(array $answers, Collection $ranked): ?Bundle
    {
        $need = self::NEED[config('brand.key')][$answers['concern']] ?? null;
        if (is_array($need)) {
            $need = $need[$answers['time']] ?? null;
        }

        return $need ? $ranked->first(fn (Bundle $b) => $b->available && in_array($need, $b->needs ?? [], true)) : null;
    }

    /** Plain answer labels, in question order. */
    public static function labels(array $answers): array
    {
        return collect(self::QUESTIONS)->map(fn ($q, $key) => $q[1][$answers[$key]] ?? '-')->all();
    }

    /** Goes into the WhatsApp message as the note. Fits the 200-character note limit. */
    public static function note(array $answers): string
    {
        [$concern, $skin, $time] = array_values(self::labels($answers));

        return 'Hasil cek kulit: '.strtolower($concern).'. Menjelang siang '.strtolower($skin).'. Sempat skincare '.strtolower($time).'.';
    }
}
