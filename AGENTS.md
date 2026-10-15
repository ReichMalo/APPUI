# AGENTS.md — AppUI

Plateforme de **composants web** : les utilisateurs publient des composants HTML/CSS/JS,
les versionent, les mettent en favoris, et s'affrontent en **battles** (concours de code en direct).

## Stack

| Couche | Technologie |
|---|---|
| PHP | 8.5, Symfony 8.1 |
| Persistance | Doctrine ORM 3 + PostgreSQL (Docker) |
| Templates | Twig 3 + Twig Components |
| Admin | EasyAdmin 5 |
| Serveur | FrankenPHP + Caddy (Docker) |
| Qualité | PHPStan, (php-cs-fixer absent par défaut) |

## Carte du code

```
src/
  Controller/   # thin controllers — délèguent aux repositories/services
  Entity/       # Component, ComponentVersion, Category, Tag, User, Favorite
  Repository/   # requêtes Doctrine
  Form/         # formulaires Symfony
  Utils/        # SlugConverter, utilitaires
templates/      # vues Twig par domaine (battle/, componentPage/, publication/…)
config/         # bundles, packages, routes (attributs PHP pour les routes)
migrations/     # uniquement via make:migration
```

## Commandes essentielles

```bash
docker compose up -d                        # démarrer l'environnement
docker compose exec php bin/console about   # vérifier les versions
docker compose exec php bin/console debug:router
docker compose exec php bin/phpunit         # tests
docker compose exec php bin/console lint:container
docker compose exec php bin/console lint:twig templates/
```

## Règles générales

- Code et symboles PHP en anglais ; messages de commit et commentaires en français.
- Routes définies exclusivement via `#[Route]` en attribut PHP — pas de YAML ni XML.
- Schéma via migrations uniquement (`make:migration` → `doctrine:migrations:migrate`).
- Ne jamais committer directement : l'humain relit le diff et committe.
- Avant de conclure : lancer `bin/console lint:container` et les tests du périmètre touché.
- En cas de doute sur une API Symfony/Doctrine/API Platform, consulter Context7 (MCP).

## Domaines métier à connaître

- **Component** : entité centrale (name, slug, status, category, author, versions, tags).
- **ComponentVersion** : code HTML/CSS/JS versionné rattaché à un Component.
- **Battle** : flux de pages (lobby → theme → submit → vote → results) — logique à construire.
- **Publication** : CRUD d'un Component vu par son auteur (`PublicationController`).
- **Favoris** : relation User ↔ Component via `Favorite`.

## Pour aller plus loin

- Créer une entité + migration : skill `nouvelle-entite`
- Créer une route Twig complète : skill `nouvelle-route-twig`
- Règles de sécurité détaillées : @`.agents/rules/securite.md`
