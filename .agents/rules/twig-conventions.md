---
trigger: glob
globs: "templates/**/*.twig"
---

# Conventions templates Twig

## Structure
- Les templates par domaine (`battle/`, `componentPage/`, `publication/`) héritent de `base.html.twig`.
- Les partiels réutilisables sont préfixés par `_` (ex. `_card.html.twig`, `_navbar.html.twig`).
- Inclure avec `{{ include('partial/_footer.html.twig') }}`, pas de `{% include %}` avec chemin absolu.

## Routing
- Toujours `{{ path('nom_route') }}` ou `{{ url('nom_route') }}` — jamais d'URL en dur.
- Les noms de routes viennent des attributs `#[Route(name: 'app_...')]` définis dans les contrôleurs.

## Sécurité dans les vues
- Utiliser `{{ composant.description | e }}` (auto-escape activé) — ne jamais désactiver l'escape sans justification.
- Afficher des actions sensibles uniquement si `is_granted('ROLE_USER')` ou `app.user == composant.author`.

## Assets
- Utiliser `{{ asset('path') }}` pour les fichiers statiques, jamais de chemin relatif.

## Composants Twig
- Des Twig Components sont disponibles (`twig/extra-bundle`, `symfony/ux-twig-component`). Préférer un composant Twig à un partial dès qu'il y a une logique PHP associée.
