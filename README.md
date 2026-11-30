# Connect Marketplace: Stripe Connect split payments in Laravel

A multi-vendor store built on **Laravel 13 + Stripe Connect (Express)**. A customer pays
**once** for a cart that holds products from several sellers. The platform keeps a
commission and pays each seller their share with a separate **Transfer**. Partial refunds
are handled correctly whether the seller has been paid yet or not.

## How the money flows

```
Customer ──1 PaymentIntent (transfer_group=ORDER-x)──► Platform balance
                                                       │
                     seller fulfils + hold window ─────┤
                                                       ├─ Transfer → Seller A (net of fee & refunds)
                                                       └─ Transfer → Seller B
```

The app uses **separate charges and transfers**, not destination charges, because:

- one charge has to fund **several** connected accounts, and
- each seller is paid **on their own timeline** (after fulfilment and a refund hold window).

Data model: `orders` (the single payment) → `seller_orders` (one per seller: subtotal,
platform fee, seller amount, refund totals, transfer status) → `order_items`.
Every money movement is also written to `ledger_entries`.

## Partial refunds

A refund always targets **one seller order**, because each seller's money is in a
different state. A refund covering items from two sellers becomes two Stripe refunds.
The refunded amount is split proportionally between the seller share and the platform
commission (`CommissionCalculator::allocateRefund`). The last refund uses the exact
remaining amounts, so rounding never leaks a cent.

### 1. Before the supplier transfer (`transfer_status = pending`)

1. `Refund` on the PaymentIntent for the amount. The money comes from the platform balance.
2. Lower the seller order's `seller_refunded_amount`.
3. When the transfer runs later, it sends `seller_amount - seller_refunded_amount`.
   Nothing has to be clawed back because nothing has left the platform.
4. If everything is refunded, the transfer is marked `canceled` and never made.

### 2. After the supplier transfer (`transfer_status = transferred`)

1. **Refund the customer first** (from the platform balance), so the customer is made
   whole whatever the seller's balance is.
2. Create a **Transfer Reversal** on the seller's transfer for the seller's share of the
   refund. `reverse_transfer: true` only exists for destination charges, so this
   reversal has to be explicit.
3. If the reversal **fails** (for example, the seller already paid out and their balance
   is short), the refund still stands. The shortfall goes into
   `sellers.outstanding_debt` and is **withheld from that seller's next transfer**.
4. If Stripe later reports the refund as **failed** (`refund.failed` webhook), the
   booking is undone and the reversed amount is transferred back to the seller.

### Safety

- **Idempotency keys** on every Stripe write, scoped by the random order number so environments sharing a Stripe account never collide (`refund-{order}-{id}`, `reversal-{order}-{id}`,
  `transfer-{order}-{sellerOrder}-{amount}`). The local `refunds` row is created *before*
  Stripe is called, so a crash and retry can never refund twice.
- **Per-seller-order lock** (`Cache::lock`), shared by `RefundService` and
  `PayoutService`, so a refund and a transfer for the same seller never interleave.
- **Webhooks** are signature-verified and deduplicated (`stripe_webhook_events`).
- All amounts are integer cents.

The key code is in [`RefundService`](app/Services/Marketplace/RefundService.php),
[`PayoutService`](app/Services/Marketplace/PayoutService.php),
[`CheckoutService`](app/Services/Marketplace/CheckoutService.php) and
[`StripeGateway`](app/Payments/StripeGateway.php).

## Running it

