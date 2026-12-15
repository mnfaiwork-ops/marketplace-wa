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
        Tools\SaveProduct::class,
        Tools\SetProductImage::class,
        Tools\SetProductGallery::class,
        Tools\ListImageLibrary::class,
        Tools\DeleteProduct::class,
        Tools\SaveBundle::class,
        Tools\DeleteBundle::class,
        Tools\SetPromoImage::class,
        Tools\GetGuide::class,
        Tools\SaveGuide::class,
        Tools\ReorderGuideSteps::class,
        Tools\SaveBundleTips::class,
        Tools\SetBundleKnowledge::class,
        Tools\SetHomeSections::class,
    ];
}
