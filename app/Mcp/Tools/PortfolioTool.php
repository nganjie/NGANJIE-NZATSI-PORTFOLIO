<?php

namespace App\Mcp\Tools;

use App\Support\RichText;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/**
 * Shared helpers for the portfolio MCP tools.
 */
abstract class PortfolioTool extends Tool
{
    public const LOCALES = ['fr', 'en'];

    /**
     * Schema of a translatable field: {"fr": "...", "en": "..."}.
     */
    protected function translatable(JsonSchema $schema, string $description): Type
    {
        return $schema->object([
            'fr' => $schema->string()->description('Texte français (langue principale du site).'),
            'en' => $schema->string()->description('Texte anglais (facultatif : vide = le français s\'affiche).'),
        ])->description($description);
    }

    /**
     * Validation rules for translatable fields given as {"fr": …, "en": …}.
     *
     * @param  array<string, int>  $fields  field => max length
     * @return array<string, mixed>
     */
    protected function translatableRules(array $fields): array
    {
        $rules = [];

        foreach ($fields as $field => $max) {
            $rules[$field] = ['sometimes', 'array:fr,en'];
            $rules[$field.'.fr'] = ['sometimes', 'nullable', 'string', 'max:'.$max];
            $rules[$field.'.en'] = ['sometimes', 'nullable', 'string', 'max:'.$max];
        }

        return $rules;
    }

    /**
     * Write the locales present in the input; an empty value removes that
     * translation (the French text is then shown).
     *
     * @param  array<string, mixed>  $input
     * @param  list<string>  $fields
     * @param  list<string>  $html  fields holding rich text, sanitized
     */
    protected function applyTranslations(Model $model, array $input, array $fields, array $html = []): void
    {
        foreach ($fields as $field) {
            if (! isset($input[$field]) || ! is_array($input[$field])) {
                continue;
            }

            foreach (self::LOCALES as $locale) {
                if (! array_key_exists($locale, $input[$field])) {
                    continue;
                }

                $value = $input[$field][$locale];
                $value = in_array($field, $html, true) ? RichText::sanitize($value) : (is_string($value) ? trim($value) : $value);

                if (blank($value)) {
                    $model->forgetTranslation($field, $locale);
                } else {
                    $model->setTranslation($field, $locale, $value);
                }
            }
        }
    }

    /**
     * @return array{fr: string|null, en: string|null}
     */
    protected function translations(Model $model, string $field): array
    {
        return [
            'fr' => $model->getTranslation($field, 'fr', false) ?: null,
            'en' => $model->getTranslation($field, 'en', false) ?: null,
        ];
    }

    /**
     * @param  array<string, mixed>|list<mixed>  $data
     */
    protected function json(array $data): Response
    {
        return Response::text(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
