# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Taste of Indonesia (TOI) is a Laravel 11 + Filament 3 marketplace/directory for Indonesian food businesses in Australia (prices in AUD, timezone logic uses `Australia/Melbourne`). It is ~2-year-old legacy code being cleaned up for a portfolio. Deeper docs live in [docs/](docs/): architecture, database, known issues, and the improvement roadmap. Read [docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md) before touching checkout, orders, auth, or exports.

## Environment & commands

Runs on Laravel Sail (Docker). Ports are non-default so it can run alongside the user's other Sail project: web `8080`, MySQL `3307` (host), Vite `5174`. DB name `rasaindonesia`, user `sail` / `password`.

```bash
./vendor/bin/sail up -d                # start (app + mysql)
./vendor/bin/sail stop
./vendor/bin/sail artisan <cmd>
./vendor/bin/sail npm run build        # Vite build (only app.css/app.js; no Blade view uses @vite yet)
./vendor/bin/sail artisan test                                   # full suite
./vendor/bin/sail artisan test --filter=ExampleTest              # single test/class
./vendor/bin/sail php vendor/bin/pint                            # formatter (Laravel Pint, no custom config)
```

- Tests run against a separate `testing` database (set in `phpunit.xml`). It must be migrated first; to touch it without risking the real DB, pass the env var into the container: `docker exec -e DB_DATABASE=testing taste-of-indonesia-laravel.test-1 php artisan migrate:fresh --force`. Never run `migrate:fresh` without that override — it would wipe `rasaindonesia`, which holds production data imported from a dump.
- The real data came from a MySQL dump, not seeders. Seeders only create roles (and miss the `partner` role) plus a test user.
- Uploaded files (`storage/app/public`) are not in git, so images referenced by DB rows are missing locally.
- API keys in `.env` (Stripe, Google OAuth/Maps, Resend) are blank locally; checkout, Google login and maps won't work without them. Several places read `env()` directly outside config files, so `php artisan config:cache` will break them.

## Architecture (big picture)

Four user surfaces share one `users` table and one session guard, separated by a custom role system (`roles` + `role_user` pivot, checked via `User::hasRole()` and the `check.role:<roles>` middleware alias — not Spatie):

| Surface | Who | Where |
|---|---|---|
| Public site + customer flows | guests, `customer` | Blade views in `resources/views`, controllers in `app/Http/Controllers` |
| Seller dashboard (`/dashboard/*`) | `seller` | `Dashboard*Controller`, `ProductDashboardController`, `OrderDashboardController`, views in `resources/views/dashboard` |
| Partner/courier portal (`/partner/*`) | `partner` | `Partner\*Controller` |
| Admin panel (`/admin`) | only user **id 2** (`User::canAccessPanel`) | Filament resources/pages/widgets auto-discovered from `app/Filament` |

Key cross-cutting flows (each spans several files):

- **Business lifecycle**: customer registers a business (`BusinessController@store`, unverified) or claims an unowned one (`BusinessClaim`). Admin approves in Filament (`BusinessApprovalResource` / `BusinessClaimResource`), which grants the `seller` role. `BusinessObserver` also adds or removes the `seller` role when `is_verified` / `user_id` change. Selling is separately gated by `businesses.orders_status` (`not_requested → pending → approved/rejected`), which sellers request from the orders dashboard and admins approve.
- **Cart → checkout → order**: `CartController` (JSON endpoints used by `public/js/cart.js` and inline scripts) → `CheckoutController@checkout` computes delivery fee (Google Distance Matrix + business shipping rules), weight/volumetric shipping cost, a fixed `order_fee` of 1, and grosses up for Stripe fees. It then creates a Stripe PaymentIntent with `capture_method=manual` and creates `Payment(incomplete)` + `Order(waiting)` *before* payment. The Stripe client redirects to `/order/success/{order}`, which flips payment to `pending`, generates a DomPDF invoice, and clears the cart. The seller then **approves** (captures the PaymentIntent, decrements stock, status `confirmed`) or **rejects** (cancels the intent). Delivery status: `waiting → confirmed → assigned → on_delivery → delivered` / `canceled`. There is no Stripe webhook.
- **Virtual businesses**: `is_virtual` businesses have no physical location; pickup happens at a physical business linked through the `virtual_pickup_locations` self-referencing pivot (`Business::pickupLocations()`).
- **Product options**: `ProductOptionGroup` (owned by a business) ↔ products via pivot; `ProductOption` rows carry prices. Selected options are stored as a JSON snapshot in `cart_items.options` / `order_items.options` in the shape `[{group_name, selected:[{id, price}]}]`. The same "decode options → look up ProductOption → build `options_for_view`" loop is copy-pasted in several controllers and in `OrderResource`.
- **Notifications & chat**: in-app notifications use a custom `notifications` table via `App\Helpers\NotificationHelper::send()` (autoloaded file; *not* Laravel's database notifications, even though `User` uses `Notifiable`). Chat is `Chat`/`Message` with Livewire components (`app/Livewire`), and `ChatService` posts system messages on order status changes. Superadmin user id `2` is hard-coded in `ChatService`, `OrderResource`, `RoleSeeder` and `User::canAccessPanel`.
- **Activity feed**: controllers write `Activity` rows (per business) for seller-dashboard timelines.
- **Traffic analytics**: the global `TrackTraffic` middleware inserts a `traffic_logs` row on *every* request; Filament widgets aggregate it.
- **Side modules**: Prosperity Expo event registration (QR ticket + PDF, check-in API at `GET /api/check-in/{qr}`, bulk email page), News/Events/Gallery/QnA CMS, QR links + stickers, Google Maps review scraper (`GoogleMapsScraper` shells out to Node/Puppeteer), and Excel/PDF/Word exports (`app/Exports`, `BusinessExportController`, `ExportController`).

## Conventions & gotchas

- `routes/web.php` contains duplicate definitions (e.g. `/` and `/show` are defined more than once; the last one wins) and many routes declared outside any middleware group. When adding routes, put them in the right auth/role group explicitly.
- Authorization is done ad hoc in controllers (`$model->business_id !== auth()->user()->business->id`). Only `TestimonialPolicy` exists. Follow the ownership-check pattern or add policies; several existing actions are missing the check (see known issues).
- Customer login is `TestimonialAuthController` (`/testimonial/login`; the name is historical). It matches by `email` **or** `name`, records failed attempts through `LoginThrottle`, and the `token.expired` middleware force-logs-out seller sessions 30 minutes after login. `TestimonialUser` is a legacy, unused auth model.
- Slugs are generated in model `booted()` hooks: `Business` gets `name-uniqid()` and regenerates whenever the name changes; `News` and `Events` slugs regenerate on every update.
- Blade views are large standalone pages with inline `<style>`/`<script>` and CDN assets (Bootstrap, jQuery, Tailwind CDN, GSAP, ionicons). Vendored JS lives in `public/assets/js`; `resources/css/app.css` / `resources/js/app.js` are mostly unused.
- Code comments and UI strings mix English and Indonesian.
