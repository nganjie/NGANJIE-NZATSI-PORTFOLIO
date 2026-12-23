<?php

namespace App\Mcp\Tools;

use App\Enums\ProjectStatus;
use App\Mcp\Journal;
use App\Models\Project;
use App\Support\Snapshot;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Publie ou dépublie un projet, ou le met à la une de l\'accueil. Le projet devient immédiatement visible (ou invisible) pour les visiteurs : à faire seulement si l\'utilisateur l\'a demandé.')]
class SetProjectVisibility extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'exists:projects,slug'],
            'status' => ['sometimes', 'in:draft,published'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);

        if (! isset($data['status']) && ! isset($data['is_featured'])) {
            return Response::error('Indiquez status et/ou is_featured.');
        }

        $project = Project::query()->where('slug', $data['slug'])->firstOrFail();
        $before = Snapshot::take($project);

        if (isset($data['status'])) {
            $project->status = ProjectStatus::from($data['status']);
        }

        if (isset($data['is_featured'])) {
            $project->is_featured = (bool) $data['is_featured'];
        }

        if (! $project->isDirty()) {
            return Response::text('Aucun changement.');
        }

        $project->save();

        $summary = sprintf('« %s » : %s%s', $project->title, $project->status === ProjectStatus::Published ? 'publié' : 'brouillon', $project->is_featured ? ', à la une' : '');
        $activity = Journal::recordModel($request, $this->name(), $summary, $project, $before, label: $project->title);

        return Response::text($summary.'. Journal n° '.$activity->id.'.'.($project->isPublished() ? ' Adresse : '.localized_route('projects.show', $project, 'fr') : ''));
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->required(),
            'status' => $schema->string()->enum(['draft', 'published'])->description('published = visible sur le site.'),
            'is_featured' => $schema->boolean()->description('Afficher dans « Projets à la une » sur l\'accueil (seulement si publié).'),
        ];
    }
}
