<?php

namespace App\Mcp\Tools;

use App\Models\PageView;
use App\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Statistiques de visite (hors administrateur et robots) sur une période : pages vues, téléchargements du CV, visites par jour et projets les plus vus.')]
class GetStatistics extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['days' => ['nullable', 'integer', 'min:1', 'max:365']]);
        $since = now()->subDays($data['days'] ?? 30)->startOfDay();

        $views = PageView::query()->where('viewed_at', '>=', $since)->get(['path', 'project_id', 'viewed_at']);

        return $this->json([
            'since' => $since->toDateString(),
            'page_views' => $views->where('path', '!=', '/cv')->count(),
            'cv_downloads' => $views->where('path', '/cv')->count(),
            'views_per_day' => $views->where('path', '!=', '/cv')
                ->groupBy(fn ($view) => $view->viewed_at->toDateString())
                ->map->count()->sortKeys()->all(),
            'top_projects' => $views->whereNotNull('project_id')->countBy('project_id')->sortDesc()->take(10)
                ->map(fn ($count, $id) => ['slug' => Project::query()->whereKey($id)->value('slug'), 'views' => $count])
                ->values()->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'days' => $schema->integer()->description('Période en jours (défaut 30, maximum 365).'),
        ];
    }
}
