<?php

namespace App\Mcp\Tools;

use App\Enums\ProjectStatus;
use App\Models\Message;
use App\Models\Profile;
use App\Models\Project;
use App\Support\Settings;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Vue d\'ensemble du portfolio : profil complet (FR/EN), liens, disponibilité, compteurs de projets, messages non lus, sections affichées et liste de ce qui manque (photo, captures, traductions anglaises). À appeler en premier.')]
class GetSiteOverview extends PortfolioTool
{
    public function handle(Request $request): Response
    {
        $profile = Profile::current()->load('media');
        $projects = Project::query()->with('media')->ordered()->get();

        $missing = [];

        if (! $profile->getFirstMedia('photo')) {
            $missing[] = 'Photo de profil absente.';
        }

        if (! $profile->hasCv()) {
            $missing[] = 'CV (PDF) absent.';
        }

        foreach ($projects as $project) {
            if (! $project->getFirstMedia('cover')) {
                $missing[] = "Projet « {$project->title} » ({$project->slug}) : pas d'image de couverture.";
            }

            if (blank($project->getTranslation('summary', 'en', false))) {
                $missing[] = "Projet « {$project->title} » ({$project->slug}) : résumé anglais manquant.";
            }
        }

        return $this->json([
            'site' => [
                'url_fr' => localized_route('home', [], 'fr'),
                'url_en' => localized_route('home', [], 'en'),
                'admin' => route('admin.dashboard'),
            ],
            'profile' => [
                'display_name' => $profile->display_name,
                'headline' => $this->translations($profile, 'headline'),
                'tagline' => $this->translations($profile, 'tagline'),
                'tagline_highlight' => $this->translations($profile, 'tagline_highlight'),
                'bio' => $this->translations($profile, 'bio'),
                'is_available' => $profile->is_available,
                'availability_label' => $this->translations($profile, 'availability_label'),
                'city' => $profile->city,
                'email' => $profile->email,
                'phone' => $profile->phone,
                'whatsapp' => $profile->whatsapp,
                'github_url' => $profile->github_url,
                'linkedin_url' => $profile->linkedin_url,
                'featured_project' => $profile->featuredProject?->slug,
                'has_photo' => $profile->getFirstMedia('photo') !== null,
                'cv_updated_at' => $profile->cv_updated_at?->toDateString(),
            ],
            'projects' => [
                'published' => $projects->where('status', ProjectStatus::Published)->count(),
                'drafts' => $projects->where('status', ProjectStatus::Draft)->count(),
                'featured' => $projects->where('is_featured', true)->where('status', ProjectStatus::Published)->count(),
            ],
            'messages' => [
                'unread' => Message::query()->inbox()->unread()->count(),
                'inbox' => Message::query()->inbox()->count(),
            ],
            'settings' => [
                'seo_default_title' => Settings::get('seo.default_title'),
                'seo_default_description' => Settings::get('seo.default_description'),
                'sections_visible' => Settings::get('sections.visible'),
                'contact_notify_email' => Settings::get('contact.notify_email'),
            ],
            'missing' => $missing,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
