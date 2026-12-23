<?php

namespace App\Mcp\Tools;

use App\Enums\AccentColor;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Mcp\Journal;
use App\Models\Project;
use App\Models\Technology;
use App\Support\Snapshot;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Crée un projet (sans slug) ou modifie un projet existant (avec son slug). Un nouveau projet est toujours créé en brouillon : utiliser set-project-visibility pour le publier. Seuls les champs envoyés changent. "tasks" remplace toute la liste des réalisations ; "technologies" remplace toute la stack (noms existants, voir list-content section=technologies). Champ case_study : HTML simple (p, h3, ul, li, strong, em, a), nettoyé automatiquement.')]
class SaveProject extends PortfolioTool
{
    private const TRANSLATABLE = [
        'title' => 120, 'summary' => 300, 'context' => 200, 'role' => 200, 'period' => 60, 'tags' => 300,
        'case_study' => 60000, 'lesson' => 400, 'results' => 2000, 'seo_title' => 70, 'seo_description' => 170,
    ];

    public function handle(Request $request): Response
    {
        $project = null;

        if (filled($request->get('slug'))) {
            $project = Project::query()->where('slug', $request->get('slug'))->first();

            if ($project === null) {
                return Response::error("Aucun projet avec le slug « {$request->get('slug')} ». Pour créer un projet, n'envoyez pas de slug.");
            }
        }

        $data = $request->validate([
            'slug' => ['nullable', 'string'],
            'new_slug' => ['sometimes', 'string', 'max:120', 'alpha_dash', Rule::unique('projects', 'slug')->ignore($project?->id)],
            ...$this->translatableRules(self::TRANSLATABLE),
            'type' => [$project ? 'sometimes' : 'required', Rule::enum(ProjectType::class)],
            'accent_color' => ['sometimes', Rule::enum(AccentColor::class)],
            'demo_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'repository_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'technologies' => ['sometimes', 'array', 'max:30'],
            'technologies.*' => ['string', 'max:50'],
            'tasks' => ['sometimes', 'array', 'max:20'],
            'tasks.*.title' => ['required', 'array:fr,en'],
            'tasks.*.title.fr' => ['required', 'string', 'max:150'],
            'tasks.*.title.en' => ['nullable', 'string', 'max:150'],
            'tasks.*.body' => ['sometimes', 'array:fr,en'],
            'tasks.*.body.fr' => ['nullable', 'string', 'max:600'],
            'tasks.*.body.en' => ['nullable', 'string', 'max:600'],
        ]);

        $technologyIds = null;

        if (isset($data['technologies'])) {
            $known = Technology::query()->get(['id', 'name'])->keyBy(fn ($technology) => mb_strtolower($technology->name));
            $unknown = collect($data['technologies'])->reject(fn ($name) => $known->has(mb_strtolower($name)))->values();

            if ($unknown->isNotEmpty()) {
                return Response::error('Technologies inconnues : '.$unknown->implode(', ').'. Créez-les d\'abord avec save-content-item (section technologies).');
            }

            $technologyIds = collect($data['technologies'])->map(fn ($name) => $known[mb_strtolower($name)]->id)->unique()->values();
        }

        $isNew = $project === null;
        $before = $isNew ? null : Snapshot::take($project);
        $project ??= new Project(['status' => ProjectStatus::Draft, 'accent_color' => AccentColor::Violet, 'is_featured' => false]);

        $project->fill(collect($data)->only(['type', 'accent_color', 'demo_url', 'repository_url'])->all());

        if (isset($data['new_slug'])) {
            $project->slug = $data['new_slug'];
        }

        $this->applyTranslations($project, $data, array_keys(self::TRANSLATABLE), html: ['case_study']);

        foreach (['title', 'summary'] as $required) {
            if (blank($project->getTranslation($required, 'fr', false))) {
                return Response::error("Le texte français de « {$required} » est obligatoire.");
            }
        }

        DB::transaction(function () use ($project, $data, $technologyIds) {
            $project->save();

            if ($technologyIds !== null) {
                $project->technologies()->sync($technologyIds->mapWithKeys(fn ($id, $index) => [$id => ['position' => $index + 1]])->all());
            }

            if (isset($data['tasks'])) {
                $project->tasks()->delete();

                foreach (array_values($data['tasks']) as $index => $task) {
                    $model = $project->tasks()->make(['position' => $index + 1]);
                    $this->applyTranslations($model, $task, ['title', 'body']);
                    $model->save();
                }
            }
        });

        $title = $project->getTranslation('title', 'fr');
        $activity = Journal::recordModel($request, $this->name(), ($isNew ? 'Projet créé en brouillon : ' : 'Projet modifié : ').$title, $project, $before, label: $title);

        return $this->json([
            'result' => $isNew ? 'Projet créé en brouillon.' : 'Projet enregistré.',
            'slug' => $project->slug,
            'status' => $project->status->value,
            'admin_url' => route('admin.projects.edit', $project),
            'journal_id' => $activity->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        $task = $schema->object([
            'title' => $this->translatable($schema, 'Titre de la réalisation (150 max, français obligatoire).'),
            'body' => $this->translatable($schema, 'Explication (600 max).'),
        ]);

        return [
            'slug' => $schema->string()->description('Slug du projet à modifier. À omettre pour créer un projet.'),
            'new_slug' => $schema->string()->description('Nouveau slug (lettres, chiffres, tirets). Change l\'adresse publique du projet.'),
            'title' => $this->translatable($schema, 'Nom du projet (120 max, français obligatoire).'),
            'summary' => $this->translatable($schema, 'Résumé d\'une à deux phrases (300 max, français obligatoire).'),
            'type' => $schema->string()->enum(array_column(ProjectType::cases(), 'value'))->description('Obligatoire à la création.'),
            'context' => $this->translatable($schema, 'Contexte (client, entreprise, cadre), 200 max.'),
            'role' => $this->translatable($schema, 'Rôle tenu, 200 max.'),
            'period' => $this->translatable($schema, 'Période, ex. « 2024 — 2025 », 60 max.'),
            'tags' => $this->translatable($schema, 'Étiquettes séparées par des virgules, 300 max.'),
            'case_study' => $this->translatable($schema, 'Étude de cas en HTML simple.'),
            'lesson' => $this->translatable($schema, 'Enseignement retenu (citation), 400 max.'),
            'results' => $this->translatable($schema, 'Résultats, un par ligne, 2000 max. Ne jamais inventer de chiffre.'),
            'seo_title' => $this->translatable($schema, 'Titre pour Google (70 max).'),
            'seo_description' => $this->translatable($schema, 'Description pour Google (170 max).'),
            'accent_color' => $schema->string()->enum(array_column(AccentColor::cases(), 'value')),
            'demo_url' => $schema->string()->description('Lien du site en ligne.'),
            'repository_url' => $schema->string()->description('Lien du dépôt de code.'),
            'technologies' => $schema->array()->items($schema->string())->description('Noms des technologies, dans l\'ordre d\'affichage.'),
            'tasks' => $schema->array()->items($task)->description('Réalisations numérotées « Ce que j\'ai fait », dans l\'ordre.'),
        ];
    }
}
