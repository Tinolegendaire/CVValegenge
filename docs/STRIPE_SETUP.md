# Configuration Stripe Checkout et Webhooks

## 1. Principes de sécurité financière

1. **Zéro confiance envers le client** : le navigateur choisit uniquement `planCode` (`PRO` ou `PREMIUM`) et `interval` (`monthly` ou `yearly`). Le backend résout le `stripe_price_id` stocké en base dans la table `plans`.
2. **Activation exclusivement par webhook signé** : la page `/billing/return` ne déclenche jamais l'activation d'un forfait. Elle interroge `GET /api/v1/payments/checkout-status` jusqu'à ce que le webhook signé ait mis à jour la base de données.
3. **Vérification stricte** : `StripeWebhookService` valide la signature HMAC `Stripe-Signature`, vérifie que le montant payé (`amount_total`) et la devise (`currency`) correspondent exactement au plan, et garantit l'idempotence via la table `stripe_events`.

## 2. Configuration locale avec Stripe CLI

```bash
stripe login
stripe listen --forward-to http://127.0.0.1:8000/api/v1/webhooks/stripe
```

Copiez le secret `whsec_...` affiché dans `backend/.env.local` (`STRIPE_WEBHOOK_SECRET`), puis renseignez les Price IDs Stripe dans la table `plans` (via le back-office admin ou SQL).

## 3. Événements gérés

- `checkout.session.completed` : active l'abonnement payant et enregistre la trace `Payment`.
- `invoice.paid` : prolonge la date de fin de période (`ends_at`).
- `invoice.payment_failed` : bascule l'abonnement en période de grâce (`+5 jours`).
- `customer.subscription.deleted` & `charge.refunded` : rétrograde immédiatement le compte vers le forfait `FREE`.
