<?php

namespace App\Mcp\Tools;

use App\Mcp\ContentTypes;
use App\Mcp\Journal;
use App\Support\Snapshot;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
#[Description('Supprime un élément d\'une section de l\'accueil (skills, experiences, technologies, process_steps). Annulable avec undo-activity. Exige confirm = true.')]
class DeleteContentItem extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'section' => ['required', 'in:'.implode(',', ContentTypes::TYPES)],
            'id' => ['required', 'integer'],
            'confirm' => ['required', 'accepted'],
        ]);

        $item = ContentTypes::model($data['section'])::query()->find($data['id']);

        if ($item === null) {
            return Response::error("Aucun élément {$data['section']} avec l'id {$data['id']}.");
        }

        $label = $data['section'] === 'technologies' ? $item->name : $item->getTranslation('title', 'fr', false);
        $before = Snapshot::take($item);
        $item->delete();

        $activity = Journal::recordModel($request, $this->name(), "Suppression ({$data['section']}) : {$label}", $item, $before, deleted: true, label: $label);

        return Response::text("« {$label} » supprimé. Annulable avec undo-activity id={$activity->id}.");
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'section' => $schema->string()->enum(ContentTypes::TYPES)->required(),
            'id' => $schema->integer()->required(),
            'confirm' => $schema->boolean()->description('Doit valoir true.')->required(),
        ];
    }
}
