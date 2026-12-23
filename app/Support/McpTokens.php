<?php

namespace App\Support;

use App\Models\User;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\ClientRepository;
use RuntimeException;

/**
 * Personal tokens that let an AI client (Claude Code, Claude Desktop…)
 * reach the MCP server with an "Authorization: Bearer …" header.
 */
class McpTokens
{
    /**
     * Create a token and return it in clear text (shown only once).
     */
    public static function create(User $user, string $name): string
    {
        self::ensurePersonalAccessClient();

        return $user->createToken($name, [Registrar::OAUTH_SCOPE])->accessToken;
    }

    private static function ensurePersonalAccessClient(): void
    {
        $clients = app(ClientRepository::class);

        try {
            $clients->personalAccessClient((string) config('auth.guards.api.provider'));
        } catch (RuntimeException) {
            $clients->createPersonalAccessGrantClient('Jetons personnels MCP', (string) config('auth.guards.api.provider'));
        }
    }
}
