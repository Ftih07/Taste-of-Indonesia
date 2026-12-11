# Taste of Indonesia

A marketplace and directory for Indonesian restaurants and grocery shops in Australia. Customers find a store, order from its menu and pay by card. Stores accept orders and get paid out from a seller dashboard. Couriers deliver through their own portal. Admins run everything from a Filament panel.

It began as a two-year-old production app with no tests, unauthenticated data exports and prices taken from the browser. I rebuilt it into something I'd be comfortable running for real. The [case study](docs/CASE-STUDY.md) covers what was wrong and what changed.

![Home page](docs/screenshots/home.webp)

| Store page and menu | Cart drawer |
|---|---|
| ![Store page](docs/screenshots/store.webp) | ![Cart](docs/screenshots/cart.webp) |
| **Checkout** (suburb fallback when no Maps key is set) | **Order tracking** |
| ![Checkout](docs/screenshots/checkout.webp) | ![Tracking](docs/screenshots/tracking.webp) |
| **Seller dashboard** | **Seller orders** |
| ![Seller dashboard](docs/screenshots/seller-dashboard.webp) | ![Seller orders](docs/screenshots/seller-orders.webp) |
| **Seller payouts** | **Admin panel (Filament)** |
| ![Payouts](docs/screenshots/seller-payouts.webp) | ![Admin](docs/screenshots/admin-dashboard.webp) |

## Features

**Customers**
- Browse a directory with server-side filters. Store pages have the menu, opening hours, reviews and directions.
- A cart per store with product options (e.g. spice level, extra sambal). Every price comes from the database, never from the browser.
- Delivery or pickup. The delivery fee follows each store's own rules (flat, per km or both, plus a weight charge). It uses Google Distance Matrix, or a suburb-based estimate when no Maps key is configured.
- Card payment with Stripe (authorise now, capture when the store accepts). Order tracking, PDF invoices, and chat with the store or with support.
- Password reset, Google sign-in, and email at each step: order received, accepted, on the way, delivered, cancelled, refunded.
- Discount vouchers typed at checkout, a clustered map of nearby places, and self-service account deletion.

**Stores (sellers)**
- An onboarding checklist, menu and option-group management, and delivery and pickup settings.
- Accept or reject orders within 12 hours. Unanswered orders are cancelled automatically and the card hold is released.
- Deliver themselves, or have their delivery partner (an Indonesian export partner) pick orders up automatically.
- Hide the store from the site, and see "Pickups here": partner stores' orders that customers collect at this store.
- Revenue charts, best sellers, review replies, and a payouts page with an encrypted bank account and payout history.

**Admin**
- Approve new stores and ownership claims.
- Link stores to delivery partners, run stores without an owner ("managed by admin"), refund orders (full or partial), and record payouts against each store's owed balance.
- Create discount vouchers for chosen stores, with dates, minimum spend and usage limits.
- Traffic analytics, a news/events/Q&A CMS, Excel/PDF/Word exports, and event registration with QR check-in.

## Tech stack

- **Backend:** Laravel 12 (PHP 8.4), MySQL 8, Filament 3 admin, Livewire 3 (chat).
- **Frontend:** Blade + Tailwind CSS + Alpine.js, built with Vite.
- **Integrations:** Stripe (PaymentIntents with manual capture, refunds, webhooks), Google Maps / Distance Matrix, Google OAuth.
- **Infrastructure:** database queue for all mail, scheduler for order expiry and clean-up, and dompdf for invoices. It runs on Laravel Sail locally and on plain cPanel shared hosting in production ([deploy guide](docs/DEPLOY-CPANEL.md)).
- **Quality:** 319 feature tests, Larastan level 5 and Pint, all run in GitHub Actions against MySQL.

## How it's built

Business rules live in small, tested classes rather than controllers:

