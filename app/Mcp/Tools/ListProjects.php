<?php

namespace App\Mcp\Tools;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Liste les projets dans l\'ordre d\'affichage, avec leur slug (identifiant), statut, type, mise à la une et l\'état des traductions anglaises. Filtrable par statut, type ou texte.')]
class ListProjects extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:draft,published'],
            'type' => ['nullable', 'in:'.implode(',', array_column(ProjectType::cases(), 'value'))],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = mb_strtolower((string) ($filters['search'] ?? ''));

        $projects = Project::query()
            ->with(['technologies', 'media'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', ProjectStatus::from($status)))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', ProjectType::from($type)))
            ->ordered()
            ->get()
            ->filter(fn (Project $project) => $search === ''
                || str_contains(mb_strtolower($project->getTranslation('title', 'fr', false).' '.$project->slug), $search))
            ->map(fn (Project $project) => [
                'slug' => $project->slug,
                'title' => $this->translations($project, 'title'),
                'type' => $project->type->value,
                'status' => $project->status->value,
                'is_featured' => $project->is_featured,
                'position' => $project->position,
                'technologies' => $project->technologies->pluck('name')->all(),
                'has_cover' => $project->getFirstMedia('cover') !== null,
                'english_missing' => collect(['title', 'summary', 'role', 'context', 'case_study'])
                    ->filter(fn ($field) => filled($project->getTranslation($field, 'fr', false)) && blank($project->getTranslation($field, 'en', false)))
                    ->values()->all(),
            ])
            ->values();

        return $this->json(['count' => $projects->count(), 'projects' => $projects->all()]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(['draft', 'published'])->description('Filtrer par statut.'),
            'type' => $schema->string()->enum(array_column(ProjectType::cases(), 'value'))->description('Filtrer par type.'),
            'search' => $schema->string()->description('Texte à chercher dans le titre ou le slug.'),
        ];
    }
}
