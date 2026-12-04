# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Taste of Indonesia (TOI) is a Laravel 12 + Filament 3 marketplace/directory for Indonesian food businesses in Australia (prices in AUD, timezone logic uses `Australia/Melbourne`). It is ~2-year-old legacy code being cleaned up for a portfolio. Deeper docs live in [docs/](docs/): architecture, database, known issues, and the improvement roadmap. Read [docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md) before touching checkout, orders, auth, or exports.

## Environment & commands

Runs on Laravel Sail (Docker). Ports are non-default so it can run alongside the user's other Sail project: web `8080`, MySQL `3307` (host), Vite `5174`. DB name `rasaindonesia`, user `sail` / `password`.

```bash
./vendor/bin/sail up -d                # start app, mysql, queue worker and scheduler
./vendor/bin/sail stop
./vendor/bin/sail artisan <cmd>
./vendor/bin/sail npm run build        # Vite build (Tailwind + Alpine stores); run after changing views/CSS/JS
./vendor/bin/sail artisan test                                   # full suite
./vendor/bin/sail artisan test --filter=CartPricingTest          # single test class (or method name)
./vendor/bin/sail php vendor/bin/pint                            # formatter (pint.json: laravel preset)
./vendor/bin/sail php vendor/bin/phpstan analyse --memory-limit=1G   # Larastan level 5
```

`docker-compose.yml` also runs a `queue` container (`queue:work`) and a `scheduler` container (`schedule:work`, runs `orders:expire-unpaid` hourly). After changing job classes, restart the worker: `docker restart taste-of-indonesia-queue-1`.

CI (`.github/workflows/ci.yml`) runs `pint --test`, Larastan and the test suite on MySQL; keep all three green. Larastan uses `phpstan-baseline.neon` for legacy errors: new code must not add errors, and when a change fixes baselined errors, regenerate the baseline (`--generate-baseline`) because unmatched baseline entries fail the run.

