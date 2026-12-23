<?php

namespace App\Mcp;

use App\Models\McpActivity;
use App\Support\Settings;
use App\Support\Snapshot;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Records every change made through the MCP server and undoes it on demand.
 */
class Journal
{
    public const SETTINGS = 'settings';

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function record(
        Request $request,
        string $tool,
        string $summary,
        ?string $subjectType = null,
        int|string|null $subjectId = null,
        ?string $subjectLabel = null,
        ?array $before = null,
        ?array $after = null,
    ): McpActivity {
        $user = $request->user();

        return McpActivity::query()->create([
            'user_id' => $user?->getAuthIdentifier(),
            'client' => self::clientName($user),
            'tool' => $tool,
            'summary' => mb_substr($summary, 0, 250),
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $subjectLabel ? mb_substr($subjectLabel, 0, 250) : null,
            'before' => $before,
            'after' => $after,
        ]);
    }

    /**
     * Record a change to a model, from its snapshot before the change.
     *
     * @param  array<string, mixed>|null  $before
     */
    public static function recordModel(Request $request, string $tool, string $summary, Model $model, ?array $before, bool $deleted = false, ?string $label = null): McpActivity
    {
        return self::record(
            $request,
            $tool,
            $summary,
            $model::class,
            $model->getKey(),
            $label,
            $before,
            $deleted ? null : Snapshot::take($model->fresh() ?? $model),
        );
    }

    /**
     * Put things back as they were before the activity.
     */
    public static function undo(McpActivity $activity): void
    {
        if (! $activity->isUndoable()) {
            throw new RuntimeException('Cette action ne peut pas être annulée.');
        }

        DB::transaction(function () use ($activity) {
            $class = (string) $activity->subject_type;
            $before = $activity->before;

            match (true) {
                $class === self::SETTINGS => collect($before['settings'] ?? [])->each(fn ($value, $key) => Settings::set($key, $value)),
                isset($before['positions']) => $class::reorder(array_keys(collect($before['positions'])->sort()->all())),
                $activity->action() === 'create' && $class === Media::class => Media::query()->find($activity->subject_id)?->delete(),
                $activity->action() === 'create' => $class::query()->find($activity->subject_id)?->delete(),
                default => Snapshot::restore($class, $before),
            };

            $activity->update(['undone_at' => now()]);
        });
    }

    private static function clientName(?Authenticatable $user): ?string
    {
        if ($user === null || ! method_exists($user, 'token')) {
            return null;
        }

        $token = $user->token();

        return $token?->name ?: $token?->client?->name;
    }
}
