<?php

namespace App\Mcp\Tools;

use App\Mcp\ContentTypes;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Liste les éléments d\'une section de l\'accueil, dans l\'ordre : skills (domaines de compétences), experiences (parcours : emplois et formations), technologies, process_steps (étapes de la méthode). Renvoie leurs identifiants et leurs textes FR/EN.')]
class ListContent extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['section' => ['required', 'in:'.implode(',', ContentTypes::TYPES)]]);
        $type = $data['section'];

        $items = ContentTypes::model($type)::query()->ordered()->get()
            ->map(fn ($item) => ContentTypes::present($type, $item))
            ->all();

        return $this->json(['section' => $type, 'items' => $items]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'section' => $schema->string()->enum(ContentTypes::TYPES)->description('Section à lister.')->required(),
        ];
    }
}
