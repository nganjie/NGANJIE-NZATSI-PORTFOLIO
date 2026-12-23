<?php

namespace App\Mcp\Tools;

use App\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Détail complet d\'un projet : tous les champs en français et en anglais, étude de cas (HTML), réalisations numérotées, technologies, images (avec leur identifiant) et adresses publiques.')]
class GetProject extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['slug' => ['required', 'string']]);

        $project = Project::query()->with(['technologies', 'tasks', 'media'])->where('slug', $data['slug'])->first();

        if ($project === null) {
            return Response::error("Aucun projet avec le slug « {$data['slug']} ». Utilisez list-projects.");
        }

        $fields = ['title', 'summary', 'context', 'role', 'period', 'tags', 'case_study', 'lesson', 'results', 'seo_title', 'seo_description'];

        return $this->json([
            'slug' => $project->slug,
            'type' => $project->type->value,
            'status' => $project->status->value,
            'is_featured' => $project->is_featured,
            'position' => $project->position,
            'accent_color' => $project->accent_color->value,
            'demo_url' => $project->demo_url,
            'repository_url' => $project->repository_url,
            'published_at' => $project->published_at?->toIso8601String(),
            ...collect($fields)->mapWithKeys(fn ($field) => [$field => $this->translations($project, $field)])->all(),
            'technologies' => $project->technologies->pluck('name')->all(),
            'tasks' => $project->tasks->map(fn ($task) => [
                'title' => $this->translations($task, 'title'),
                'body' => $this->translations($task, 'body'),
            ])->all(),
            'images' => $project->media->map(fn ($media) => [
                'media_id' => $media->id,
                'collection' => $media->collection_name,
                'url' => $media->getUrl(),
                'alt' => $media->getCustomProperty('alt'),
                'caption' => $media->getCustomProperty('caption'),
            ])->values()->all(),
            'public_urls' => [
                'fr' => localized_route('projects.show', $project, 'fr'),
                'en' => localized_route('projects.show', $project, 'en'),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->description('Slug du projet (voir list-projects).')->required(),
        ];
    }
}
