<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Description('Rédige ou améliore l\'étude de cas et les réalisations d\'un projet, en français puis en anglais.')]
class WriteCaseStudy extends Prompt
{
    public function handle(Request $request): Response
    {
        $slug = $request->validate(['slug' => ['required', 'string']])['slug'];

        return Response::text(<<<TEXT
            Lis la charte éditoriale (ressource portfolio://guides/charte-editoriale), puis appelle get-project avec le slug « {$slug} ».

            1. Repère ce qui manque ou est faible : étude de cas, réalisations, rôle, contexte, résultats, textes anglais.
            2. Pose-moi les questions nécessaires sur les faits que tu ne connais pas. N'invente aucun chiffre ni aucun client.
            3. Propose les nouveaux textes dans la conversation (français, puis anglais).
            4. Quand je valide, enregistre-les avec save-project. Ne change pas le statut de publication.
            5. Termine par le numéro du journal de la modification.
            TEXT);
    }

    /**
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return [new Argument('slug', 'Slug du projet (voir list-projects).', required: true)];
    }
}
