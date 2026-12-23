<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Attaches an uploaded file to a model, keeping image dimensions for layout.
 */
class MediaUploader
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function attach(HasMedia $model, UploadedFile $file, string $collection, array $properties = []): Media
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());

        return self::attachPath($model, $file->getRealPath(), $collection, $properties, $file->getClientOriginalName(), $extension, preserveOriginal: false);
    }

    /**
     * Attach a file already on disk (downloaded by the MCP server, for instance).
     *
     * @param  array<string, mixed>  $properties
     */
    public static function attachPath(HasMedia $model, string $path, string $collection, array $properties, string $originalName, string $extension, bool $preserveOriginal = false): Media
    {
        $mimeType = (string) mime_content_type($path);
        $size = str_starts_with($mimeType, 'image/') ? @getimagesize($path) : false;

        if ($size) {
            $properties['width'] = $size[0];
            $properties['height'] = $size[1];
        }

        $adder = $model->addMedia($path);

        if ($preserveOriginal) {
            $adder->preservingOriginal();
        }

        return $adder
            ->usingName(pathinfo($originalName, PATHINFO_FILENAME) ?: 'fichier')
            ->usingFileName(bin2hex(random_bytes(8)).'.'.$extension)
            ->withCustomProperties($properties)
            ->toMediaCollection($collection);
    }
}
