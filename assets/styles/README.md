# Styles

Sass (SCSS), nommage BEM, un bloc par feuille. Compilé par `symfonycasts/sass-bundle`, sans Node. Pourquoi ces choix :
[ADR 0001](../../docs/adr/0001-styles.md).

| Dossier | Contenu |
| --- | --- |
| `app.scss` | Point d'entrée : des `@use`, dont l'ordre est l'ordre de la cascade |
| `abstracts/` | Jetons, fonctions et mixins. Ne produit aucun CSS |
| `base/` | Règles du document : remise à zéro, polices, page, apparitions |
| `roles/` | Styles partagés : titres, surtitres, panneaux, texte long |
| `layout/` | En-tête, menus, pied de page, largeurs |
| `components/` | Blocs employés à plusieurs endroits |
| `pages/` | Blocs propres à une page |

## Écrire un style

- **Un bloc = une feuille du même nom.** Elle ne nomme que ses classes : `.bloc`, `.bloc__element`, `.bloc--variante`,
  et ses états `is-*`. Pour régler un autre bloc : une variante posée dans le gabarit, une propriété personnalisée
  documentée (`--round-button-color`), ou l'élément du parent sur le même nœud, pour le placer.
- **Aucune valeur en dur.** Une valeur qui manque s'ajoute à `abstracts/_tokens.scss`.

| Besoin | Écrire |
| --- | --- |
| Couleur, voile de couleur | `$ink`, `tint($ink, "soft")` |
| Espacement, par crans de 4 px | `sp(4)` |
| Taille de texte, police | `text("sm")`, `$font-display` |
| Rayon, ombre | `radius("md")`, `shadow("card")` |
| Durée, par crans de 50 ms ; courbe | `dur(6)`, `$ease-out` |
| Couche d'empilement | `z("header")` |
| Petit écran | `@include until(mobile)` |
| Mouvement, si le visiteur l'accepte | `@include motion` |

`make lint-front` vérifie ces règles (`stylelint.config.js`) et la taille des feuilles, 150 lignes au plus. La CI aussi.
