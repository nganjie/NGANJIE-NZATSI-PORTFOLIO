<?php

namespace App\Mcp\Tools;

use App\Models\McpActivity;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Journal des modifications faites par l\'IA via ce serveur, de la plus récente à la plus ancienne, avec leur identifiant (utilisable par undo-activity).')]
class ListActivity extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['limit' => ['nullable', 'integer', 'min:1', 'max:100']]);

        $activities = McpActivity::query()->latest('id')->limit($data['limit'] ?? 20)->get()
            ->map(fn (McpActivity $activity) => [
                'id' => $activity->id,
                'at' => $activity->created_at->toIso8601String(),
                'tool' => $activity->tool,
                'summary' => $activity->summary,
                'client' => $activity->client,
                'undone' => $activity->undone_at !== null,
                'undoable' => $activity->isUndoable(),
            ])->all();

        return $this->json(['activities' => $activities]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'limit' => $schema->integer()->description('Nombre d\'entrées (défaut 20, maximum 100).'),
        ];
    }
}
