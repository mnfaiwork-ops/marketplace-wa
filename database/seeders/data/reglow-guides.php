<?php

/*
 * Draft usage guides. Product text is condensed from the Product Knowledge notes in the vault
 * (18 Product Knowledge/Reglow/Products). Toner and Physical Sunscreen are not catalogue products yet,
 * so their steps carry their own text and a library photo. Needs product-team approval before going live.
 */
$serum = 'Setelah cuci muka dan toner, tuang 2 sampai 4 pump serum, ratakan ke wajah, lalu biarkan meresap. Pakai pagi dan malam. Kalau dipakai pagi, akhiri dengan sunscreen.';
$night = 'Setelah cuci muka dan serum, ambil secukupnya, ratakan ke seluruh wajah dan tepuk lembut. Pakai teratur di malam hari.';
$day = 'Setelah cuci muka, toner, dan serum, ambil secukupnya, ratakan ke seluruh wajah dan tepuk lembut. Pakai pagi sebelum beraktivitas.';
$luxury = 'Pakai paling akhir. Kocok dulu, lalu semprot ke wajah dan leher dari jarak sekitar 20 cm dengan mata tertutup, atau semprot ke tangan lalu ratakan. Lakukan 15 menit sebelum kena matahari dan ulangi tiap 2 jam.';
$toner = 'Setelah cuci muka, tuang ke tangan, usap lalu tepuk pelan di wajah dan leher. Tidak perlu dibilas.';
$physical = 'Langkah terakhir di pagi hari. Oleskan sebanyak dua ruas jari ke wajah dan leher, 15 menit sebelum kena matahari. Ulangi tiap 2 jam.';

$product = fn (string $time, string $title, string $slug) => ['time_of_day' => $time, 'title' => $title, 'product_slug' => $slug];
$extra = fn (string $time, string $title, string $how, string $photo) => ['time_of_day' => $time, 'title' => $title, 'how' => $how, 'image' => "lib/{$photo}-kemasan.webp"];

return [
    'products' => [
        'perfect-glowing-serum' => ['how_to' => $serum, 'summary' => 'Serum dengan Tranexamic Acid, Niacinamide, Lemon Extract, dan Ascorbyl Glucoside untuk membantu mencerahkan, meratakan warna kulit, dan menyamarkan flek. Trehalose dan D-Panthenol membantu menenangkan dan menjaga kelembapan.'],
        'night-cream' => ['how_to' => $night, 'summary' => 'Krim malam dengan Tranexamic Acid, Niacinamide, Vitamin E, dan Ascorbyl Glucoside untuk membantu mencerahkan kulit. Trehalose dan Ceramide mengunci kelembapan dan membantu memperbaiki skin barrier.'],
        'day-cream' => ['how_to' => $day, 'bpom' => 'BPOM NA18240111649', 'summary' => 'Krim siang dengan Centella Asiatica, Niacinamide, dan Allantoin untuk membantu mencerahkan dan menenangkan kulit. Betaine dan Sodium Hyaluronate menjaga kelembapan, dengan efek tone up natural.'],
        'sunscreen-luxury' => ['how_to' => $luxury, 'bpom' => 'BPOM NA18231701736', 'summary' => 'Sunscreen spray SPF 50 PA+++ tanpa alkohol dan tanpa fragrance, dengan 3x Ceramide, Alpha Bisabolol, Niacinamide, dan Vitamin E.'],
    ],
    'bundles' => [
        'glow-pagi-malam' => [
            $product('pagi', 'Perfect Glowing Serum', 'perfect-glowing-serum'),
            $extra('pagi', 'Physical Sunscreen', $physical, 'physical-sunscreen'),
            $product('malam', 'Perfect Glowing Serum', 'perfect-glowing-serum'),
            $product('malam', 'Night Cream', 'night-cream'),
        ],
        'glow-bersih-cerah' => [
            $extra('pagi', '2in1 Toner', $toner, 'toner-2in1'),
            $product('pagi', 'Perfect Glowing Serum', 'perfect-glowing-serum'),
            $extra('malam', '2in1 Toner', $toner, 'toner-2in1'),
            $product('malam', 'Perfect Glowing Serum', 'perfect-glowing-serum'),
            $product('malam', 'Night Cream', 'night-cream'),
        ],
        'glow-siang-hari' => [
            $product('pagi', 'Perfect Glowing Serum', 'perfect-glowing-serum'),
            $product('pagi', 'Day Cream', 'day-cream'),
            $product('pagi', 'Sunscreen Luxury', 'sunscreen-luxury'),
        ],
    ],
];
