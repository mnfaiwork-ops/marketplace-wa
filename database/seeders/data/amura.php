<?php

$spotRoutine = [
    'pagi' => [
        ['Cuci muka', 'Pakai facial wash, keringkan.'],
        ['New Gold Serum', '2 sampai 3 tetes, ratakan ke seluruh wajah.'],
        ['Dark Spot Treatment', 'Oles tipis hanya di area flek.'],
        ['CeraBright Sunscreen', 'Langkah terakhir. Ratakan ke seluruh wajah, oles ulang siang hari.'],
    ],
    'siang' => [
        ['CeraBright Sunscreen', 'Oles ulang di siang hari, terutama kalau banyak di luar ruangan.'],
    ],
    'malam' => [
        ['Cuci muka', 'Bersihkan sisa sunscreen dan makeup.'],
        ['New Gold Serum', '2 sampai 3 tetes, ratakan.'],
        ['Dark Spot Treatment', 'Oles tipis di area flek, biarkan meresap.'],
    ],
];

$spotTips = [
    ['title' => 'Kapan hasilnya terlihat?', 'body' => 'Menurut uji tim produk, flek mulai terlihat memudar setelah 14 hari pemakaian rutin pagi dan malam.'],
    ['title' => 'Boleh dipakai bersamaan dengan produk lain?', 'body' => 'Pakai urutan di panduan ini dulu. Tambah produk lain, tanya CS dulu.'],
    ['title' => 'Lagi hamil atau menyusui?', 'body' => 'New Gold Serum aman dipakai. Untuk produk lain, tanya CS dulu.'],
    ['title' => 'Kulit terasa perih?', 'body' => 'Berhenti dulu dan hubungi CS kami.'],
];

$spotStory = [
    ['title' => 'Pagi dimulai dari sunscreen.', 'body' => 'CeraBright Barrier Sunscreen SPF 50 PA+++. Krimnya ringan, cepat meresap, dan tidak meninggalkan whitecast.', 'image' => 'model-story-1.webp', 'alt' => 'Model Amura memegang sunscreen'],
    ['title' => 'Isi satu tube-nya.', 'body' => 'Niacinamide dan Tranexamic Acid bantu meratakan warna kulit. Ceramide dan Panthenol menjaga kulit tetap lembap selama kamu di luar.', 'facts' => [['Niacinamide 4%', 'Bantu mencerahkan'], ['Tranexamic Acid', 'Bantu samarkan noda'], ['GenoWhite 0,5%', 'Peptida untuk flek'], ['5x Ceramide', 'Jaga skin barrier']]],
    ['title' => 'Sebelumnya, Gold Serum.', 'body' => 'Dipakai sebelum sunscreen, pagi dan malam. Ada Nano Gold 24k dan Vitamin C untuk kulit yang tampak lebih cerah.', 'facts' => [['Nano Gold 24k', 'Bantu kulit terasa kencang'], ['Vitamin C (EAA) 3%', 'Bantu mencerahkan'], ['Niacinamide 4%', 'Jaga kelembapan'], ['Maple Tree 0,8%', 'Antioksidan']]],
    ['title' => 'Dark Spot untuk flek yang sudah ada.', 'body' => 'Gel bening tanpa pewangi, dioles tipis di area noda. Menurut uji tim produk, hasilnya mulai terlihat setelah 14 hari pemakaian.', 'facts' => [['Niacinamide 4%', 'Ratakan warna kulit'], ['Tranexamic Acid 2%', 'Hambat produksi melanin'], ['Hexylresorcinol 1%', 'Bantu pudarkan flek'], ['Trehalose 1%', 'Tenangkan kemerahan']]],
    ['title' => 'Urutan pakainya.', 'body' => 'Siang hari, oles ulang CeraBright kalau banyak di luar ruangan.', 'routine' => ['Pagi' => ['Gold Serum', 'Dark Spot', 'CeraBright'], 'Malam' => ['Gold Serum', 'Dark Spot']]],
    ['title' => 'Spot & Sun dalam satu paket.', 'body' => '', 'image' => 'model-story-6.webp', 'alt' => 'Model Amura memegang sunscreen', 'price' => true],
];

