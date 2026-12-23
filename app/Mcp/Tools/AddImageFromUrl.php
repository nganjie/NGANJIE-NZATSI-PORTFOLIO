<?php

namespace App\Mcp\Tools;

use App\Mcp\Journal;
use App\Models\Profile;
use App\Models\Project;
use App\Support\MediaUploader;
use App\Support\RemoteFile;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Description('Ajoute une image depuis une adresse https:// publique (JPEG, PNG ou WebP, 8 Mo max ; PDF 5 Mo max pour le CV) : couverture ou galerie d\'un projet, photo de profil, image de partage, ou CV. L\'image est ensuite convertie en WebP. Une couverture, une photo ou un CV remplace l\'ancien fichier.')]
class AddImageFromUrl extends PortfolioTool
{
    private const IMAGES = ['image/jpeg', 'image/png', 'image/webp'];

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'target' => ['required', 'in:project_cover,project_gallery,profile_photo,share_image,cv'],
            'project' => ['required_if:target,project_cover,project_gallery', 'nullable', 'string', 'exists:projects,slug'],
            'url' => ['required', 'url:https', 'max:2000'],
            'alt' => ['sometimes', 'array:fr,en'],
            'alt.fr' => ['nullable', 'string', 'max:200'],
            'alt.en' => ['nullable', 'string', 'max:200'],
            'caption' => ['sometimes', 'array:fr,en'],
            'caption.fr' => ['nullable', 'string', 'max:200'],
            'caption.en' => ['nullable', 'string', 'max:200'],
        ]);

        $isCv = $data['target'] === 'cv';
        $owner = str_starts_with($data['target'], 'project_')
            ? Project::query()->where('slug', $data['project'])->firstOrFail()
            : Profile::current();
        $collection = match ($data['target']) {
            'project_cover' => 'cover',
            'project_gallery' => 'gallery',
            'profile_photo' => 'photo',
            'share_image' => 'share_image',
            'cv' => 'cv',
        };

        try {
            $file = RemoteFile::download($data['url'], $isCv ? ['application/pdf'] : self::IMAGES, $isCv ? 5 * 1048576 : 8 * 1048576);
        } catch (RuntimeException $exception) {
            return Response::error($exception->getMessage());
        }

        try {
            $properties = array_filter([
                'alt' => array_filter($data['alt'] ?? []) ?: null,
                'caption' => array_filter($data['caption'] ?? []) ?: null,
            ]);

            $media = MediaUploader::attachPath($owner, $file['path'], $collection, $properties, $file['name'], $file['extension']);
        } finally {
            @unlink($file['path']);
        }

        if ($isCv) {
            $owner->forceFill(['cv_updated_at' => now()])->save();
        }

        $label = $owner instanceof Project ? $owner->title : 'profil';
        $activity = Journal::record($request, $this->name(), "Fichier ajouté ({$data['target']}) : {$label}", Media::class, $media->id, $label, after: ['collection' => $collection, 'url' => $media->getUrl()]);

        return $this->json([
            'result' => 'Fichier ajouté. La conversion WebP se fait en arrière-plan.',
            'media_id' => $media->id,
            'url' => $media->getUrl(),
            'journal_id' => $activity->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'target' => $schema->string()->enum(['project_cover', 'project_gallery', 'profile_photo', 'share_image', 'cv'])->required(),
            'project' => $schema->string()->description('Slug du projet (pour project_cover et project_gallery).'),
            'url' => $schema->string()->description('Adresse https:// publique du fichier.')->required(),
            'alt' => $this->translatable($schema, 'Texte alternatif décrivant l\'image (accessibilité).'),
            'caption' => $this->translatable($schema, 'Légende (galerie).'),
        ];
    }
}
