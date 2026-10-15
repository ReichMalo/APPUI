---
trigger: glob
globs: "src/{Entity,Repository}/**/*.php"
---

# Conventions Doctrine ORM

## Entités
- Mapping exclusivement via attributs PHP (`#[ORM\...]`), jamais de YAML ni XML.
- Clé primaire auto-incrémentée (`#[ORM\GeneratedValue]`) sauf besoin explicite d'UUID.
- Les collections sont initialisées dans `__construct()` avec `new ArrayCollection()`.
- `createdAt` et `updatedAt` : `DateTimeImmutable` ; `deletedAt` : `?DateTimeInterface` nullable.
- Soft-delete : ne pas supprimer physiquement les `Component` et `User`, poser `deletedAt`.
- Les relations `onDelete: 'SET NULL'` sont déjà en place sur Component → Category et Component → User ; respecter ce pattern.

## Migrations
- **Jamais** `doctrine:schema:update` ni SQL à la main. Toujours :
  ```bash
  docker compose exec php bin/console make:migration --no-interaction
  docker compose exec php bin/console doctrine:migrations:migrate --no-interaction
  ```
- Relire la migration générée avant de la committer : vérifier qu'elle ne drop rien d'inattendu.

## Repositories
- Méthodes personnalisées dans le Repository correspondant, jamais dans le contrôleur.
- Utiliser le QueryBuilder pour les requêtes complexes ; les requêtes simples peuvent utiliser `findBy`.
- Filtrer systématiquement `deletedAt IS NULL` dans toute méthode publique du repository qui retourne des composants ou des utilisateurs.
