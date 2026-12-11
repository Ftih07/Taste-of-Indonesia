# Case study: making a legacy marketplace safe to run

Taste of Indonesia lists Indonesian restaurants and grocery shops in Australia and lets customers order from them online. The first version ran in production for about two years. It was built quickly, had no tests, and I inherited it as-is. This is what I found, what I changed and how it turned out.

## Starting point

I reviewed every route, controller, model and Filament resource, and confirmed each finding with a request or a test before calling it a bug. The full list, with file references, is in [KNOWN-ISSUES.md](KNOWN-ISSUES.md) (in Indonesian). The worst findings:

| Problem | Impact |
|---|---|
| Export endpoints (all orders, payouts, revenue, **every private chat**) had no authentication | Anyone with the URL could download customer data. `curl /export/orders` returned a valid spreadsheet. |
| Cart prices were read from the browser | A customer could pay A$0.01 for any order. |
| The order success page marked an order paid without asking Stripe | Opening `/order/success/{id}` without paying sent the order to the store. |
| A seller could approve or reject another store's orders, and delete its option groups | Any seller could capture or cancel another store's payments. |
| Foreign keys cascaded everywhere | Deleting a category or a QR link could delete businesses, orders and payout records. |
| Laravel 11 (end of life) with about 140 security advisories in dependencies | |
| No tests and no CI. Logic lived in 500-line controllers; option decoding was copied seven times; user id `2` was hard-coded as the support account. | Every change was a gamble. |

There were also bugs nobody had noticed:
- The delivery fee shown at checkout differed from the one charged.
- Stock could oversell.
- Business slugs changed on every rename, which broke printed QR codes.
- Opening hours were compared in UTC, so Melbourne stores looked closed at lunchtime.
- The admin heatmap ran 168 queries and never rendered.
- Sellers were never told a new order was waiting, even though orders expire if not accepted.

## Approach

I worked in phases and kept the app running on a copy of the production data throughout. Each phase was a separate branch:

0. **Foundation.** Upgraded to Laravel 12, then added Pint, Larastan (level 5 with a baseline), and CI with feature tests against MySQL.
1. **Security first.** Locked down exports, priced carts on the server, verified payments with Stripe plus a webhook, added policies for seller-owned records, rate-limited email-only login, escaped user content, and made the scraper accept only a validated URL.
2. **Data correctness.** Safe foreign keys and soft deletes, price snapshots on order items, money in integer cents, one shipping calculator for preview and charge, stable slugs, and stock locked and decremented in the same transaction as the card capture.
3. **Architecture.** Actions for each state change (`PlaceOrder`, `ConfirmOrderPayment`, `ApproveOrder`, `RejectOrder`, `RefundOrder`), form requests, and events and listeners for notifications. Mail and bulk email moved to a queue.
4. **Flows and frontend.** Reworked the flows around what the owners actually do: one admin approval to start selling, the store chooses its own delivery or a courier, reviews only from buyers. Then rebuilt every page on one Tailwind design system, replacing Bootstrap, a Tailwind CDN build, jQuery and three icon sets.
5. **Production readiness.** Added password reset, transactional email, auto-cancel of orders the store never accepts, private invoices, refunds, seller payouts, legal pages, and a deploy path for cPanel shared hosting.
6. **Packaging.** A demo marketplace seeder that works without API keys (ten stores, three months of orders, reviews and traffic, with credited Creative Commons photos), this write-up and the README.

Bug fixes came with regression tests.

## Decisions worth explaining

- **Authorise at checkout, capture on accept.** Stores sometimes run out of items. Capturing only when the store accepts means a rejected order costs the customer nothing. The cost is that authorisations expire, so orders the store hasn't accepted within 12 hours are cancelled automatically and the hold released.
- **Order created before payment, confirmed once.** The order row exists before payment so the webhook and the redirect have something to update. `ConfirmOrderPayment` locks the row and runs once, whichever of the two arrives first.
- **One place decides who can change an order's status.** `OrderStatusFlow` lists which statuses the seller, the admin and the courier may set. An earlier validation, `Rule::enum()->only([])`, silently allowed every value when the list was empty. That is exactly the kind of bug a central rule plus a test prevents.
- **Refunds as rows, not a payment status.** A partial refund is common (one item missing). Each refund is its own record with the Stripe refund id. That keeps webhook sync idempotent and lets the seller's payout subtract exactly what was refunded.
- **Manual payouts, done properly.** Stripe Connect would mean onboarding every store with Stripe. Instead, the admin sees what each store is owed (accepted orders minus fees and refunds, minus what was already paid), records the bank transfer, and the store gets an email. Bank details are encrypted at rest and masked everywhere.
- **Shared hosting as the target.** The owners have a cPanel plan: no Docker, no long-running workers. The scheduler, triggered by one cron entry, also drains the mail queue every minute. The release is a prebuilt zip, so the server needs neither Node nor Composer.

## Results

| | Before | After |
|---|---|---|
| Feature tests | 0 | **262** (1,158 assertions), run in CI on MySQL, plus a manual end-to-end run against Stripe test mode and Google Maps |
| Larastan level 5 errors (baseline) | 235 | **64**, with no new errors allowed |
| Known security issues | 10, three of them critical | 0 open |
| Dependency advisories | ~140 PHP, 31 npm | 0 (`composer audit`, `npm audit`) |
| Admin dashboard heatmap | 168 queries (and it never rendered) | 1 `GROUP BY` query |
| Front-end libraries | Bootstrap, Tailwind CDN, jQuery, GSAP, Swiper, Fancybox, MixItUp, ionicons 5 and 7, three Google Fonts variants | Tailwind, Alpine and Font Awesome, built with Vite; fonts self-hosted |
| Images and assets | Hero 1.7 MB; 81 unused files (9.8 MB) | Hero 120 KB WebP; unused files removed |
| Invoice PDF | 1.6 MB, public URL | 44 KB (font subset), private and authorised |

Along the way I also added things the business needed to run for real:
- Emails at every order step.
- Automatic refunds when an accepted order is cancelled.
- A seller balance and payout history.
- Terms, privacy and refund pages written against Australian law, still to be checked by a lawyer.
- An onboarding checklist for new stores.

## What I'd do next

- Stripe Connect once there are enough stores to justify onboarding them, which would make payouts automatic.
- Move in-app notifications to Laravel's database notifications. The custom table works, but it duplicates framework features.
- Error monitoring (Sentry or Flare) and uptime checks in production.
- Browser tests for checkout. The flow is covered by feature tests against a fake gateway, but not the Stripe Payment Element itself.