Requirements: PHP 8.3+ (with `pdo_sqlite`), Composer, Node 20+, and the
[Stripe CLI](https://docs.stripe.com/stripe-cli) for local webhooks.

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate   # skip if .env exists
# put your test keys in .env: STRIPE_KEY, STRIPE_SECRET
php artisan migrate:fresh --seed
php artisan serve

# second terminal: forward webhooks and copy the whsec_... into STRIPE_WEBHOOK_SECRET
stripe listen --forward-to localhost:8000/stripe/webhook \
  --events payment_intent.succeeded,payment_intent.payment_failed,account.updated,refund.updated,refund.failed
```

In the Stripe dashboard, **Connect must be enabled** on your test account.

**Seller accounts are created with Accounts v2** (`STRIPE_ACCOUNTS_API=v2`, the default).
New Connect platforms require it: they no longer allow legacy `type: express` accounts.
Each seller gets an Express-dashboard account with the `recipient` configuration
(`stripe_balance.stripe_transfers`) plus `merchant`, Stripe-managed losses, and
platform-collected fees. Onboarding is Stripe-hosted. For an older platform that still
allows v1 Express accounts, set `STRIPE_ACCOUNTS_API=v1`.

If you register a separate **Connect** webhook endpoint for `account.updated`, put both
signing secrets in `STRIPE_WEBHOOK_SECRET`, comma-separated.

Demo logins (password `password`): `admin@example.com`, `customer@example.com`,
`seller1@example.com`, `seller2@example.com`, `seller3@example.com`.

### Demo script

1. Log in as **seller1** and click **Connect with Stripe**. In test mode, use Stripe's
   test data (phone `000 000 0000`, SMS code `000000`, routing `110000000`,
   account `000123456789`). Do the same for **seller2**.
   *(Or set `STRIPE_DEMO_ACCOUNTS=acct_..,acct_..` before seeding.)*
2. As **customer**, add items from both stores to the cart and pay with `4242 4242 4242 4242`.
3. As **admin**, open the order. You'll see one payment split into two seller orders.
4. **Refund before transfer:** enter a refund quantity on a seller-1 item and click
   *Issue refund*. The phase is "Before transfer" and no reversal is made.
5. Click **Release transfer now** on seller 2, then refund one of seller 2's items. The
   phase is "After transfer", and the Transfer Reversal appears in the refunds table and
   the ledger.
6. The normal payout path: the seller clicks **Mark as fulfilled**, and the scheduled
   `php artisan marketplace:release-payouts` command (hourly, run with
   `php artisan schedule:work`) transfers it after `MARKETPLACE_PAYOUT_HOLD_DAYS`.

### Checking against real Stripe

```bash
php artisan marketplace:stripe-e2e   # test keys only; local DB changes are rolled back
```

This runs a checkout, a real card payment and a partial refund before transfer. With two
connected accounts that **finished onboarding**, it also checks the real transfers and the
Transfer Reversal after a refund. It uses the first two onboarded sellers in the database,
or `--accounts=acct_x,acct_y`. Accounts v2 platforms can't pre-verify accounts through
the API, so onboard two sellers through the UI first (test data, takes a minute each).
Set `STRIPE_CONNECT_COUNTRY`
and `MARKETPLACE_CURRENCY` to match your platform account's country (for example `GB` / `gbp`).

## Deployment (Docker)

```bash
git clone https://github.com/Major2225096/marketplace.git /opt/marketplace && cd /opt/marketplace
cp .env.example .env   # set APP_ENV=production, APP_DEBUG=false, APP_KEY, APP_URL,
                       # DB_DATABASE=/data/database.sqlite, Stripe keys, DEMO_PASSWORD
docker compose up -d --build        # app on :8080, plus a scheduler container
```

On first boot the container migrates and seeds the database. SQLite is kept in the
`data` volume. To update: `git pull && docker compose up -d --build`.

## Tests

```bash
php artisan test
```

The suite swaps Stripe for an in-memory fake (`tests/Fakes/FakePaymentGateway.php`) and covers:
- the split
- refunds before and after transfer
- multi-seller refunds
- over-refund guards
- rounding
- failed reversal becoming seller debt that is netted from the next transfer
- debt carry-over
- async refund failure restoring the seller
- webhook idempotency and signatures
- the hold window
- access control

## Production notes

- Stripe processing fees are not returned on refunds. With separate charges the
  platform absorbs them. Price your commission with that in mind.
- A Transfer Reversal can fail when the seller's balance is short (they already paid out).
  That's why the debt mechanism exists: the customer is always refunded, and the
  shortfall is recovered from the seller's next transfer.
- Use MySQL or Postgres and Redis (for `Cache::lock`) in production, and run a queue
  worker plus the scheduler.