return [
    'products' => array_merge([
        ['slug' => 'new-gold-serum', 'image' => 'produk-new-gold-serum.webp', 'name' => 'New Gold Serum 20 mL', 'short' => 'New Gold', 'price' => 99000,
            'summary' => 'Serum untuk kulit yang tampak lebih cerah. Ada Nano Gold 24k dan Vitamin C, dipakai pagi dan malam sebelum sunscreen.',
            'how_to' => 'Setelah cuci muka, teteskan 2 sampai 3 tetes dan ratakan ke seluruh wajah. Pakai pagi dan malam.',
            'ingredients' => [['Nano Gold 24k', 'Bantu kulit terasa kencang'], ['Vitamin C (EAA) 3%', 'Bantu mencerahkan'], ['Niacinamide 4%', 'Jaga kelembapan'], ['Maple Tree 0,8%', 'Antioksidan']]],
        ['slug' => 'dark-spot', 'image' => 'produk-dark-spot.webp', 'name' => 'Spotless Radiance Dark Spot 10 mL', 'short' => 'Dark Spot', 'price' => 89000,
            'summary' => 'Gel bening tanpa pewangi untuk flek yang sudah ada. Dioles tipis di area noda.',
            'how_to' => 'Oles tipis hanya di area flek, pagi dan malam, setelah serum.',
            'ingredients' => [['Niacinamide 4%', 'Ratakan warna kulit'], ['Tranexamic Acid 2%', 'Hambat produksi melanin'], ['Hexylresorcinol 1%', 'Bantu pudarkan flek'], ['Trehalose 1%', 'Tenangkan kemerahan']]],
        ['slug' => 'cerabright', 'image' => 'produk-cerabright.webp', 'name' => 'CeraBright Barrier Sunscreen SPF 50 PA+++', 'short' => 'CeraBright', 'price' => 89000,
            'summary' => 'Sunscreen kimia yang ringan dan cepat meresap. Tidak meninggalkan whitecast, tidak bikin patchy, tanpa alkohol dan paraben.',
            'bpom' => 'BPOM NA18241703273 · hasil uji SPF 51,7',
            'how_to' => 'Pakai pagi hari sebagai langkah terakhir skincare, ratakan ke seluruh wajah. Oles ulang di siang hari.',
            'ingredients' => [['Niacinamide 4%', 'Bantu mencerahkan dan meratakan warna kulit'], ['Tranexamic Acid', 'Bantu menyamarkan noda'], ['GenoWhite 0,5%', 'Peptida untuk flek'], ['5x Ceramide 0,5%', 'Menjaga skin barrier'], ['Panthenol, Allantoin', 'Menenangkan kulit'], ['Ectoin, Green Tea, Licorice', 'Perlindungan tambahan']]],
    ], require __DIR__.'/amura-products.php'),
    'bundles' => [
        ['slug' => 'spot-and-sun', 'code' => 'B4', 'name' => 'Spot & Sun', 'contents' => 'New Gold Serum, Dark Spot Treatment, CeraBright Sunscreen SPF 50', 'price' => 263000, 'was_price' => 277000, 'needs' => ['flek'], 'product_slugs' => ['new-gold-serum', 'dark-spot', 'cerabright'], 'routine' => $spotRoutine, 'story' => $spotStory, 'tips' => $spotTips],
        ['slug' => 'gold-lawan-flek', 'code' => 'GS2', 'name' => 'Gold Lawan Flek', 'contents' => 'New Gold, Dark Spot, CeraBright, Gentle Cleanser', 'price' => 298600, 'was_price' => 343000, 'price_ends_on' => '2026-12-20', 'tag' => 'Mega Sale Gold Serum', 'promo_slug' => 'mega-sale-gold-serum', 'needs' => ['flek'], 'product_slugs' => ['new-gold-serum', 'dark-spot', 'cerabright']],
        ['slug' => 'gold-siang-cerah', 'code' => 'GS1', 'name' => 'Gold Siang Cerah', 'contents' => 'New Gold, Tinted Sunscreen, Day Cream', 'price' => 231100, 'was_price' => 268000, 'price_ends_on' => '2026-12-20', 'tag' => 'Mega Sale Gold Serum', 'promo_slug' => 'mega-sale-gold-serum', 'needs' => ['cerah'], 'product_slugs' => ['new-gold-serum', 'day-cream']],
        ['slug' => 'gold-sampai-malam', 'code' => 'GS3', 'name' => 'Gold Sampai Malam', 'contents' => 'New Gold, Tinted Sunscreen, Day Cream, Night Cream', 'price' => 303100, 'was_price' => 348000, 'price_ends_on' => '2026-12-20', 'tag' => 'Mega Sale Gold Serum', 'promo_slug' => 'mega-sale-gold-serum', 'needs' => ['cerah', 'lengkap'], 'product_slugs' => ['new-gold-serum', 'day-cream', 'night-cream']],
        ['slug' => 'beli-2-new-gold-serum', 'name' => 'Beli 2 New Gold Serum', 'contents' => '2x New Gold Serum 20 mL', 'price' => 186000, 'was_price' => 198000, 'tag' => 'Serba Dobel', 'promo_slug' => 'serba-dobel', 'needs' => ['cerah'], 'product_slugs' => ['new-gold-serum']],
    ],
    'promos' => [
        ['slug' => 'mega-sale-gold-serum', 'title' => 'Mega Sale Gold Serum', 'body' => 'Gold Serum jadi Rp79 rb kalau dibeli dalam paket 3 sampai 4 produk. Produk pendampingnya diskon 10%.', 'when_label' => 'Sampai 20 Des', 'starts_on' => '2026-12-11', 'ends_on' => '2026-12-20', 'price_prefix' => 'mulai', 'was_price' => 268000, 'price' => 231100, 'key_visual' => 'kv-megasale.webp', 'poster' => 'poster-megasale.webp', 'poster_alt' => 'Mega Sale Gold Serum: Gold Siang Cerah Rp231.100, Gold Lawan Flek Rp298.600, Gold Sampai Malam Rp303.100'],
        ['slug' => 'serba-dobel', 'title' => 'Beli 2 Gold Serum', 'body' => 'Beli 2 lebih hemat. Contoh: 2 New Gold Serum Rp186 rb, 2 Dark Spot Rp156 rb.', 'when_label' => 'Serba Dobel, selalu ada', 'was_price' => 198000, 'price' => 186000, 'key_visual' => 'kv-dobel.webp', 'poster' => 'poster-dobel.webp', 'poster_alt' => 'Serba Dobel: beli 2 New Gold Serum Rp186.000, 2 Dark Spot Rp156.000, dan produk lain'],
        ['slug' => 'tebus-seribu-liburan', 'title' => 'Tebus Seribu Liburan', 'body' => 'Paketnya diskon 20%. Tambah Rp1.000, dapat satu produk lagi.', 'when_label' => '21 sampai 31 Des', 'starts_on' => '2026-12-21', 'ends_on' => '2026-12-31', 'price_prefix' => 'mulai', 'was_price' => 187500, 'price' => 151000, 'key_visual' => 'kv-tebus.webp', 'poster' => 'poster-tebus.webp', 'poster_alt' => 'Tebus Seribu: Duo Ageless Rp151.000 dan Duo Samarkan Flek Rp189.000, mulai 21 Desember'],
    ],
];
