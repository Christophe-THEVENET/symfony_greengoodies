# ADR 0001 — Des styles en blocs, vérifiés à chaque envoi

- **Date** : 26 décembre 2026
- **Statut** : accepté

## Contexte

Les styles d'origine étaient rangés par type (boutons, cartes…), mais les pages retouchaient l'intérieur des composants :
changer un bouton cassait une page. Couleurs, durées et espacements étaient recopiés à la main.

## Décision

1. **Sass, sans Node**, compilé par `symfonycasts/sass-bundle` : le site se construit avec PHP seul.
2. **BEM, un bloc par feuille.** Une feuille ne nomme que les classes de son bloc. Pour en régler un autre : une variante
   posée dans le gabarit, une propriété personnalisée documentée, ou l'élément du parent sur le même nœud, pour le placer.
3. **Tout vient d'un jeton** : couleurs, tailles de texte, rayons, ombres, couches, espacements par crans de 4 px, durées
   par crans de 50 ms. Une fonction Sass qui ne connaît pas un jeton arrête la compilation.
4. **stylelint le vérifie**, avec des règles écrites pour ce projet. L'appartenance d'une classe à son bloc est contrôlée
   par `scripts/stylelint-block-scope.js`, la taille des feuilles par `scripts/check-file-size.js`.

## Conséquences

- Une règle que rien ne vérifie finit oubliée : celles-ci arrêtent la CI.
- Ajouter une feuille demande une ligne dans `app.scss`, dont l'ordre est celui de la cascade.
- Une valeur nouvelle passe par `_tokens.scss` : c'est voulu, elle se discute à un seul endroit.
- Tailwind a été écarté : le site existait déjà en Sass, et deux systèmes se contrediraient.
