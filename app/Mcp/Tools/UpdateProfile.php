<?php

namespace App\Mcp\Tools;

use App\Mcp\Journal;
use App\Models\Profile;
use App\Models\Project;
use App\Support\Snapshot;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Modifie le profil affiché en haut de l\'accueil et dans le contact. Seuls les champs envoyés changent. Les textes se donnent en {"fr": …, "en": …} ; envoyer une langue vide efface cette traduction.')]
class UpdateProfile extends PortfolioTool
{
    private const TRANSLATABLE = ['headline' => 150, 'tagline' => 120, 'tagline_highlight' => 60, 'bio' => 600, 'availability_label' => 120];

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            ...$this->translatableRules(self::TRANSLATABLE),
            'display_name' => ['sometimes', 'string', 'max:100'],
            'is_available' => ['sometimes', 'boolean'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'email' => ['sometimes', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'whatsapp' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'github_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'linkedin_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'featured_project' => ['sometimes', 'nullable', 'string', 'exists:projects,slug'],
        ]);

        $profile = Profile::current();
        $before = Snapshot::take($profile);

        $profile->fill(collect($data)->only(['display_name', 'is_available', 'city', 'email', 'phone', 'whatsapp', 'github_url', 'linkedin_url'])->all());

        if (array_key_exists('featured_project', $data)) {
            $profile->featured_project_id = $data['featured_project'] ? Project::query()->where('slug', $data['featured_project'])->value('id') : null;
        }

        $this->applyTranslations($profile, $data, array_keys(self::TRANSLATABLE));

        foreach (['headline', 'tagline', 'bio'] as $required) {
            if (blank($profile->getTranslation($required, 'fr', false))) {
                return Response::error("Le texte français de « {$required} » est obligatoire.");
            }
        }

        if (! $profile->isDirty()) {
            return Response::text('Aucun changement : le profil est déjà dans cet état.');
        }

        $changed = array_keys($profile->getDirty());
        $profile->save();

        $activity = Journal::recordModel($request, $this->name(), 'Profil modifié : '.implode(', ', $changed), $profile, $before, label: $profile->display_name);

        return Response::text('Profil enregistré (champs : '.implode(', ', $changed).'). Journal n° '.$activity->id.'.');
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'display_name' => $schema->string()->description('Nom affiché.'),
            'headline' => $this->translatable($schema, 'Titre court sous le nom (150 caractères max).'),
            'tagline' => $this->translatable($schema, 'Grand titre de l\'accueil (120 max).'),
            'tagline_highlight' => $this->translatable($schema, 'Partie du grand titre surlignée en vert (60 max), doit apparaître telle quelle dans tagline.'),
            'bio' => $this->translatable($schema, 'Présentation (600 max).'),
            'is_available' => $schema->boolean()->description('Disponible pour de nouvelles missions.'),
            'availability_label' => $this->translatable($schema, 'Texte de disponibilité (120 max).'),
            'city' => $schema->string(),
            'email' => $schema->string()->description('E-mail public de contact.'),
            'phone' => $schema->string(),
            'whatsapp' => $schema->string()->description('Numéro WhatsApp, format +237 6XX XX XX XX.'),
            'github_url' => $schema->string(),
            'linkedin_url' => $schema->string(),
            'featured_project' => $schema->string()->description('Slug du projet mis en avant à côté de la photo, ou chaîne vide pour aucun.'),
        ];
    }
}
