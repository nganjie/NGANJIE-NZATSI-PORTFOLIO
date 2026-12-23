<?php

namespace App\Mcp\Tools;

use App\Mcp\Journal;
use App\Models\McpActivity;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use RuntimeException;

#[Description('Annule une modification du journal (id donné par list-activity ou par l\'outil qui l\'a faite) : remet l\'élément dans son état précédent, recrée un élément supprimé (sans ses images) ou supprime un élément créé.')]
class UndoActivity extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['id' => ['required', 'integer']]);
        $activity = McpActivity::query()->find($data['id']);

        if ($activity === null) {
            return Response::error("Aucune entrée n° {$data['id']} dans le journal.");
        }

        try {
            Journal::undo($activity);
        } catch (RuntimeException $exception) {
            return Response::error($exception->getMessage());
        }

        Journal::record($request, $this->name(), "Annulation de l'action n° {$activity->id} : {$activity->summary}");

        return Response::text("Action n° {$activity->id} annulée : {$activity->summary}");
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Identifiant de l\'entrée du journal.')->required(),
        ];
    }
}
