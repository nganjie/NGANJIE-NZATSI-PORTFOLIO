# 15 — Serveur MCP : administrer le portfolio avec une IA

**Statut** : Terminé · **Prérequis** : 08 à 12 · **Bloquée par** : —

## Objectif
Permettre à un assistant IA (Claude.ai, Claude Desktop, Claude Code…) de tout faire sur le portfolio en conversation, avec les mêmes règles que l'admin, un journal et la possibilité d'annuler.

## Références
- Specs : [specs/mcp.md](../specs/mcp.md), [specs/securite.md](../specs/securite.md)
- Décision : D21 dans [specs/decisions.md](../specs/decisions.md)

## Livrables
- Serveur `App\Mcp\PortfolioServer` sur `POST /mcp` (paquet officiel `laravel/mcp`).
- 19 outils, 1 ressource (charte éditoriale), 3 consignes prêtes à l'emploi.
- Authentification OAuth 2.1 (Laravel Passport) avec écran d'autorisation, et jetons personnels.
- Journal `mcp_activities` avec annulation, page d'admin **Accès IA**, commande `php artisan mcp:token`.

## Tâches
- [x] `laravel/mcp` en dépendance de production, installation de `laravel/passport`
- [x] Outils de lecture : vue d'ensemble, projets, sections, messages, statistiques, journal
- [x] Outils d'écriture : profil, projets (création en brouillon), publication, sections, ordre, paramètres, messages, images depuis une URL
- [x] Suppressions avec confirmation, journal avant/après et annulation
- [x] OAuth : découverte, enregistrement dynamique limité à Claude et aux applications locales, écran de consentement
- [x] Page Accès IA : adresse, jetons, accès actifs, révocation, journal
- [x] Docker : clés OAuth générées au premier démarrage, volume `oauth`
- [x] Tests

## Critères d'acceptation
- Sans jeton, `/mcp` répond 401 avec l'en-tête `WWW-Authenticate` qui mène à la découverte OAuth.
- Un nouveau projet créé par l'IA est en brouillon ; publier ou supprimer est un outil séparé.
- Chaque modification apparaît dans le journal et peut être annulée (sauf la suppression d'une image).
- Le HTML de l'étude de cas est nettoyé comme dans l'admin ; les règles de validation sont les mêmes.
- Les messages de contact sont présentés à l'IA comme des données non fiables.

## Tests
- `tests/Feature/Mcp/McpServerTest.php`, `tests/Feature/Admin/AiAccessTest.php`.
- Vérifié à la main : parcours OAuth complet (PKCE) jusqu'à l'appel des outils, jetons personnels, caches de production (`php artisan optimize`).

## Notes
- Annuler une action ancienne remet l'élément dans l'état d'avant cette action : les modifications faites ensuite sur le même élément sont perdues.
- Restaurer un projet supprimé ne restaure pas ses images.
