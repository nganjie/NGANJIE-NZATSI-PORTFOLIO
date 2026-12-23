<?php

namespace App\Mcp\Tools;

use App\Mcp\ContentTypes;
use App\Mcp\Journal;
use App\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Change l\'ordre d\'affichage d\'une liste. section=projects : order contient les slugs ; sinon (skills, experiences, technologies, process_steps) : les id. La liste doit contenir tous les éléments, dans le nouvel ordre.')]
class ReorderItems extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'section' => ['required', 'in:projects,'.implode(',', ContentTypes::TYPES)],
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'distinct'],
        ]);

        $class = $data['section'] === 'projects' ? Project::class : ContentTypes::model($data['section']);
        $current = $class::query()->ordered()->get();
        $ids = $data['section'] === 'projects'
            ? collect($data['order'])->map(fn ($slug) => $current->firstWhere('slug', $slug)?->id)
            : collect($data['order'])->map(fn ($id) => $current->firstWhere('id', (int) $id)?->id);

        if ($ids->contains(null) || $ids->count() !== $current->count()) {
            return Response::error("order doit contenir exactement les {$current->count()} éléments existants (".($data['section'] === 'projects' ? 'slugs' : 'id').'), sans doublon.');
        }

        $before = $current->mapWithKeys(fn ($item) => [$item->id => $item->position])->all();
        $class::reorder($ids->all());

        $activity = Journal::record($request, $this->name(), "Nouvel ordre : {$data['section']}", $class, before: ['positions' => $before], after: ['order' => $ids->all()]);

        return Response::text("Ordre enregistré. Annulable avec undo-activity id={$activity->id}.");
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'section' => $schema->string()->enum(['projects', ...ContentTypes::TYPES])->required(),
            'order' => $schema->array()->items($schema->string())->description('Slugs (projects) ou id (autres sections), dans le nouvel ordre.')->required(),
        ];
    }
}
