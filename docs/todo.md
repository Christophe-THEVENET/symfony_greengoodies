# Ce qui reste à faire

Seulement ce qui reste : une tâche finie quitte ce fichier dans le commit de son code. L'historique est dans
[`journal/`](journal/).

## À la prochaine mise en ligne

Le code ne s'en sert plus depuis décembre 2026. Une mise en ligne ne fait qu'ajouter : la suppression attend donc la suivante.

- [ ] Migration : supprimer la colonne `contact_message.ip_address` (et la propriété `ContactMessage::$ipAddress`).
- [ ] Migration : supprimer la table `messenger_messages` (et `schema_filter` dans `config/packages/doctrine.yaml`).

## Un jour, si le site en a besoin

- [ ] Montants en centimes dans la base aussi : colonnes neuves et copie, puis suppression des anciennes à la mise en
      ligne suivante.
- [ ] Vendre pour de vrai : webhook de Stripe ([ADR 0003](adr/0003-paiement-stripe.md)), e-mails et suivi
      ([ADR 0004](adr/0004-demonstration.md)).
