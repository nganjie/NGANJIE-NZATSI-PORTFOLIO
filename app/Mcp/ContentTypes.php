<?php

namespace App\Mcp;

use App\Enums\ExperienceType;
use App\Models\Experience;
use App\Models\ProcessStep;
use App\Models\SkillDomain;
use App\Models\Technology;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * The simple ordered lists of the home page that the MCP tools manage
 * with the same generic tools (list, save, delete, reorder).
 */
class ContentTypes
{
    public const TYPES = ['skills', 'experiences', 'technologies', 'process_steps'];

    /**
     * @return class-string<Model>
     */
    public static function model(string $type): string
    {
        return match ($type) {
            'skills' => SkillDomain::class,
            'experiences' => Experience::class,
            'technologies' => Technology::class,
            'process_steps' => ProcessStep::class,
        };
    }

    /**
     * Fields stored as {"fr": …, "en": …}.
     *
     * @return list<string>
     */
    public static function translatable(string $type): array
    {
        return match ($type) {
            'skills' => ['title', 'description', 'tags'],
            'experiences' => ['title', 'date_label', 'highlights'],
            'technologies' => ['category'],
            'process_steps' => ['title', 'body'],
        };
    }

    /**
     * Validation rules for the plain (non-translatable) fields.
     *
     * @return array<string, mixed>
     */
    public static function plainRules(string $type, ?int $ignoreId = null): array
    {
        return match ($type) {
            'skills', 'process_steps' => [],
            'experiences' => [
                'type' => ['sometimes', Rule::enum(ExperienceType::class)],
                'organization' => ['sometimes', 'string', 'max:150'],
                'location' => ['sometimes', 'nullable', 'string', 'max:100'],
                'started_at' => ['sometimes', 'nullable', 'date'],
                'ended_at' => ['sometimes', 'nullable', 'date'],
                'is_current' => ['sometimes', 'boolean'],
            ],
            'technologies' => [
                'name' => ['sometimes', 'string', 'max:50', Rule::unique('technologies', 'name')->ignore($ignoreId)],
                'show_on_home' => ['sometimes', 'boolean'],
            ],
        };
    }

    /**
     * Fields that must be present when creating an item.
     *
     * @return list<string>
     */
    public static function requiredOnCreate(string $type): array
    {
        return match ($type) {
            'skills' => ['title', 'description', 'tags'],
            'experiences' => ['type', 'organization', 'title'],
            'technologies' => ['name', 'category'],
            'process_steps' => ['title', 'body'],
        };
    }

    /**
     * Readable representation for the AI.
     *
     * @return array<string, mixed>
     */
    public static function present(string $type, Model $item): array
    {
        $data = ['id' => $item->getKey(), 'position' => $item->getAttribute('position')];

        foreach (self::translatable($type) as $field) {
            $data[$field] = [
                'fr' => $item->getTranslation($field, 'fr', false) ?: null,
                'en' => $item->getTranslation($field, 'en', false) ?: null,
            ];
        }

        foreach (array_keys(self::plainRules($type)) as $field) {
            $value = $item->getAttribute($field);
            $data[$field] = $value instanceof \BackedEnum ? $value->value : ($value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value);
        }

        return $data;
    }
}
