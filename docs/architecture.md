# Architecture

## Trajet d'une requête

```mermaid
flowchart LR
    N[Navigateur] --> C[Caddy<br>HTTPS] --> X[nginx<br>fichiers, débit] --> P[PHP-FPM]
    P --> CT[Contrôleur] --> S[Service<br>Cart, Order, Account…] --> R[Dépôt Doctrine] --> B[(MySQL)]
    CT --> T[Gabarit Twig<br>ou *Output en JSON]
    S --> G[PaymentGateway] --> ST[Stripe]
    S --> M[Mailer] --> SM[Messagerie du domaine]
```

Un contrôleur lit la requête, appelle un service et rend une réponse. Les règles sont dans les services et les entités,
qui ne connaissent ni HTTP ni Twig.

`src/` est rangé par sujet : pour comprendre le panier, tout est dans `src/Cart/`. Une interface n'existe que si elle a deux
réalisations : `PaymentGateway` en a une vraie (Stripe) et une fausse (les tests).

## Panier

`CartStorage` choisit où vit le panier : la session d'un visiteur, ou la commande en brouillon d'un membre
(`DraftOrders`). Le reste du code ne voit qu'un `Cart`, qui porte les règles commerciales et calcule tous les montants.

Chaque changement renvoie le panier entier (`CartOutput`) : le script ne fait qu'afficher. Si plusieurs réponses arrivent
dans le désordre, seule la dernière demandée compte.

Deux appareils du même membre peuvent agir au même instant : `DraftOrders` les fait passer l'un après l'autre (verrou).

## Paiement

```mermaid
sequenceDiagram
    participant N as Navigateur
    participant G as GreenGoodies
    participant S as Stripe
    N->>G: POST /checkout/intent
    G->>G: calcule le montant du panier
    G->>S: prépare un paiement de ce montant
    S-->>G: numéro du paiement
    G->>G: note ce numéro sur la commande
    G-->>N: secret du paiement
    N->>S: carte saisie dans le cadre de Stripe
    S-->>N: retour vers /checkout/confirmation
    N->>G: numéro du paiement
    G->>S: ce paiement est-il accepté ?
    S-->>G: état, montant, commande
    G->>G: valide si le paiement est celui prévu, au centime près
```

L'adresse de retour ne prouve rien : c'est la réponse de Stripe qui compte. La commande n'est validée que si le paiement est
celui préparé pour elle, du montant exact de son contenu actuel, et s'il appartient au membre connecté. Recharger la page ne
crée pas de seconde commande.

## Protections

| Risque | Réponse | Où |
| --- | --- | --- |
| Lire ou modifier les données d'un autre | Voters, et préfixes privés dans `access_control` | `Security/*Voter.php`, `security.yaml` |
| Mots de passe essayés en série | Plafond par visiteur et par compte ; durée de réponse identique avec ou sans compte | `LoginRateLimiter`, `ConstantTimeLoginListener` |
| Compte pris par « mot de passe oublié » | Lien signé, valable une heure et une fois, qui n'est enregistré nulle part ; nom du site vérifié | `PasswordResetLink`, `trusted_hosts` |
| Adresses de membres devinées | Même réponse, et aussi rapide, avec ou sans compte : l'e-mail part après elle | `PasswordResetController` |
| Formulaires et comptes en masse | Plafond par visiteur, champ piège sur le contact | `VisitorThrottle`, `rate_limiter.yaml` |
| Action déclenchée depuis un autre site | Origine de chaque envoi vérifiée, sans session ni cookie | `csrf.yaml` |
| Script injecté | Échappement de Twig, politique de contenu avec nonce | `SecurityHeadersListener` |
| Montant ou quantité truqués | DTO validés, montants calculés par le serveur | `*Input`, `Cart` |
| Erreur technique affichée | Pages d'erreur du site, JSON normalisé, `display_errors` coupé | `Http/`, `docker/php/php.ini` |
| Intrus dans un conteneur | Code en lecture seule, aucun privilège, réseaux et secrets séparés | `compose.prod.yaml` |
| Serveur partagé étouffé | Mémoire, processeur, processus et journaux plafonnés, débit limité par nginx | `compose.prod.yaml`, `docker/nginx/` |

Chacune a son test : `tests/Functional/`, `tests/Unit/Security/`, `tests/Unit/Hosting/`.

## Erreurs

- Page : gabarit `bundles/TwigBundle/Exception/error.html.twig`, dans la langue du visiteur.
- Adresse JSON appelée par les scripts du site : Problem Details (RFC 9457), avec un message affichable tel quel.
- API : son format d'origine, `{"error": …, "code": …}` ([ADR 0002](adr/0002-api-publique.md)).

## Tests

| Dossier | Ce qu'il vérifie | Outil |
| --- | --- | --- |
| `tests/Unit/` | Calculs, traductions, réglages de production | PHPUnit |
| `tests/Functional/` | Chaque page et chaque adresse : accès, saisies, plafonds, contenu | PHPUnit, `WebTestCase` |
| `tests/Browser/` | Inscription, connexion, achat, navigation ; accessibilité de chaque page, à 1280 et 320 px | Panther, axe |
| `tests/Front/` | Logique des contrôleurs Stimulus | Vitest, jsdom |

Aucun test ne sort de la machine : Stripe est remplacé sur le serveur (`FakePaymentGateway`) et dans le navigateur.