| Concern | Where |
|---|---|
| Pricing a cart (DB prices, option validation) | `App\Services\Cart\CartPricingService` |
| Placing an order (re-price, shipping quote, stock, opening hours, card authorisation) | `App\Actions\Orders\PlaceOrder` |
| Money: fees and card-fee gross-up in integer cents | `App\Services\Checkout\OrderPricing` |
| Payment state machine (confirm once with a row lock, capture on accept, cancel, refund) | `App\Actions\Orders\*` |
| Who may move an order to which status | `App\Support\OrderStatusFlow` |
| What each store is owed | `App\Support\SellerBalance` |
| Side effects of a status change (in-app notification, chat message, email) | `OrderObserver` → `OrderStatusChanged` → listeners |

```mermaid
sequenceDiagram
    autonumber
    participant C as Customer
    participant App as Laravel
    participant S as Stripe
    participant St as Store
    C->>App: Checkout (product ids + quantities only)
    App->>App: Re-price, quote delivery, check stock and hours
    App->>S: Authorise card (manual capture)
    C->>S: Confirm payment
    S-->>App: Webhook / redirect: requires_capture
    App->>St: Email + notification "new order to accept"
    St->>App: Accept
    App->>S: Capture
    App-->>C: Email "accepted" → "on the way" → "delivered"
    Note over App,S: No answer in 12h → cancel and release the hold. Cancelled after capture → automatic refund.
```

More detail: [architecture](docs/ARCHITECTURE.md), [database](docs/DATABASE.md), [known issues and fix history](docs/KNOWN-ISSUES.md). Most internal docs are written in Indonesian.

## Running it locally

Requirements: Docker. Ports are non-default (web `8081`, MySQL `3308`, Vite `5174`, Mailpit `8026`).

```bash
git clone https://github.com/Ftih07/Taste-of-Indonesia.git && cd Taste-of-Indonesia
cp .env.example .env
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail artisan migrate --seed --seeder=DemoSeeder   # demo marketplace (empty database only)
./vendor/bin/sail npm install && ./vendor/bin/sail npm run build
```

Open http://localhost:8081. Emails land in Mailpit at http://localhost:8026. To reset the demo data: `./vendor/bin/sail artisan demo:reset` (only runs on an empty database or one that already holds the demo data).

### Demo accounts

All demo accounts use the password `Demo12345`.

| Role | Email | Where |
|---|---|---|
| Customer | `customer@demo.test` | `/login` |
| Seller (Rumah Makan Minang Jaya) | `seller@demo.test` | `/login` → `/dashboard` |
| Delivery partner (Nusantara Ekspor) | `courier@demo.test` | `/partner/login` |
| Admin | `admin@demo.test` | `/admin` |

The demo data is a made-up marketplace: ten Indonesian food businesses in Melbourne and Sydney (plus one waiting for approval), each with its own owner account (`mbok.sri@demo.test`, `made@demo.test`, … see `DemoSeeder`). It also has about 190 orders over three months, reviews with replies, chats, payouts, news, events and a month of page views for the admin charts. The same data is generated on every run. The food photos are Creative Commons images from Openverse, credited on `/image-credits` (shown in demo mode) and in `database/seeders/Demo/images/credits.json`.

The demo works without any API keys:
- Without a Google Maps key, checkout asks for a suburb and estimates the distance.
- Payments need Stripe test keys (`STRIPE_KEY`, `STRIPE_SECRET`) in `.env`. Pay with card `4242 4242 4242 4242`, any future date and any CVC.
- For webhooks, run `stripe listen --forward-to localhost:8081/stripe/webhook` and put the printed secret in `STRIPE_WEBHOOK_SECRET`.

Setting `APP_DEMO=true` shows a demo banner, lists the demo accounts on the sign-in page, and resets the data every night at 04:00.

### Checks

```bash
./vendor/bin/sail artisan test                                      # feature tests (separate `testing` DB)
./vendor/bin/sail php vendor/bin/phpstan analyse --memory-limit=1G  # Larastan level 5
./vendor/bin/sail php vendor/bin/pint --test                        # code style
```

Tests never call Stripe or Google: payments go through a fake `PaymentGateway`, and HTTP calls are faked.

## Status

The code is production-ready. Before going live:
- Fill in the legal details (`LEGAL_*` in `.env`) and have the terms, privacy and refund pages reviewed by a lawyer.
- Use live Stripe keys and a real mail account.

Payouts to stores are manual bank transfers recorded in the admin panel (no Stripe Connect yet).
