# ADR 0002 — L'API garde son contrat d'origine

- **Date** : 26 décembre 2026
- **Statut** : accepté

## Contexte

L'API suit le cahier des charges de la formation : `POST /api/login_check`, `GET /api/products`, et des erreurs de la forme
`{"error": "…", "code": 404}`. Une API neuve aurait aujourd'hui sa version dans l'adresse (`/api/v1/products`) et des erreurs
au format Problem Details (RFC 9457).

## Décision

Le contrat ne change pas : ni les adresses, ni les champs, ni la forme des erreurs. Une API en ligne se fait des clients
qu'on ne connaît pas ; les casser pour une norme ne leur apporterait rien.

Ce qui change se passe derrière : sortie par un DTO (`ProductOutput`), codes HTTP justes, plafond de tentatives, description
OpenAPI (`/api/doc.json`). `tests/Functional/ApiTest.php` fige le contrat.

## Conséquences

- Deux formats d'erreur cohabitent : celui de l'API, et Problem Details pour les adresses que seuls les scripts du site
  appellent. `Api/ApiErrorListener` et `Http/ProblemDetailsListener` se les partagent.
- Une nouvelle fonction de l'API ouvrirait `/api/v1`, avec les règles d'aujourd'hui.
