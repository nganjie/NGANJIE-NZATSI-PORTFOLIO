<?php

namespace App\Mcp\Tools;

use App\Mcp\Journal;
use App\Models\Profile;
use App\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[IsDestructive]
#[Description('Supprime définitivement une image ou un fichier (media_id donné par get-project). NON annulable. Exige confirm = true.')]
class DeleteImage extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'media_id' => ['required', 'integer'],
            'confirm' => ['required', 'accepted'],
        ]);

        $media = Media::query()->whereIn('model_type', [Project::class, Profile::class, (new Project)->getMorphClass(), (new Profile)->getMorphClass()])->find($data['media_id']);

        if ($media === null) {
            return Response::error("Aucun fichier avec l'id {$data['media_id']}.");
        }

        $label = "{$media->collection_name} n° {$media->id}";
        $media->delete();

        Journal::record($request, $this->name(), "Fichier supprimé : {$label}", subjectLabel: $label);

        return Response::text("Fichier {$label} supprimé.");
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'media_id' => $schema->integer()->required(),
            'confirm' => $schema->boolean()->description('Doit valoir true.')->required(),
        ];
    }
}
