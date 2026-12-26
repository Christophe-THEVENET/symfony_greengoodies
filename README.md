# GreenGoodies

[![CI](https://github.com/Christophe-THEVENET/symfony_greengoodies/actions/workflows/ci.yml/badge.svg)](https://github.com/Christophe-THEVENET/symfony_greengoodies/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-7.4_LTS-000000?logo=symfony&logoColor=white)
![Doctrine](https://img.shields.io/badge/Doctrine_ORM-3.x-FC6A31?logo=doctrine&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4_LTS-4479A1?logo=mysql&logoColor=white)
![Stimulus](https://img.shields.io/badge/Stimulus_+_Turbo-000000?logo=stimulus&logoColor=white)
![Sass](https://img.shields.io/badge/Sass-Dart-CC6699?logo=sass&logoColor=white)
![Stripe](https://img.shields.io/badge/Stripe-API-635BFF?logo=stripe&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)

Une boutique en ligne complète avec Symfony, du catalogue à la facture. En ligne ici : **<https://greengoodies.eu>**
(démonstration : rien n'est vendu, le paiement est en mode test).

[![Page d'accueil de GreenGoodies](docs/images/accueil.webp)](https://greengoodies.eu)

> Le projet initial, fait pendant une formation, a été développé **sans IA**. L'interface a ensuite été refaite avec
> **Claude Design** et **Claude Code**, puis l'ensemble du code repris avec **Claude Code** : sécurité, tests,
> accessibilité, mise en production.

## Ce que fait le site

- Catalogue, fiche produit, panier sans rechargement de page, paiement par carte, PayPal ou Klarna (Stripe).
- Compte : commandes, factures PDF, adresses, profil, mot de passe oublié, export et suppression de ses données.
- API en lecture, protégée par jeton JWT et décrite en OpenAPI.
- Deux langues, contact, newsletter, pages légales.

## Ce qu'il y a à regarder dans le code

| Sujet | Où |
| --- | --- |
| Règles commerciales isolées, montants en centimes entiers | [`src/Cart/Cart.php`](src/Cart/Cart.php) |
| Paiement vérifié auprès de Stripe, au centime près | [`src/Order/OrderPayment.php`](src/Order/OrderPayment.php) |
| Deux appareils qui modifient le même panier au même instant | [`src/Order/DraftOrders.php`](src/Order/DraftOrders.php) |
| Connexion : plafonds par visiteur et par compte, durée constante | [`src/Security/`](src/Security) |
| Mot de passe oublié : lien signé à usage unique, sans rien enregistrer | [`src/Account/PasswordResetLink.php`](src/Account/PasswordResetLink.php) |
| Politique de contenu stricte (CSP avec nonce), Stripe sur sa seule page | [`src/Security/SecurityHeadersListener.php`](src/Security/SecurityHeadersListener.php) |
| Erreurs JSON normalisées (RFC 9457) | [`src/Http/ProblemDetailsListener.php`](src/Http/ProblemDetailsListener.php) |
| Design system en Sass, règles vérifiées par un greffon stylelint maison | [`assets/styles/`](assets/styles), [`stylelint.config.js`](stylelint.config.js) |
| Accessibilité de chaque page contrôlée en navigateur (axe, WCAG 2.2 AA) | [`tests/Browser/EveryPageTest.php`](tests/Browser/EveryPageTest.php) |
| Conteneurs sans privilège, code en lecture seule | [`compose.prod.yaml`](compose.prod.yaml), et [son test](tests/Unit/Hosting/ProductionContainersTest.php) |
| Mise en ligne en une commande, qui se répare après un échec | [`scripts/deploie.sh`](scripts/deploie.sh) |

Les choix sont expliqués dans [`docs/`](docs/README.md) : [architecture](docs/architecture.md),
[modèle de données](docs/mcd-mld.md) et [décisions](docs/adr).

## Lancer le projet

Il faut Docker, Git et `make`. PHP, Composer, MySQL et Sass tournent dans des conteneurs.

```bash
git clone https://github.com/Christophe-THEVENET/symfony_greengoodies.git
cd symfony_greengoodies
make install   # réglages, dépendances, clés de l'API, base, styles
make demo      # remplit la boutique : neuf produits et un membre
```

Le site est sur <http://localhost:8088>. Membre de démonstration : `membre@exemple.fr`, mot de passe
`tortue-lampe-violon-42`.

Pour payer, il faut des [clés de test Stripe](https://dashboard.stripe.com/test/apikeys) dans `.env.local`, puis `make up`.
La carte `4242 4242 4242 4242` est acceptée, avec n'importe quelle date future et n'importe quel code.

Les e-mails du site ne sortent pas du PC : ils se lisent sur <http://localhost:8028> (Mailpit).

`make` affiche toutes les commandes.

## Contrôles et tests

```bash
make prepare   # une fois : conteneurs de test et leurs dépendances
make lint      # PHPStan niveau 8, PHP-CS-Fixer, stylelint, gabarits, failles connues
make test      # PHPUnit, navigateur compris (Panther), et Vitest
```

Les tests ont leur propre base, en mémoire, et n'appellent jamais Stripe. La CI lance les mêmes commandes.

## Production

Le site tourne sur un petit serveur partagé, derrière Caddy. `make deploie` attend les tests de GitHub, sauvegarde la base,
affiche une page d'attente, met à jour et vérifie le résultat : voir [`docs/exploitation.md`](docs/exploitation.md).

## Cahier des charges d'origine

Projet final du bootcamp Symfony d'OpenClassrooms : une boutique lyonnaise de produits biologiques, avec un espace client et
une API.

- [Maquettes de départ](https://www.figma.com/design/dwbwGIJqxan1qJFwKt8juV/Green-Goodies?node-id=0-1&p=f)
- [Spécifications fonctionnelles](https://s3.eu-west-1.amazonaws.com/course.oc-static.com/projects/876_DA_PHP_Sf_V2/P13/Spe%CC%81cifications+fonctionnelles+-+GreenGoodies.pdf)
- [Spécifications de l'API](https://s3.eu-west-1.amazonaws.com/course.oc-static.com/projects/876_DA_PHP_Sf_V2/P13/Spe%CC%81cifications+techniques+de+l'API+-+GreenGoodies.pdf)
