# CLAUDE.md — GreenGoodies

Boutique en ligne de démonstration : <https://greengoodies.eu>. Née d'une formation Symfony, elle sert de vitrine : le
dépôt est **public**, on y montre du code abouti. Aucune vente réelle, Stripe est en mode test.

## Où lire quoi

- [`docs/README.md`](docs/README.md) : carte de tous les documents. Un nouveau fichier de `docs/` s'y ajoute.
- [`docs/todo.md`](docs/todo.md) : ce qui reste à faire.
- [`docs/exploitation.md`](docs/exploitation.md) : à lire avant toute commande en production.
- [`docs/adr/0004-demonstration.md`](docs/adr/0004-demonstration.md) : ce que ce projet n'a pas, exprès (Sentry, alertes,
  mesure d'audience, sauvegardes planifiées). Ne pas le proposer.
- [`assets/styles/README.md`](assets/styles/README.md) : à lire avant d'écrire un style.

## Pile

| Couche | Choix |
| --- | --- |
| Serveur | PHP 8.5, Symfony 7.4 LTS, Doctrine ORM 3, MySQL 8.4 |
| Pages | Twig, Turbo et Stimulus par AssetMapper, Sass |
| Contrôles | PHPStan niveau 8, PHP-CS-Fixer, stylelint, PHPUnit, Panther et axe, Vitest |
| Production | Docker Compose sur un VPS partagé, derrière Caddy (projet `vps-edge`) |

Node ne sert qu'aux contrôles : le site se construit sans lui.

## Commandes

`make` affiche tout. Les plus utiles : `make install` (premier lancement), `make up`, `make console c="…"`, `make prepare`
puis `make lint` et `make test`, `make fix`, `make deploie`.

Les tests ont leurs conteneurs et leur base, en mémoire : ils ne touchent ni `.env.local`, ni la base de développement. Un
seul fichier : `docker compose --profile tests exec -T tests php bin/phpunit tests/Functional/CartTest.php`.

## Carte du code

`src/` est rangé par sujet, pas par type de classe :

| Dossier | Rôle |
| --- | --- |
| `Cart/` | Panier et règles commerciales. `Cart` est le seul endroit où un montant à payer est calculé |
| `Order/`, `Payment/` | Du panier à la commande payée ; `PaymentGateway` est la seule porte vers Stripe |
| `Account/` | Inscription, mot de passe oublié, profil, adresses, export et suppression des données |
| `Api/` | API publique : sortie, erreurs, limites ([ADR 0002](docs/adr/0002-api-publique.md)) |
| `Security/` | Voters, plafonds de tentatives, en-têtes et politique de contenu (CSP) |
| `Http/` | Erreurs des adresses JSON du site, au format Problem Details (RFC 9457) |
| `Controller/` | Légers : ils lisent la requête, appellent un service, rendent une réponse |

`assets/controllers/` : un contrôleur Stimulus par comportement. `assets/lib/` : ce qu'ils partagent.

## Règles du projet

**Argent.** Le code compte en centimes, avec des entiers. Les colonnes d'origine sont en euros : la conversion se fait dans
`Money/Cents`, nulle part ailleurs. Le navigateur affiche des montants, il n'en calcule aucun.

**Entrées et sorties.** Tout ce qui arrive passe par un DTO validé (`*Input`), tout ce qui sort en JSON par un `*Output`.
Jamais une entité dans un formulaire. Une entité n'a pas de `set…()` pour ses règles : elle a des méthodes qui disent ce qui
se passe (`confirm`, `expectPayment`, `makeDefault`).

**Accès.** Une page privée porte `#[IsGranted]`, et son préfixe est aussi dans `access_control`. Une donnée d'un membre passe
par un voter. Chaque page protégée a ses deux tests : anonyme renvoyé, autre membre refusé.

**Envois.** Tout ce qui modifie quelque chose est en POST, PUT ou DELETE, avec une preuve anti-CSRF. Ce qui est ouvert aux
anonymes a un plafond par visiteur (`VisitorThrottle`).

**Pages.** Aucun script en ligne sans le nonce (`csp_nonce()`). Stripe n'est autorisé que sur la page de paiement. Page
publique : titre et description uniques ; page privée : `noindex`.

**Textes.** Deux langues, mêmes clés (`messages.fr.yaml`, `messages.en.yaml`). Le catalogue vit en base, en français : le
texte français est la clé de `products.en.yaml`. Idem pour les erreurs de saisie, écrites dans le code
(`validators.en.yaml`).

**Scripts et tests** visent des attributs `data-*`, des libellés ou des rôles, jamais une classe de style.

**Base.** Une migration ne fait qu'ajouter ; supprimer ou renommer attend la mise en ligne suivante. L'ancien code doit
marcher avec la nouvelle base.

**Dépôt public.** Aucun secret, aucune donnée personnelle, aucune faille encore ouverte en ligne : ni dans le code, ni dans
les documents, ni dans un message de commit.

## Écrire du code ici

- Noms de classes, de méthodes et de tests en anglais ; commentaires en français, pour dire **pourquoi**. Commits en
  anglais (Conventional Commits).
- Un bug corrigé : son test d'abord, vu en échec, dans le même commit.
- Une tâche finie : sa ligne quitte `docs/todo.md` dans le commit ; un chantier fini se résume dans `docs/journal/`.
- Avant d'envoyer : `make lint test`. La CI lance les mêmes commandes sur `dev` et `main`, et rien ne part en ligne sans
  elle.
