<?php

$item = fn (string $name, string $when, int $was, int $now) => compact('name', 'when', 'was', 'now');
$serum = fn (string $when) => $item('Perfect Glowing Serum 20 mL', $when, 90000, 75000);
$night = $item('Intensive Whitening Night Cream 20 g', 'Malam', 95000, 85500);
$pg = ['price_ends_on' => '2026-12-20', 'tag' => 'Mega Sale Serum PG', 'promo_slug' => 'mega-sale-serum-pg', 'draft' => true];

return [
    'products' => [
        ['slug' => 'perfect-glowing-serum', 'image' => 'lib/perfect-glowing-serum-kemasan.webp', 'name' => 'Perfect Glowing Serum 20 mL', 'short' => 'Perfect Glowing Serum', 'price' => 90000],
        ['slug' => 'night-cream', 'image' => 'lib/night-cream-kemasan.webp', 'name' => 'Intensive Whitening Night Cream', 'short' => 'Night Cream', 'price' => 95000],
        ['slug' => 'day-cream', 'image' => 'lib/day-cream-kemasan.webp', 'name' => 'Rejuvenating Day Cream', 'short' => 'Day Cream', 'price' => 99000],
        ['slug' => 'sunscreen-luxury', 'image' => 'lib/sunscreen-luxury-kemasan.webp', 'name' => 'Sunscreen Luxury 30 mL', 'short' => 'Sunscreen Luxury', 'price' => 99000],
    ],
    'bundles' => [
        $pg + ['slug' => 'glow-pagi-malam', 'code' => 'PG1', 'name' => 'Glow Pagi Malam', 'contents' => 'Perfect Glowing Serum, Intensive Whitening Night Cream, Protect+ Physical Sunscreen', 'price' => 250500, 'was_price' => 285000, 'needs' => ['flek'], 'product_slugs' => ['perfect-glowing-serum', 'night-cream'],
            'items' => [$serum('Pagi dan malam'), $night, $item('Protect+ Physical Sunscreen SPF 40 30 mL', 'Pagi', 100000, 90000)]],
        $pg + ['slug' => 'glow-bersih-cerah', 'code' => 'PG2', 'name' => 'Glow Bersih Cerah', 'contents' => 'Perfect Glowing Serum, Intensive Whitening Night Cream, 2in1 Toner', 'price' => 249600, 'was_price' => 284000, 'needs' => ['malam'], 'product_slugs' => ['perfect-glowing-serum', 'night-cream'],
            'items' => [$item('2in1 Toner Micellar Water 150 mL', 'Sebelum serum', 99000, 89100), $serum('Pagi dan malam'), $night]],
        $pg + ['slug' => 'glow-siang-hari', 'code' => 'PG3', 'name' => 'Glow Siang Hari', 'contents' => 'Perfect Glowing Serum, Rejuvenating Day Cream, Sunscreen Luxury', 'price' => 253200, 'was_price' => 288000, 'needs' => ['pagi'], 'product_slugs' => ['perfect-glowing-serum', 'day-cream', 'sunscreen-luxury'],
            'items' => [$serum('Setelah toner'), $item('Rejuvenating Intensive Cream 20 g', 'Pagi', 99000, 89100), $item('Sunscreen Luxury SPF 50 30 mL', 'Paling akhir', 99000, 89100)]],
    ],
    'promos' => [
        ['slug' => 'mega-sale-serum-pg', 'title' => 'Mega Sale Serum PG', 'body' => 'Perfect Glowing Serum dari Rp90 rb jadi Rp75 rb di semua paket.', 'when_label' => 'Sampai 20 Des', 'starts_on' => '2026-12-11', 'ends_on' => '2026-12-20', 'price_prefix' => 'mulai', 'was_price' => 284000, 'price' => 249600, 'key_visual' => 'kv-megasale.webp', 'poster' => 'poster-megasale.webp', 'poster_alt' => 'Mega Sale Perfect Glowing Serum: Glow Pagi Malam Rp250.500, Glow Bersih Cerah Rp249.600, Glow Siang Hari Rp253.200'],
        ['slug' => 'double-untung', 'title' => 'Beli 2 Serum PG', 'body' => 'Beli 2 atau 3 produk yang sama lebih hemat.', 'when_label' => 'Double Untung, selalu ada', 'was_price' => 180000, 'price' => 154000, 'key_visual' => 'kv-dobel.webp', 'poster' => 'poster-dobel.webp', 'poster_alt' => 'Promo Double Untung: beli 2 atau 3 produk yang sama lebih hemat'],
        ['slug' => 'tebus-glow-holiday', 'title' => 'Tebus Glow Holiday', 'body' => 'Paketnya diskon 20%. Tambah Rp1.000, dapat satu produk lagi.', 'when_label' => '21 sampai 31 Des', 'starts_on' => '2026-12-21', 'ends_on' => '2026-12-31', 'price_prefix' => 'mulai', 'was_price' => 231250, 'price' => 186000, 'key_visual' => 'kv-tebus.webp', 'poster' => 'poster-tebus.webp', 'poster_alt' => 'Tebus Glow Holiday: lima paket, mulai 21 Desember'],
    ],
];
