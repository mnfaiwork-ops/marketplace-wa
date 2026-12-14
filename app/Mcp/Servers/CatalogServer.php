<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Katalog WA')]
#[Version('1.0.0')]
#[Instructions('Mengatur katalog web repeat-order satu brand. Panggil list_catalog dulu untuk slug.')]
class CatalogServer extends Server
{
    protected array $tools = [
        Tools\ListCatalog::class,
        Tools\SetFeatured::class,
        Tools\SetMetrics::class,
        Tools\UpdatePromo::class,
        Tools\PublishBundleStory::class,
        Tools\GetClickStats::class,
        Tools\GetAnalytics::class,
        Tools\AddRecentOrders::class,
    ];
}
