<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Prompt;

#[Description('Repère tous les textes sans version anglaise (profil, projets, sections) et propose les traductions.')]
class CompleteTranslations extends Prompt
{
    public function handle(Request $request): Response
    {
        return Response::text(<<<'TEXT'
            Lis la charte éditoriale (ressource portfolio://guides/charte-editoriale).

            1. Appelle get-site-overview et list-projects pour repérer les champs anglais manquants (english_missing), puis list-content pour chaque section (skills, experiences, technologies, process_steps).
            2. Pour chaque élément incomplet, traduis le texte français en anglais naturel et professionnel.
            3. Montre-moi les traductions par lots, élément par élément, avant d'enregistrer.
            4. Enregistre ce que je valide avec update-profile, save-project ou save-content-item, en n'envoyant que la clé "en".
            5. Termine par la liste des numéros du journal.
            TEXT);
    }
}
