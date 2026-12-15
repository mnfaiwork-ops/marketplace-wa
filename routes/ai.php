<?php

use App\Http\Middleware\McpToken;
use App\Mcp\Servers\CatalogServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', CatalogServer::class)->middleware(['throttle:60,1,mcp', McpToken::class]);
