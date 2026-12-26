# Ce que fait GreenGoodies

Boutique lyonnaise fictive de produits biologiques et éthiques. Le cahier des charges d'origine (formation Symfony
d'OpenClassrooms) demandait un catalogue, un panier, un compte et une API ; le paiement, les adresses, la facture, les
deux langues et le contact ont été ajoutés ensuite.

## Pages

| Page | Adresse | Pour qui |
| --- | --- | --- |
| Accueil et catalogue | `/` | Tout le monde |
| Fiche d'un produit | `/produit/{slug}` | Tout le monde |
| Panier | `/panier` | Tout le monde |
| Contact, newsletter | `/contact`, bas de l'accueil | Tout le monde |
| Pages légales | `/mentions-legales`, `/conditions-generales-de-vente`, `/confidentialite` | Tout le monde |
| Connexion, inscription, mot de passe oublié | `/connexion`, `/inscription`, `/mot-de-passe-oublie` | Visiteurs non connectés |
| Nouveau mot de passe | `/nouveau-mot-de-passe` | Qui a reçu le lien |
| Paiement et confirmation | `/checkout`, `/checkout/confirmation` | Membres |
| Compte : aperçu, commandes, adresses, profil | `/mon-compte/` | Membres |
| Facture PDF | `/mon-compte/commande/{id}/facture` | Le membre qui a commandé |

## Règles commerciales

- Port : 4,90 €, offert dès 49 € d'articles (avant remise).
- Remise « éco » de 10 % sur les articles, arrondie au centime le plus proche.
- De 1 à 99 exemplaires d'un même produit.
- Une commande est numérotée au paiement, dans une suite par année : `CMD-2026-000123`.
- Elle garde le nom, le prix et l'adresse du jour : un changement ultérieur ne la modifie pas.

## Panier

- Celui d'un visiteur vit dans sa session ; celui d'un membre dans sa base, et le suit sur tous ses appareils.
- À la connexion, le panier du visiteur devient celui du membre, sauf si le membre en avait déjà un.
- Tout se fait sans recharger la page. Les montants viennent toujours du serveur.

## Compte

- Mot de passe : 12 caractères au moins, difficile à deviner. Aucune règle de majuscule ou de chiffre.
- « Se souvenir de moi » : 30 jours, sur l'appareil où la case est cochée.
- Mot de passe oublié : un lien par e-mail, valable une heure, qui sert une fois. Trois par heure au plus pour un compte. Le
  changer ferme les sessions ouvertes ailleurs.
- Une adresse par défaut, celle de la livraison.
- Le membre télécharge toutes ses données (JSON) et supprime son compte lui-même : adresses, commandes et inscription à la
  newsletter partent avec lui.
- L'accès à l'API s'active dans le profil.

## API

`POST /api/login_check` donne un jeton d'une heure ; `GET /api/products` rend le catalogue. Description complète, au
format OpenAPI : `/api/doc.json`.

## Langues

Français par défaut, anglais au choix du visiteur (cookie `gg_lang`). Les adresses sont les mêmes dans les deux langues.

## Ce qui est fictif

Avis de clients, notes, promotions affichées, chiffres et programme de fidélité viennent de la maquette. Ils ne sont pas
annoncés aux moteurs de recherche, et les pages légales disent que rien n'est vendu.
