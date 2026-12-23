<?php

namespace App\Mcp\Tools;

use App\Mcp\Journal;
use App\Models\Project;
use App\Support\Snapshot;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
#[Description('Supprime un projet. Les textes, réalisations et technologies peuvent être restaurés avec undo-activity, mais PAS les images, supprimées définitivement. Préférer set-project-visibility status=draft pour simplement le cacher. Exige confirm = le slug du projet.')]
class DeleteProject extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'exists:projects,slug'],
            'confirm' => ['required', 'string', 'same:slug'],
        ], ['confirm.same' => 'Pour confirmer, confirm doit être exactement le slug du projet.']);

        $project = Project::query()->where('slug', $data['slug'])->firstOrFail();
        $title = $project->title;
        $before = Snapshot::take($project);
        $images = $project->media()->count();

        $project->delete();

        $activity = Journal::recordModel($request, $this->name(), "Projet supprimé : {$title}", $project, $before, deleted: true, label: $title);

        return Response::text("Projet « {$title} » supprimé ({$images} image(s) effacée(s)). Annulable avec undo-activity id={$activity->id} (sans les images).");
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->required(),
            'confirm' => $schema->string()->description('Répéter le slug pour confirmer.')->required(),
        ];
    }
}
