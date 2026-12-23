<?php

namespace App\Mcp\Tools;

use App\Enums\ExperienceType;
use App\Mcp\ContentTypes;
use App\Mcp\Journal;
use App\Support\Snapshot;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Crée (sans id) ou modifie (avec id) un élément d\'une section de l\'accueil (paramètre section) : skills (title, description, tags séparés par des virgules), experiences (type job|education, organization, location, title, date_label, highlights une par ligne, started_at, ended_at, is_current), technologies (name, category, show_on_home), process_steps (title, body). Seuls les champs envoyés changent. Textes en {"fr": …, "en": …}.')]
class SaveContentItem extends PortfolioTool
{
    private const LIMITS = [
        'title' => 150, 'description' => 400, 'tags' => 300, 'date_label' => 60,
        'highlights' => 1500, 'category' => 60, 'body' => 400,
    ];

    public function handle(Request $request): Response
    {
        $type = (string) $request->get('section');

        if (! in_array($type, ContentTypes::TYPES, true)) {
            return Response::error('section doit être : '.implode(', ', ContentTypes::TYPES).'.');
        }

        $class = ContentTypes::model($type);
        $item = null;

        if (filled($request->get('id'))) {
            $item = $class::query()->find($request->get('id'));

            if ($item === null) {
                return Response::error("Aucun élément {$type} avec l'id {$request->get('id')}. Utilisez list-content.");
            }
        }

        $translatable = ContentTypes::translatable($type);
        $data = $request->validate([
            'section' => ['required'],
            'id' => ['nullable', 'integer'],
            ...$this->translatableRules(collect($translatable)->mapWithKeys(fn ($field) => [$field => self::LIMITS[$field]])->all()),
            ...ContentTypes::plainRules($type, $item?->getKey()),
        ]);

        if ($item === null) {
            $missing = collect(ContentTypes::requiredOnCreate($type))->reject(fn ($field) => in_array($field, $translatable, true)
                ? filled($data[$field]['fr'] ?? null)
                : array_key_exists($field, $data));

            if ($missing->isNotEmpty()) {
                return Response::error('Champs obligatoires pour créer : '.$missing->implode(', ').' (texte français pour les champs traduits).');
            }
        }

        $before = $item ? Snapshot::take($item) : null;
        $item ??= new $class;

        $item->fill(collect($data)->only(array_keys(ContentTypes::plainRules($type)))->all());
        $this->applyTranslations($item, $data, $translatable);

        if ($type === 'experiences' && $item->is_current) {
            $item->ended_at = null;
        }

        $isNew = ! $item->exists;
        $item->save();

        $label = $type === 'technologies' ? $item->name : $item->getTranslation('title', 'fr', false);
        $activity = Journal::recordModel($request, $this->name(), ($isNew ? 'Ajout' : 'Modification')." ({$type}) : {$label}", $item, $before, label: $label);

        return $this->json([
            'result' => $isNew ? 'Élément créé.' : 'Élément enregistré.',
            'item' => ContentTypes::present($type, $item->fresh()),
            'journal_id' => $activity->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'section' => $schema->string()->enum(ContentTypes::TYPES)->required(),
            'id' => $schema->integer()->description('Identifiant de l\'élément à modifier (voir list-content). À omettre pour créer.'),
            'title' => $this->translatable($schema, 'skills, experiences, process_steps : titre.'),
            'description' => $this->translatable($schema, 'skills : description (400 max).'),
            'tags' => $this->translatable($schema, 'skills : mots-clés séparés par des virgules.'),
            'body' => $this->translatable($schema, 'process_steps : texte de l\'étape (400 max).'),
            'date_label' => $this->translatable($schema, 'experiences : période affichée, ex. « Août 2024 — aujourd\'hui ».'),
            'highlights' => $this->translatable($schema, 'experiences : points clés, un par ligne.'),
            'category' => $this->translatable($schema, 'technologies : catégorie, ex. « Backend ».'),
            'name' => $schema->string()->description('technologies : nom, ex. « Laravel ».'),
            'show_on_home' => $schema->boolean()->description('technologies : afficher dans la section Technologies de l\'accueil.'),
            'type' => $schema->string()->enum(array_column(ExperienceType::cases(), 'value'))->description('experiences : job (emploi) ou education (formation).'),
            'organization' => $schema->string()->description('experiences : entreprise ou école.'),
            'location' => $schema->string()->description('experiences : ville.'),
            'started_at' => $schema->string()->format('date')->description('experiences : date de début AAAA-MM-JJ.'),
            'ended_at' => $schema->string()->format('date')->description('experiences : date de fin AAAA-MM-JJ.'),
            'is_current' => $schema->boolean()->description('experiences : en cours.'),
        ];
    }
}
