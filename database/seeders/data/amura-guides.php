<?php

/*
 * Draft usage guides. "how" is left empty here and copied from the product's own how_to (Product Knowledge notes).
 * Day Cream and Night Cream have no usage text in the source, so their steps stay without one.
 * The step order follows the usual skincare order and needs product-team approval before a guide is switched on.
 */
$step = fn (string $time, string $title, string $slug) => ['time_of_day' => $time, 'title' => $title, 'product_slug' => $slug];

return [
    'products' => [],
    'bundles' => [
        'gold-lawan-flek' => [
            $step('pagi', 'Cuci muka', 'gentle-cleanser'),
            $step('pagi', 'New Gold Serum', 'new-gold-serum'),
            $step('pagi', 'Dark Spot', 'dark-spot'),
            $step('pagi', 'CeraBright', 'cerabright'),
            $step('malam', 'Cuci muka', 'gentle-cleanser'),
            $step('malam', 'New Gold Serum', 'new-gold-serum'),
            $step('malam', 'Dark Spot', 'dark-spot'),
        ],
        'gold-siang-cerah' => [
            $step('pagi', 'New Gold Serum', 'new-gold-serum'),
            $step('pagi', 'Day Cream', 'day-cream'),
            $step('pagi', 'Tinted Sunscreen', 'tinted-sunscreen'),
            $step('malam', 'New Gold Serum', 'new-gold-serum'),
        ],
        'gold-sampai-malam' => [
            $step('pagi', 'New Gold Serum', 'new-gold-serum'),
            $step('pagi', 'Day Cream', 'day-cream'),
            $step('pagi', 'Tinted Sunscreen', 'tinted-sunscreen'),
            $step('malam', 'New Gold Serum', 'new-gold-serum'),
            $step('malam', 'Night Cream', 'night-cream'),
        ],
        'beli-2-new-gold-serum' => [
            $step('pagi', 'New Gold Serum', 'new-gold-serum'),
            $step('malam', 'New Gold Serum', 'new-gold-serum'),
        ],
    ],
];
