<?php

namespace App\Support;

use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Raw copies of models (translations included), used by the MCP journal
 * to undo a creation, an update or a deletion.
 */
class Snapshot
{
    /**
     * @return array{attributes: array<string, mixed>, tasks?: list<array<string, mixed>>, technologies?: array<int|string, array<string, mixed>>}
     */
    public static function take(Model $model): array
    {
        $snapshot = ['attributes' => $model->getAttributes()];

        if ($model instanceof Project) {
            $snapshot['tasks'] = $model->tasks()->get()->map(fn (Model $task) => $task->getAttributes())->values()->all();
            $snapshot['technologies'] = $model->technologies()->get()
                ->mapWithKeys(fn ($technology) => [$technology->id => ['position' => $technology->pivot->position]])
                ->all();
        }

        return $snapshot;
    }

    /**
     * Put a model back in the state of a snapshot (re-creating it if needed).
     *
     * @param  class-string<Model>  $class
     * @param  array{attributes: array<string, mixed>, tasks?: list<array<string, mixed>>, technologies?: array<int|string, array<string, mixed>>}  $snapshot
     */
    public static function restore(string $class, array $snapshot): Model
    {
        if (! is_subclass_of($class, Model::class)) {
            throw new RuntimeException("Type inconnu : {$class}");
        }

        return DB::transaction(function () use ($class, $snapshot) {
            $attributes = $snapshot['attributes'];
            $key = (new $class)->getKeyName();

            /** @var Model $model */
            $model = $class::query()->withoutGlobalScopes()->find($attributes[$key] ?? null) ?? new $class;
            $model->setRawAttributes($attributes);
            $model->save();

            if ($model instanceof Project && array_key_exists('tasks', $snapshot)) {
                $model->tasks()->delete();

                foreach ($snapshot['tasks'] as $task) {
                    $model->tasks()->make()->setRawAttributes($task)->save();
                }

                $model->technologies()->sync($snapshot['technologies'] ?? []);
            }

            return $model;
        });
    }
}
