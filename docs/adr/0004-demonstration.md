# ADR 0004 — Une démonstration, sans les outils d'un site qui vend

- **Date** : 26 décembre 2026
- **Statut** : accepté

## Contexte

Les autres sites du même développeur partagent un socle : tests bloquants, mise en ligne en une commande, sauvegardes de nuit, suivi des
erreurs, alertes, mesure d'audience. GreenGoodies ne vend rien et n'a pas de clients. Il partage en revanche son serveur avec
un vrai site.

## Décision

**Gardé, parce qu'une faille ici toucherait l'autre site ou les visiteurs** : tests et CI bloquante, mise en ligne contrôlée,
sauvegarde avant chaque mise en ligne, conteneurs cloisonnés et plafonnés, mises à jour de sécurité, accessibilité, données
personnelles limitées et effaçables.

**Laissé de côté, exprès** :

| Outil | Pourquoi |
| --- | --- |
| Suivi des erreurs (Sentry), alertes de disponibilité | Personne n'attend ce site ; les journaux suffisent |
| Mesure d'audience | Aucune décision n'en dépend, et le site n'a ainsi aucun traceur |
| Sauvegardes planifiées et copies hors du serveur | Les données sont fictives ; celle d'avant la mise en ligne couvre l'erreur la plus probable |
| E-mails (confirmation, mot de passe oublié) | Ils demanderaient un expéditeur à entretenir, et une adresse à vérifier |

## Conséquences

- Un membre qui oublie son mot de passe recrée un compte. Le lien « mot de passe oublié » de la maquette, qui ne menait
  nulle part, a été retiré.
- Une panne peut durer jusqu'à ce que quelqu'un la remarque.
- Si le site devait vendre, cette décision serait la première à revoir, avec l'[ADR 0003](0003-paiement-stripe.md).
