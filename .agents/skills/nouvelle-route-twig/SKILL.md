---
name: nouvelle-route-twig
description: Ajoute une nouvelle page rendue côté serveur avec Twig : contrôleur, template, route. À utiliser quand on demande d'ajouter une page, une vue, un écran ou une URL dans l'application.
---

# Créer une route Twig + contrôleur

## Étapes

1. **Clarifier** : URL, nom de route (`app_...`), données à afficher, accès public ou connecté, formulaire ou lecture seule.

2. **Créer ou compléter le contrôleur** dans `src/Controller/` :
   - Étend `AbstractController`
   - Attribut `#[Route(..., name: 'app_...')]` sur la méthode
   - Injection des dépendances par le constructeur (repositories, services)
   - Logique minimale : récupérer les données, renvoyer `$this->render(...)`
   - Accès restreint : `#[IsGranted('ROLE_USER')]` sur la méthode si nécessaire

3. **Créer le template** dans `templates/<domaine>/<nom>.html.twig` :
   - Hérite de `base.html.twig` (`{% extends 'base.html.twig' %}`)
   - Partiels dans `_<nom>.html.twig` si réutilisables
   - Routing avec `{{ path('nom_route') }}`, jamais d'URL en dur

4. **Vérifier les routes** :
   ```bash
   docker compose exec php bin/console debug:router | grep app_
   docker compose exec php bin/console lint:twig templates/
   docker compose exec php bin/console lint:container
   ```

5. **Rendre un compte rendu** : URL, nom de route, template créé, données injectées.

## Contraintes
- Contrôleurs fins : pas de logique métier ni de requêtes SQL directes — déléguer aux repositories.
- Respecter la règle `twig-conventions.md` (escape, routing, assets).
- Si la page modifie des données, utiliser un formulaire Symfony (`Form`) avec protection CSRF.
