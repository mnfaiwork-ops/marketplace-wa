<?php

function rupiah(int $amount): string
{
    return 'Rp'.number_format($amount, 0, ',', '.');
}

function brand_name(): string
{
    return config('brand.names')[config('brand.key')] ?? ucfirst(config('brand.key'));
}

function brand_img(string $file): string
{
    return asset('img/'.config('brand.key').'/'.$file);
}