- Tests use `RefreshDatabase` against a separate `testing` database (set in `phpunit.xml`); `tests/TestCase.php` seeds roles and has `customer()`, `seller()` (returns `[user, business]`) and `admin()` helpers. Factories exist for the marketplace models. Never run `migrate:fresh`/`db:wipe` against the default connection — `rasaindonesia` holds production data imported from a dump.
- Payments are faked in tests by binding `Tests\Fakes\FakePaymentGateway` to `App\Services\Payments\PaymentGateway`; never call Stripe from tests.
- The real data came from a MySQL dump. `DatabaseSeeder` creates roles plus `admin@example.com` / `password` (superadmin) for fresh installs. The local DB also has `demo.customer@example.com` / `Lokal12345` for trying the customer flow; neither account belongs in production.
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
- **Delivery responsibility**: accepting a delivery order sets `orders.fulfilled_by` (`seller` or `courier`). `App\Support\OrderStatusFlow` is the single source of who may set which status (seller: own deliveries and pickups; admin: assigns a courier → `assigned`; partner portal: `on_delivery`/`delivered`). Validate status changes with `Rule::in(OrderStatusFlow::values(...))` — not `Rule::enum()->only()`, which allows everything when the list is empty.
- **Seller onboarding**: one approval. `BusinessObserver` sets `orders_status = approved` when a business becomes verified (unless an admin paused it with `rejected`); claims verify the business. `Support\SellerOnboarding` drives the dashboard checklist. `Business::takes_online_orders` / `takingOnlineOrders()` is the single definition of "can order online"; `is_open` uses `config('marketplace.timezone')`.
- **Cart → checkout → order**: `CartController` (JSON endpoints used by `public/js/cart.js` and inline scripts) prices every line with `App\Services\Cart\CartPricingService` — the client sends only product id, quantity and option ids; prices always come from the DB, and checkout re-prices the cart again. `CheckoutController@checkout` (validated by `CheckoutRequest`) calls the `PlaceOrder` action: re-price, `ShippingCalculator` quote (business shipping rules + `DistanceMatrix`, cached), stock/distance/opening checks, `OrderPricing` totals in integer cents (order fee and card-fee gross-up in `config/marketplace.php`), `PaymentGateway::authorize()` (Stripe PaymentIntent, manual capture), then `Payment(incomplete)` + `Order(waiting)` *before* payment. The same `ShippingCalculator` serves the live preview (`POST /shipping/calculate`).
- **Payment state machine** (`app/Actions/Orders`): `ConfirmOrderPayment` moves `incomplete → pending` only after the gateway reports `requires_capture`, once (row lock), clearing only that business's cart and storing the invoice; it runs from `/order/success/{order}` and from the Stripe webhook (`POST /stripe/webhook`, `StripeWebhookController`). `ApproveOrder` (seller dashboard and Filament) locks product rows, checks stock, captures, then sets `paid`/`confirmed`; `RejectOrder` cancels the authorisation. `orders:expire-unpaid` (scheduled hourly in `routes/console.php`) cancels orders still `incomplete` after 24h. Delivery status: `waiting → confirmed → assigned → on_delivery → delivered` / `canceled`.
- **Virtual businesses**: `is_virtual` businesses have no physical location; pickup happens at a physical business linked through the `virtual_pickup_locations` self-referencing pivot (`Business::pickupLocations()`).
- **Product options**: `ProductOptionGroup` (owned by a business) ↔ products via pivot; `ProductOption` rows carry prices. Selected options are stored as a JSON snapshot in `cart_items.options` / `order_items.options` with the `App\Casts\SelectedOptions` cast, shape `[{group_id, group_name, selected:[{id, name, price}]}]`. Older rows were double-encoded and lack `group_id`/`name`; the cast reads both, so readers must tolerate missing keys. For display use the `OrderItem::options_for_view` accessor (`[{group_name, items:[{name, price}]}]`); don't decode options by hand.
- **Order status notifications**: `OrderObserver` dispatches `Events\OrderStatusChanged` whenever `delivery_status` is saved with a new value (any path); `Listeners\NotifyOrderStatusChange` sends the customer one in-app notification and one system chat message (from the seller in the business chat if the seller acted, otherwise from the support account) and notifies the assigned partner. Don't send status notifications by hand; use `updateQuietly()` for silent changes.
- **Notifications & chat**: in-app notifications use a custom `notifications` table via `App\Helpers\NotificationHelper::send()` (*not* Laravel's database notifications, even though `User` uses `Notifiable`). Chat is `Chat`/`Message` with Livewire components (`app/Livewire`). Use `ChatService::between()` / `withSupport()` to find conversations (either user order) and `Message::unreadBy()` / `ChatService::markAsRead()` for read state. `Chat::labelFor($userId)` titles a conversation (store name for customers). Livewire properties that identify a record must be `#[Locked]` and re-authorised in every action (see `ChatBox`). The support account is `User::supportAgent()` (first superadmin); never hard-code user ids.
- **Activity feed**: controllers write `Activity` rows (per business) for seller-dashboard timelines.
- **Traffic analytics**: the global `TrackTraffic` middleware records successful GET page views by people (not admin, Livewire, API, webhooks or bots) in `terminate()`, after the response. Filament widgets aggregate `traffic_logs` with one `GROUP BY` query per chart.
- **Queued work**: Prosperity Expo invitations are `Jobs\SendProsperityExpoInvitation` (one per recipient); the `queue` container runs them.
- **Side modules**: Prosperity Expo event registration (QR ticket + PDF, admin check-in via `POST /admin/event-check-in/{qr}` from the Filament page, bulk email page), News/Events/Gallery/QnA CMS, QR links + stickers, Google Maps review scraper (`GoogleMapsScraper` runs the static `resources/scripts/google-maps-scraper.cjs` with the URL as an argument; only Google Maps URLs), and Excel/PDF/Word exports (`app/Exports`, `BusinessExportController`, `ExportController`, admin-only).

## Conventions & gotchas

- `routes/web.php` is grouped by audience (public, auth, customer, seller `dashboard.*`, partner, admin downloads). Add routes to the matching group; guests hitting `auth` routes are redirected to the `login` route. Several URLs/names are historical and referenced from views (`/partner/orders/review` is the customer's order review, `/dashboard/dashboard/...` paths) — keep them unless you update the callers.
- Authorization: seller-owned records use policies with a `manage` ability (`OrderPolicy`, `ProductPolicy`, `ProductOptionGroupPolicy`, `CategoryPolicy`, plus `TestimonialPolicy@reply`) built on `Policies\Concerns\OwnedByUsersBusiness`; call `$this->authorize('manage', $model)` (the base `Controller` has `AuthorizesRequests`). Validate submitted foreign ids against the seller's business (see `ProductRequest::ownedByBusiness()`). Request validation lives in `app/Http/Requests` for checkout, products and the business profile.
- Customer/seller login is `Auth\LoginController` (`/login`), registration `Auth\RegisterController` (`/register`), profile `ProfileController`; the old `/testimonial/login|register` URLs 301-redirect. Partner login is `Partner\AuthController`. Both logins use `Concerns\AuthenticatesByEmail` (email only — the form field is still named `username`; RateLimiter 5/min; session regenerated; remember-me opt-in). Seller routes use `idle.logout:120` (`LogoutWhenIdle`): signed out after 2 hours without a request. `TestimonialUser` is only the author of imported Google reviews (not a login account).
- Escape anything sellers or customers write. Admin rich text (news/events bodies) must go through `App\Support\RichText::clean()` before `{!! !!}`; Filament columns using `->html()` must `e()` user data.
- Slugs come from `Models\Concerns\HasStableSlug` (`Business`, `News`, `Events`): unique, generated once on create, never changed by renames.
- Status values have backed enums in `app/Enums` (`DeliveryStatus`, `PaymentStatus`, `OrdersActivation`, `ShippingType`, `RoleName`, `FulfilledBy`). They are **not** model casts yet because Blade views compare plain strings: use `->value` in PHP.
- **Two front-ends during the migration.** Pages rebuilt in phase 4 (home, directory, store page `business/show` + `business/partials/*`, login/register/profile, news, events, checkout + `components/checkout/*`, Stripe payment, order success, My Orders + `orders/partials/review-modal`, order tracking, notifications, chat + `livewire/chat-*`, business register/claim + `components/business/start-selling`, Prosperity Expo register + ticket) use `<x-layouts.public>`: Tailwind compiled by Vite with brand tokens in `tailwind.config.js` (`brand-*`, `ink`, `sand`, `saffron`, `font-display`), component classes in `resources/css/app.css` (`btn-primary`, `card`, `badge`, `input`, `rich-text`), Blade components in `resources/views/components` (`site.navbar` + `NavbarComposer`, `cart.drawer`, `business-card`, `form.input`, `order-status`, …) and Alpine (provided by Livewire; page scripts register components on `alpine:init` via `@push('scripts')`). The cart lives in `resources/js/cart.js` (`Alpine.store('cart')`). The seller dashboard and partner portal still use `layouts.app` (Bootstrap + Tailwind CDN); don't mix the two systems in one page.
- In Blade, never use Alpine's `@error=` shorthand (it is a Blade directive); write `x-on:error`. Escape literal `@context` in JSON-LD as `@@context` or build it with `json_encode`.
- Code comments and UI strings mix English and Indonesian.
