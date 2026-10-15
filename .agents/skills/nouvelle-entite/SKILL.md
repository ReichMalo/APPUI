---
name: nouvelle-entite
description: Crée une nouvelle entité Doctrine ORM avec sa migration et son repository. À utiliser quand on demande d'ajouter une table, un modèle métier, une entité ou une relation à la base de données.
---

# Créer une entité Doctrine ORM

## Étapes

1. **Présenter un plan** : nom de l'entité, champs (nom, type, nullable), relations (ManyToOne, OneToMany, ManyToMany), soft-delete requis ou non. **Attendre la validation.**

2. **Créer l'entité** dans `src/Entity/<NomEntite>.php` :
   - Attributs PHP pour le mapping ORM (`#[ORM\Entity]`, `#[ORM\Column]`, etc.)
   - Constructor property promotion pour les DTOs, setters fluents (`return $this`) pour les entités mutables
   - Initialiser les collections dans `__construct()` avec `new ArrayCollection()`
   - Ajouter `createdAt`/`updatedAt` si l'entité représente une ressource utilisateur
   - Ajouter `deletedAt` si un soft-delete est prévu

3. **Créer le Repository** dans `src/Repository/<NomEntite>Repository.php` avec au minimum une méthode de recherche utile.

4. **Générer la migration** :
   ```bash
   docker compose exec php bin/console make:migration --no-interaction
   ```
   Relire la migration générée. Si elle drop quelque chose d'inattendu, s'arrêter et signaler.

5. **Appliquer la migration** :
   ```bash
   docker compose exec php bin/console doctrine:migrations:migrate --no-interaction
   ```

6. **Vérifier** :
   ```bash
   docker compose exec php bin/console lint:container
   docker compose exec php bin/console doctrine:schema:validate
   ```

7. **Rendre un compte rendu** : fichier créé, champs, relations, nom de la migration.

## Contraintes
- Ne jamais modifier une migration existante.
- Ne jamais utiliser `doctrine:schema:update`.
- Respecter la règle `doctrine-conventions.md` (soft-delete, filtres deletedAt).
