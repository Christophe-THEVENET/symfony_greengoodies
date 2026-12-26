# Modèle de données

## Modèle conceptuel (MCD)

```mermaid
erDiagram
    MEMBRE ||--o{ ADRESSE : "se fait livrer à"
    MEMBRE ||--o{ COMMANDE : "passe"
    COMMANDE ||--|{ LIGNE : "contient"
    PRODUIT |o--o{ LIGNE : "est commandé par"
    MESSAGE {
        texte contenu
        date recu_le
    }
    INSCRIPTION_NEWSLETTER {
        texte email
        date inscrite_le
    }
```

- Une commande non payée est le **panier** du membre : il n'en a qu'une à la fois.
- Le panier d'un visiteur n'est pas en base, il vit dans sa session.
- Messages et inscriptions ne sont reliés à aucun membre.

## Modèle logique (MLD)

Clé primaire soulignée `id` partout, `#` pour une clé étrangère.

| Table | Colonnes | Remarques |
| --- | --- | --- |
| `user` | id, email (unique), roles, password, firstname, lastname, api_access_enabled, created_at | `password` : empreinte seulement |
| `address` | id, #user_id, label, line1, line2, postal_code, city, country, is_default, created_at | Supprimée avec le membre |
| `product` | id, slug (unique), name, short_description, long_description, price, image_filename, created_at | Textes en français, traduits par `products.en.yaml` |
| `order` | id, #user_id, total_amount, is_valid, order_number, stripe_payment_intent_id, paid_at, shipping_*, created_at | `is_valid` : payée. Supprimée avec le membre |
| `order_item` | id, #order_ref_id, #product_id (facultatif), product_name, product_image, quantity, unit_price, total_price | Copie du produit au jour de l'achat |
| `contact_message` | id, name, email, subject, message, handled, created_at | Effacé au bout d'un an |
| `newsletter_subscription` | id, email (unique), created_at | |

Dates en UTC. Montants en euros dans les colonnes d'origine, en centimes partout dans le code (`App\Money\Cents`).

Les noms de colonnes datent du projet d'origine (`is_valid`, `order_ref_id`) : les renommer n'apporterait rien au visiteur
et demanderait deux mises en ligne. Le code, lui, emploie des mots justes (`isPaid()`, `getOrder()`).
