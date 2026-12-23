<?php

namespace App\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

#[Uri('portfolio://guides/charte-editoriale')]
#[MimeType('text/markdown')]
#[Description('Charte éditoriale du portfolio : ton, règles de rédaction, traductions, longueurs et interdits. À lire avant d\'écrire du contenu.')]
class EditorialGuide extends Resource
{
    public function handle(Request $request): Response
    {
        return Response::text((string) file_get_contents(resource_path('mcp/charte-editoriale.md')));
    }
}
