---
trigger: model_decision
description: Règles de sécurité à appliquer dès qu'on touche un contrôleur, une entité, un formulaire ou une route impliquant des données utilisateur, des droits d'accès, ou une action destructive.
---

# Sécurité

## Contrôle d'accès
- Utiliser `#[IsGranted]` en attribut sur l'action (jamais `$this->denyAccessUnlessGranted()` en dur dans le corps).
- Un utilisateur ne peut lire, modifier ou supprimer que ses propres ressources — vérifier `$component->getAuthor() === $this->getUser()` ou déléguer à un Voter.
- Les routes d'administration (`/admin`, EasyAdmin) exigent `ROLE_ADMIN` au niveau du firewall (`config/packages/security.yaml`).

## Formulaires et validation
- Tout formulaire soumis par POST doit utiliser la protection CSRF de Symfony (`csrf_protection: true`, activé par défaut dans `config/packages/csrf.yaml`).
- Valider les DTOs et entités avec les contraintes `#[Assert\...]` sur les propriétés, pas à la main dans le contrôleur.
- Ne jamais faire confiance au champ `slug` fourni par l'utilisateur : le recalculer via `SlugConverter` avant la persistance.

## Données sensibles
- Aucun secret ni clé d'API dans le code ou dans `.env` versionné — utiliser `.env.local` ou `bin/console secrets:set`.
- Ne pas logger les mots de passe ni les tokens. `User::__serialize()` remplace déjà le mot de passe par son hash crc32c.

## Soft-delete
- Les entités `Component` et `User` ont un champ `deletedAt`. Toujours filtrer `WHERE deletedAt IS NULL` dans les requêtes publiques.
