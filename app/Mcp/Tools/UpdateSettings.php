<?php

namespace App\Mcp\Tools;

use App\Mcp\Journal;
use App\Support\Settings;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Modifie les paramètres du site : référencement par défaut (titre et description FR/EN), sections visibles sur l\'accueil, e-mail qui reçoit les notifications de contact. Seuls les champs envoyés changent.')]
class UpdateSettings extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            ...$this->translatableRules(['seo_default_title' => 70, 'seo_default_description' => 170]),
            'sections_visible' => ['sometimes', 'array'],
            'sections_visible.*' => [Rule::in(array_keys(Settings::SECTIONS))],
            'contact_notify_email' => ['sometimes', 'nullable', 'email', 'max:255'],
        ]);

        $changes = [];

        foreach (['seo_default_title' => 'seo.default_title', 'seo_default_description' => 'seo.default_description'] as $field => $key) {
            if (isset($data[$field])) {
                $current = Settings::get($key);
                $current = is_array($current) ? $current : ['fr' => (string) $current];
                $changes[$key] = array_filter([...$current, ...array_map(fn ($value) => trim((string) $value), $data[$field])], 'filled');
            }
        }

        if (isset($changes['seo.default_title']) && blank($changes['seo.default_title']['fr'] ?? null)) {
            return Response::error('Le titre français par défaut est obligatoire.');
        }

        if (array_key_exists('sections_visible', $data)) {
            $changes['sections.visible'] = array_values(array_intersect(array_keys(Settings::SECTIONS), $data['sections_visible']));
        }

        if (array_key_exists('contact_notify_email', $data)) {
            $changes['contact.notify_email'] = $data['contact_notify_email'] ?: null;
        }

        if ($changes === []) {
            return Response::error('Aucun paramètre fourni.');
        }

        $before = collect($changes)->mapWithKeys(fn ($value, $key) => [$key => Settings::get($key)])->all();

        foreach ($changes as $key => $value) {
            Settings::set($key, $value);
        }

        $activity = Journal::record($request, $this->name(), 'Paramètres modifiés : '.implode(', ', array_keys($changes)), Journal::SETTINGS, before: ['settings' => $before], after: ['settings' => $changes]);

        return Response::text('Paramètres enregistrés ('.implode(', ', array_keys($changes)).'). Journal n° '.$activity->id.'.');
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'seo_default_title' => $this->translatable($schema, 'Titre des pages pour Google (70 max).'),
            'seo_default_description' => $this->translatable($schema, 'Description pour Google (170 max).'),
            'sections_visible' => $schema->array()->items($schema->string()->enum(array_keys(Settings::SECTIONS)))->description('Sections affichées sur l\'accueil. Les autres sont cachées.'),
            'contact_notify_email' => $schema->string()->description('E-mail qui reçoit les nouveaux messages (vide = e-mail du profil).'),
        ];
    }
}
