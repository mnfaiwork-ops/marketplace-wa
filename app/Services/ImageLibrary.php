<?php

namespace App\Services;

/**
 * Ready-made WebP photos committed under public/img/{brand}/lib. MCP tools pick from here by name,
 * so most changes need no upload. File names start with the product slug, then the kind of shot.
 */
class ImageLibrary
{
    /** Gallery order for a product. The packshot is left out because it is already the main photo. */
    private const KINDS = ['tangan', 'model', 'model-2', 'depan', 'kemasan-2', 'duo'];

    /** @return array<string> paths relative to public/img/{brand}, such as "lib/dark-spot-kemasan.webp" */
    public static function all(): array
    {
        $files = glob(public_path('img/'.config('brand.key').'/lib/*.webp')) ?: [];

        return array_map(fn ($f) => 'lib/'.basename($f), $files);
    }

    public static function has(string $path): bool
    {
        return in_array($path, self::all(), true);
    }

    /** Accepts "lib/x.webp" or "x.webp" and returns the library path, or null when no such photo exists. */
    public static function resolve(string $name): ?string
    {
        $path = 'lib/'.preg_replace('#^lib/#', '', $name);

        return self::has($path) ? $path : null;
    }

    /** @return array<string> default gallery for a product, matched on file name */
    public static function defaultsFor(string $slug): array
    {
        $names = array_map(fn ($k) => "lib/{$slug}-{$k}.webp", self::KINDS);
        if (str_starts_with($slug, 'ginseng-pdrn-')) {
            $names[] = 'lib/ginseng-pdrn-duo.webp';
        }

        return array_values(array_filter($names, self::has(...)));
    }
}
