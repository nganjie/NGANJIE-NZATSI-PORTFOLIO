# Serveur MCP

Le portfolio expose un serveur [MCP](https://modelcontextprotocol.io) pour qu'un assistant IA puisse l'administrer en conversation.

## Connexion

| Client | Méthode |
|---|---|
| Claude.ai, Claude Desktop, application mobile | Paramètres → Connecteurs → Ajouter un connecteur personnalisé → `https://<domaine>/mcp`, puis connexion à l'admin et « Autoriser » (OAuth). |
| Claude Code | `claude mcp add --transport http portfolio https://<domaine>/mcp --header "Authorization: Bearer <jeton>"` avec un jeton créé dans **Admin › Accès IA** ou par `php artisan mcp:token`. |

- Jetons OAuth : 15 jours, renouvelés automatiquement (jeton de renouvellement : 90 jours). Jetons personnels : 1 an.
- Adresses de retour OAuth acceptées : `MCP_REDIRECT_DOMAINS` (par défaut claude.ai, claude.com, localhost, 127.0.0.1).
- Limite : 120 appels par minute.

## Outils

| Outil | Rôle | Annulable |
|---|---|---|
| `get-site-overview` | Profil, compteurs, paramètres, ce qui manque | — |
| `list-projects`, `get-project` | Projets, détail complet FR/EN, images | — |
| `list-content` | Compétences, parcours, technologies, méthode | — |
| `list-messages` | Messages de contact (marqués « non fiables ») | — |
| `get-statistics` | Visites, CV téléchargés, projets les plus vus | — |
| `list-activity` | Journal des actions de l'IA | — |
| `update-profile` | Profil et liens | Oui |
| `save-project` | Créer (en brouillon) ou modifier un projet, ses réalisations et sa stack | Oui |
| `set-project-visibility` | Publier, dépublier, mettre à la une | Oui |
| `delete-project` | Supprimer un projet (confirmation par le slug) | Oui, sans les images |
| `save-content-item`, `delete-content-item` | Éléments des sections de l'accueil | Oui |
| `reorder-items` | Ordre d'affichage | Oui |
| `update-settings` | Référencement, sections visibles, e-mail de notification | Oui |
| `manage-message` | Lu / non lu / archivé / supprimé | Oui |
| `add-image-from-url` | Couverture, galerie, photo, image de partage, CV depuis une URL https publique | Oui (suppression du fichier ajouté) |
| `delete-image` | Supprimer une image | Non |
| `undo-activity` | Annuler une action du journal | — |

Ressource : `portfolio://guides/charte-editoriale` (`resources/mcp/charte-editoriale.md`).
Consignes : `write-case-study`, `complete-translations`, `triage-messages`.

## Sécurité

- Seul un compte administrateur peut se connecter ; le consentement OAuth se fait après connexion à l'admin.
- Validation identique à l'admin ; HTML nettoyé par `RichText::sanitize`.
- Pas d'accès au mot de passe, au `.env`, à la base en SQL, aux fichiers du serveur ni à l'envoi d'e-mails.
- Téléchargement d'images : https uniquement, adresses privées et locales refusées (y compris après redirection), taille et type contrôlés.
- Contenu des messages encadré comme donnée non fiable (injection de consignes).
- Chaque accès se révoque depuis **Admin › Accès IA**.
