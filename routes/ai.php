<?php

use App\Mcp\PortfolioServer;
use Laravel\Mcp\Facades\Mcp;

/*
| MCP server: lets an AI assistant (Claude.ai, Claude Desktop, Claude Code…)
| manage the portfolio. Clients authenticate with OAuth (Laravel Passport)
| or with a personal token created from the admin ("Accès IA").
*/

Mcp::oauthRoutes();

Mcp::web('/mcp', PortfolioServer::class)
    ->middleware(['auth:api', 'throttle:mcp'])
    ->name('mcp');
