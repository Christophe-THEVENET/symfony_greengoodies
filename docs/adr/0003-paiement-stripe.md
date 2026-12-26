# ADR 0003 — Paiement validé au retour du visiteur

- **Date** : 26 décembre 2026
- **Statut** : accepté, pour une démonstration

## Contexte

Stripe annonce un paiement de deux façons : le visiteur revient sur le site avec le numéro du paiement, et le serveur de
Stripe peut appeler le site (webhook). La seconde marche même si le visiteur ferme son navigateur.

## Décision

La commande est validée au retour du visiteur. Le site demande alors à Stripe l'état du paiement, et vérifie qu'il est celui
préparé pour cette commande, du montant exact. Il n'y a pas de webhook.

PayPal et Klarna répondent « en cours » : l'argent arrive plus tard. La commande est validée dès leur accord.

## Pourquoi

Rien n'est vendu : un paiement perdu ne coûte rien à personne. Un webhook demanderait une adresse publique de plus, sa
signature à vérifier, et des paiements de test déclenchés par Stripe jusque sur les postes de développement.

## Conséquences

- Un visiteur qui ferme la page avant son retour garde son panier, sans commande validée.
- **Avant de vendre pour de vrai** : ajouter le webhook `payment_intent.succeeded`, attendre l'argent de PayPal et de Klarna,
  et passer aux clés de production. `OrderPayment::confirm()` se rappelle sans danger : une commande payée ne l'est pas deux
  fois.
