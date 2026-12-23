<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Psr\Http\Message\UriInterface;
use RuntimeException;

/**
 * Downloads a file from a public HTTPS URL into a temporary file,
 * refusing private networks (SSRF), oversized files and unexpected types.
 */
class RemoteFile
{
    /**
     * @param  list<string>  $allowedMimeTypes
     * @return array{path: string, mime: string, extension: string, name: string}
     */
    public static function download(string $url, array $allowedMimeTypes, int $maxBytes): array
    {
        self::assertPublicUrl($url);

        $path = tempnam(sys_get_temp_dir(), 'mcp-');

        $response = Http::timeout(20)
            ->withUserAgent('Portfolio-MCP/1.0')
            ->withOptions([
                'sink' => $path,
                'allow_redirects' => [
                    'max' => 3,
                    'protocols' => ['https'],
                    'on_redirect' => fn ($request, $response, UriInterface $uri) => self::assertPublicUrl((string) $uri),
                ],
                'on_headers' => function ($response) use ($maxBytes) {
                    if ((int) $response->getHeaderLine('Content-Length') > $maxBytes) {
                        throw new RuntimeException('Fichier trop volumineux.');
                    }
                },
            ])
            ->get($url);

        if (! $response->successful()) {
            @unlink($path);
            throw new RuntimeException("Téléchargement impossible (HTTP {$response->status()}).");
        }

        if (filesize($path) > $maxBytes) {
            @unlink($path);
            throw new RuntimeException('Fichier trop volumineux (maximum '.round($maxBytes / 1048576).' Mo).');
        }

        $mime = (string) mime_content_type($path);

        if (! in_array($mime, $allowedMimeTypes, true)) {
            @unlink($path);
            throw new RuntimeException("Type de fichier refusé ({$mime}). Acceptés : ".implode(', ', $allowedMimeTypes).'.');
        }

        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            default => 'bin',
        };

        return [
            'path' => $path,
            'mime' => $mime,
            'extension' => $extension,
            'name' => basename((string) parse_url($url, PHP_URL_PATH)) ?: 'fichier.'.$extension,
        ];
    }

    public static function assertPublicUrl(string $url): void
    {
        $parts = parse_url($url);

        if (($parts['scheme'] ?? null) !== 'https' || empty($parts['host'])) {
            throw new RuntimeException('Seules les adresses https:// publiques sont acceptées.');
        }

        $host = $parts['host'];
        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($addresses === []) {
            throw new RuntimeException("Adresse introuvable : {$host}.");
        }

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('Les adresses privées ou locales sont refusées.');
            }
        }
    }
}
