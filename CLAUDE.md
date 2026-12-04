# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Taste of Indonesia (TOI) is a Laravel 12 + Filament 3 marketplace/directory for Indonesian food businesses in Australia (prices in AUD, timezone logic uses `Australia/Melbourne`). It is ~2-year-old legacy code being cleaned up for a portfolio. Deeper docs live in [docs/](docs/): architecture, database, known issues, and the improvement roadmap. Read [docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md) before touching checkout, orders, auth, or exports.

## Environment & commands

Runs on Laravel Sail (Docker). Ports are non-default so it can run alongside the user's other Sail project: web `8080`, MySQL `3307` (host), Vite `5174`. DB name `rasaindonesia`, user `sail` / `password`.

```bash
./vendor/bin/sail up -d                # start app, mysql, queue worker and scheduler
./vendor/bin/sail stop
./vendor/bin/sail artisan <cmd>
./vendor/bin/sail npm run build        # Vite build (only app.css/app.js; no Blade view uses @vite yet)
./vendor/bin/sail artisan test                                   # full suite
./vendor/bin/sail artisan test --filter=CartPricingTest          # single test class (or method name)
./vendor/bin/sail php vendor/bin/pint                            # formatter (pint.json: laravel preset)
./vendor/bin/sail php vendor/bin/phpstan analyse --memory-limit=1G   # Larastan level 5
```

`docker-compose.yml` also runs a `queue` container (`queue:work`) and a `scheduler` container (`schedule:work`, runs `orders:expire-unpaid` hourly). After changing job classes, restart the worker: `docker restart taste-of-indonesia-queue-1`.

CI (`.github/workflows/ci.yml`) runs `pint --test`, Larastan and the test suite on MySQL; keep all three green. Larastan uses `phpstan-baseline.neon` for legacy errors: new code must not add errors, and when a change fixes baselined errors, regenerate the baseline (`--generate-baseline`) because unmatched baseline entries fail the run.

- Tests use `RefreshDatabase` against a separate `testing` database (set in `phpunit.xml`); `tests/TestCase.php` seeds roles and has `customer()`, `seller()` (returns `[user, business]`) and `admin()` helpers. Factories exist for the marketplace models. Never run `migrate:fresh`/`db:wipe` against the default connection — `rasaindonesia` holds production data imported from a dump.
- Payments are faked in tests by binding `Tests\Fakes\FakePaymentGateway` to `App\Services\Payments\PaymentGateway`; never call Stripe from tests.
- The real data came from a MySQL dump. `DatabaseSeeder` creates roles plus `admin@example.com` / `password` (superadmin) for fresh installs.
- Back up the local DB before running migrations on it, as root (`sail` lacks FLUSH privileges, so its dump comes out empty): `docker exec taste-of-indonesia-mysql-1 mysqldump -uroot -ppassword --single-transaction rasaindonesia > ../db-backups/<name>.sql`.
- The production schema had hand-made changes that no migration recreated (`businesses.qr_link_id`, `qr_links.business_id`); `2026_12_04_000000_*` adds them only when missing. JSON columns are `longtext` in production but `json` in fresh installs.
- Uploaded files (`storage/app/public`) are not in git, so images referenced by DB rows are missing locally.
- API keys in `.env` (Stripe incl. `STRIPE_WEBHOOK_SECRET`, Google OAuth/Maps, Resend) are blank locally; checkout, Google login and maps won't work without them. Read keys through `config('services.*')`, never `env()` outside `config/`.

## Architecture (big picture)

Four user surfaces share one `users` table and one session guard, separated by a custom role system (`roles` + `role_user` pivot, checked via `User::hasRole()` and the `check.role:<roles>` middleware alias — not Spatie):

| Surface | Who | Where |
|---|---|---|
| Public site + customer flows | guests, `customer` | Blade views in `resources/views`, controllers in `app/Http/Controllers` |
| Seller dashboard (`/dashboard/*`) | `seller` | `Dashboard*Controller`, `ProductDashboardController`, `OrderDashboardController`, views in `resources/views/dashboard` |
| Partner/courier portal (`/partner/*`) | `partner` | `Partner\*Controller` |
| Admin panel (`/admin`) | `superadmin`/`admin` role (`User::isAdmin()`, gate `access-admin`) | Filament resources/pages/widgets auto-discovered from `app/Filament`; admin-only downloads live in the `can:access-admin` route group |

Key cross-cutting flows (each spans several files):

