<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\McpTokens;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('mcp:token {name=Claude : Nom de l\'appareil ou du client, ex. « Claude Code — PC »} {--email= : E-mail de l\'administrateur (par défaut le premier)}')]
#[Description('Crée un jeton personnel pour connecter un assistant IA au serveur MCP du portfolio')]
class McpTokenCommand extends Command
{
    public function handle(): int
    {
        $user = $this->option('email')
            ? User::query()->where('email', $this->option('email'))->first()
            : User::query()->oldest('id')->first();

        if ($user === null) {
            $this->components->error('Aucun administrateur trouvé. Créez-en un avec php artisan admin:create.');

            return self::FAILURE;
        }

        $token = McpTokens::create($user, (string) $this->argument('name'));

        $this->components->info('Jeton créé. Copiez-le maintenant : il ne sera plus affiché.');
        $this->line($token);
        $this->newLine();
        $this->line('Adresse du serveur MCP : '.route('mcp'));

        return self::SUCCESS;
    }
}