- **Business lifecycle**: customer registers a business (`BusinessController@store`, unverified) or claims an unowned one (`BusinessClaim`). Admin approves in Filament (`BusinessApprovalResource` / `BusinessClaimResource`), which grants the `seller` role. `BusinessObserver` also adds or removes the `seller` role when `is_verified` / `user_id` change. Selling is separately gated by `businesses.orders_status` (`not_requested → pending → approved/rejected`), which sellers request from the orders dashboard and admins approve.
- **Cart → checkout → order**: `CartController` (JSON endpoints used by `public/js/cart.js` and inline scripts) prices every line with `App\Services\Cart\CartPricingService` — the client sends only product id, quantity and option ids; prices always come from the DB, and checkout re-prices the cart again. `CheckoutController@checkout` computes delivery fee (Google Distance Matrix + business shipping rules), weight/volumetric shipping cost, a fixed `order_fee` of 1, grosses up for Stripe fees, authorises the card through `PaymentGateway::authorize()` (Stripe PaymentIntent, manual capture) and creates `Payment(incomplete)` + `Order(waiting)` *before* payment.
- **Payment state machine** (`app/Actions/Orders`): `ConfirmOrderPayment` moves `incomplete → pending` only after the gateway reports `requires_capture`, once (row lock), clearing only that business's cart and storing the invoice; it runs from `/order/success/{order}` and from the Stripe webhook (`POST /stripe/webhook`, `StripeWebhookController`). `ApproveOrder` (seller dashboard and Filament) locks product rows, checks stock, captures, then sets `paid`/`confirmed`; `RejectOrder` cancels the authorisation. `orders:expire-unpaid` (scheduled hourly in `routes/console.php`) cancels orders still `incomplete` after 24h. Delivery status: `waiting → confirmed → assigned → on_delivery → delivered` / `canceled`.
- **Virtual businesses**: `is_virtual` businesses have no physical location; pickup happens at a physical business linked through the `virtual_pickup_locations` self-referencing pivot (`Business::pickupLocations()`).
- **Product options**: `ProductOptionGroup` (owned by a business) ↔ products via pivot; `ProductOption` rows carry prices. Selected options are stored as a JSON snapshot in `cart_items.options` / `order_items.options` with the `App\Casts\SelectedOptions` cast, shape `[{group_id, group_name, selected:[{id, name, price}]}]`. Older rows were double-encoded and lack `group_id`/`name`; the cast reads both, so readers must tolerate missing keys. The "decode options → look up ProductOption → build `options_for_view`" loop is still copy-pasted in several controllers and `OrderResource`.
- **Notifications & chat**: in-app notifications use a custom `notifications` table via `App\Helpers\NotificationHelper::send()` (autoloaded file; *not* Laravel's database notifications, even though `User` uses `Notifiable`). Chat is `Chat`/`Message` with Livewire components (`app/Livewire`), and `ChatService` posts system messages on order status changes. User id `2` is still hard-coded as the default admin chat partner in `ChatService` and `OrderResource`.
- **Activity feed**: controllers write `Activity` rows (per business) for seller-dashboard timelines.
- **Traffic analytics**: the global `TrackTraffic` middleware inserts a `traffic_logs` row on *every* request; Filament widgets aggregate it.
- **Side modules**: Prosperity Expo event registration (QR ticket + PDF, admin check-in via `POST /admin/event-check-in/{qr}` from the Filament page, bulk email page), News/Events/Gallery/QnA CMS, QR links + stickers, Google Maps review scraper (`GoogleMapsScraper` runs the static `resources/scripts/google-maps-scraper.cjs` with the URL as an argument; only Google Maps URLs), and Excel/PDF/Word exports (`app/Exports`, `BusinessExportController`, `ExportController`, admin-only).

## Conventions & gotchas

- `routes/web.php` is grouped by audience (public, auth, customer, seller `dashboard.*`, partner, admin downloads). Add routes to the matching group; guests hitting `auth` routes are redirected to `testimonial.login` (there is no route named `login`). Several URLs/names are historical and referenced from views (`/partner/orders/review` is the customer's order review, `/dashboard/dashboard/...` paths) — keep them unless you update the callers.
- Authorization: seller-owned records use policies with a `manage` ability (`OrderPolicy`, `ProductPolicy`, `ProductOptionGroupPolicy`, `CategoryPolicy`, plus `TestimonialPolicy@reply`) built on `Policies\Concerns\OwnedByUsersBusiness`; call `$this->authorize('manage', $model)` (the base `Controller` has `AuthorizesRequests`). Validate submitted foreign ids against the seller's business (see `ProductDashboardController::ownedBy()`).
- Customer login is `TestimonialAuthController` (`/testimonial/login`; the name is historical) and partner login is `Partner\AuthController`; both use `Concerns\AuthenticatesByEmail` (email only — the form field is still named `username`; RateLimiter 5/min; session regenerated; remember-me opt-in). The `token.expired` middleware force-logs-out seller sessions 30 minutes after login. `TestimonialUser` is a legacy, unused auth model.
- Escape anything sellers or customers write. Admin rich text (news/events bodies) must go through `App\Support\RichText::clean()` before `{!! !!}`; Filament columns using `->html()` must `e()` user data.
- Slugs are generated in model `booted()` hooks: `Business` gets `name-uniqid()` and regenerates whenever the name changes; `News` and `Events` slugs regenerate on every update.
- Blade views are large standalone pages with inline `<style>`/`<script>` and CDN assets (Bootstrap, jQuery, Tailwind CDN, GSAP, ionicons). Vendored JS lives in `public/assets/js`; `resources/css/app.css` / `resources/js/app.js` are mostly unused.
- Code comments and UI strings mix English and Indonesian.
