# Arsitektur — Taste of Indonesia

> Snapshot kondisi kode per **4 Desember 2026**, setelah Fase 0–3 (branch terakhir `refactor/phase-3-architecture`). Dokumen ini menggambarkan apa yang *ada*, bukan apa yang *ideal*. Untuk masalahnya lihat [KNOWN-ISSUES.md](KNOWN-ISSUES.md), untuk rencana perbaikan lihat [ROADMAP.md](ROADMAP.md).

## 1. Gambaran produk

Marketplace + direktori bisnis kuliner Indonesia di Australia:

- **Direktori**: daftar toko/restoran, filter per tipe/kategori/kota, peta (Google Maps), halaman detail bisnis dengan menu, galeri, dan testimoni.
- **Marketplace**: customer bisa memesan dari bisnis yang sudah di-*approve* untuk jualan. Ada keranjang, opsi produk (add-on), checkout dengan Stripe (AUD), serta delivery atau pickup.
- **Seller dashboard**: pemilik bisnis mengelola profil, produk, opsi, kategori, order, ongkir, dan membalas testimoni.
- **Partner portal**: kurir/partner melihat order yang di-*assign* ke mereka.
- **Admin (Filament)**: CRUD semua data, approval bisnis/klaim/aktivasi order, laporan revenue & payout, CMS (news, events, gallery, QnA), modul event *Prosperity Expo*, scraper Google Maps, import data JSON.

## 2. Tech stack

| Layer | Teknologi |
|---|---|
| Backend | PHP 8.4 (Sail runtime), Laravel 12.75, Filament 3.3 (Livewire 3) |
| DB | MySQL 8 (dump asli dari MySQL 8.4) |
| Payment | Stripe PHP SDK 17 di balik interface `PaymentGateway` (PaymentIntent manual capture + webhook) + Stripe.js di Blade |
| Auth | Session guard bawaan + role custom, Google OAuth via Socialite, Sanctum (terpasang, praktis tidak dipakai) |
| Dokumen | DomPDF (invoice, tiket, export), Snappy/wkhtmltopdf (terpasang, path default Windows), PhpWord, Maatwebsite Excel |
| Lain-lain | simple-qrcode, intervention/image, spatie/image, Puppeteer (Node) untuk scraper |
| Frontend | Blade + komponen, Tailwind 3 via Vite (design system di `tailwind.config.js` + `resources/css/app.css`), Alpine (dari Livewire), Font Awesome dari npm. Dua layout: `<x-layouts.public>` dan `<x-layouts.dashboard>` (seller + kurir). Bootstrap/jQuery/Tailwind CDN sudah dihapus (Fase 4) |
| Dev env | Laravel Sail (Docker): web `:8080`, MySQL `:3307`, Vite `:5174` |

## 3. Peta direktori (yang penting saja)

```
app/
  Actions/Orders/            PlaceOrder, ConfirmOrderPayment, ApproveOrder, RejectOrder, MarkOrderPaymentCanceled
  Events/, Listeners/        OrderStatusChanged → NotifyOrderStatusChange
  Jobs/                      SendProsperityExpoInvitation
  Http/Requests/             CheckoutRequest, ProductRequest, UpdateBusinessRequest
  Enums/                     DeliveryStatus, PaymentStatus, OrdersActivation, ShippingType, RoleName
  Http/Controllers/          ~28 controller, sebagian besar logika masih di controller (belum ada FormRequest)
    Dashboard/               TestimonialController (dipakai seller DAN customer)
    Partner/                 AuthController, OrderController
    Api/                     EventCheckInController, ReviewScrapperController
    Auth/GoogleController    Login Google
  Http/Middleware/           CheckRole, TokenExpired, TrackTraffic (global)
  Policies/                  Order/Product/ProductOptionGroup/Category/TestimonialPolicy
  Filament/
    Resources/               21 resource admin (BusinessResource ±1.2k baris)
    Pages/                   BulkEmailSender, EventCheckIn, ImportBusinessSeeder, ImportTestimonialSeeder
    Widgets/                 7 chart/statistik dashboard admin
  Models/                    36 model Eloquent
  Services/                  Cart/CartPricingService, Payments/PaymentGateway (+Stripe), ChatService, GoogleMapsScraper
  Exports/                   7 export Excel (Maatwebsite)
  Livewire/                  ChatBox, ChatSidebar
  Observers/BusinessObserver Sinkron role seller saat verifikasi/cabut kepemilikan
  Helpers/NotificationHelper Notifikasi in-app (autoload "files" di composer.json)
routes/web.php               dikelompokkan per peran (public, auth, customer, seller, partner, admin)
routes/api.php               nearby-businesses
routes/console.php           jadwal orders:expire-unpaid (tiap jam)
resources/views/             Blade; components/layouts/{public,dashboard}, components/* (UI kecil)
resources/css, resources/js  design system + Alpine store cart (dibangun Vite)
public/assets/               gambar statis, logo, suara notifikasi (5 MB)
```

## 4. Model peran & permukaan aplikasi

Semua user ada di satu tabel `users`, dan peran disimpan di `roles` + `role_user` (many-to-many). Ada 6 role: `customer`, `seller`, `partner`, `superadmin`, `admin`, `courier`. Dua role terakhir ada di DB tapi tidak dipakai.

```mermaid
flowchart LR
    G[Guest] -->|/register, /login| C[customer]
    G -->|Google OAuth| C
    C -->|register bisnis / klaim bisnis| P{Admin approve}
    P -->|role seller ditambahkan| S[seller]
    C -->|admin ubah role di UserResource| PT[partner]
    A[role superadmin/admin] -->|canAccessPanel| F[/admin Filament/]
    S --> SD[/dashboard/*/]
    PT --> PP[/partner/*/]
```

| Permukaan | Guard / middleware | Catatan |
|---|---|---|
| Situs publik | — | Home, direktori, detail bisnis & menu, news, events, Prosperity Expo |
| Customer | `auth`, `check.role:customer` | Cart, checkout, orders, testimoni, chat, notifikasi |
| Seller `/dashboard` | `auth`, `token.expired`, `check.role:seller` | Sebagian route seller **tidak** memakai `token.expired` (testimonial) |
| Partner `/partner` | `auth`, `check.role:partner` | Login terpisah `/partner/login` |
| Admin `/admin` | Filament `Authenticate` + `User::canAccessPanel()` | Role `superadmin`/`admin` (`User::isAdmin()`, gate `access-admin` untuk route download) |

`CheckRole` (`check.role:a,b`) lolos jika user punya **salah satu** role tersebut; kalau gagal, user di-redirect ke home. Guest yang membuka route ber-`auth` di-redirect ke `/login`. Kepemilikan data seller dicek lewat policy (`$this->authorize('manage', $model)`).

## 5. Alur utama

### 5.1 Siklus hidup bisnis

```mermaid
stateDiagram-v2
    [*] --> Unverified: customer submit /register-business
    [*] --> Unowned: diimport admin (JSON) / dibuat admin
    Unowned --> ClaimPending: customer /claim-business
    ClaimPending --> Verified: admin approve klaim
    Unverified --> Verified: admin approve (BusinessApprovalResource)
    Verified --> Unowned: admin "Cabut Kepemilikan"
    state Verified {
        not_requested --> pending: seller request aktivasi order
        pending --> approved: admin approve
        pending --> rejected: admin reject
    }
```

- Status verifikasi (`is_verified`) dan status jualan (`orders_status`) **terpisah**. Hanya bisnis `orders_status = approved` yang bisa toggle produk dijual.
- `BusinessObserver` menambahkan role `seller` saat `is_verified` berubah jadi true, dan mencabutnya saat `user_id` di-null-kan atau bisnis dihapus.
- Slug bisnis = `str_slug(name + uniqid())` dan **berubah setiap kali nama diganti**.

### 5.2 Cart → Checkout → Order (inti marketplace)

```mermaid
sequenceDiagram
    autonumber
    participant U as Customer (browser)
    participant L as Laravel
    participant G as Google Distance Matrix
    participant S as Stripe
    participant SL as Seller / Admin

    U->>L: POST /cart/add (product_id, qty, option ids)
    Note over L: CartPricingService: harga dari DB
    U->>L: GET /checkout/{business} (cart di-reprice)
    U->>L: POST /shipping/calculate (lat/lng)
    L->>G: jarak bisnis → alamat
    U->>L: POST /checkout/process
    L->>L: reprice cart, hitung ongkir & fee
    L->>S: PaymentGateway::authorize (manual capture, AUD)
    L->>L: Payment(incomplete) + Order(waiting) + OrderItems
    L-->>U: halaman bayar (client_secret)
    U->>S: confirmPayment (Stripe.js)
    par Redirect
        S-->>U: redirect /order/success/{order}
        U->>L: GET /order/success/{order}
    and Webhook
        S->>L: POST /stripe/webhook (amount_capturable_updated)
    end
    L->>S: status PaymentIntent == requires_capture?
    L->>L: ConfirmOrderPayment (sekali saja): payment=pending, Activity, hapus cart bisnis ini, invoice PDF
    SL->>L: approve (dashboard seller / Filament)
    L->>L: ApproveOrder: lock produk, cek stok
    L->>S: capture
    L->>L: stock -= qty, payment=paid, order=confirmed, chat+notif ke customer
    Note over SL,L: reject → RejectOrder: cancel authorisation, payment=failed, order=canceled
    Note over L: orders:expire-unpaid (tiap jam): order incomplete > 24 jam → cancel
```

Komponen harga order:

```
subtotal      = Σ cart_items.total_price  (unit_price × qty + harga opsi × qty)
delivery_fee  = 0 (pickup) | flat | per_km | flat + per_km  (aturan per bisnis)
shipping_cost = price_per_kg × max(berat aktual, berat volumetrik = cm³/6000)
order_fee     = 1 (hard-coded, pendapatan platform)
total_price   = subtotal + tax(0) + delivery_fee + shipping_cost + order_fee
gross_price   = (total_price + 0.30) / (1 − 0.036×1.1)   ← yang ditagih ke customer
net seller    = total_price − order_fee
```

Status order: `delivery_status` = `waiting → confirmed → assigned → on_delivery → delivered` atau `canceled`. Status pembayaran: `payments.status` = `incomplete → pending → paid` atau `failed`. Admin meng-*assign* partner (`orders.partner_id`) lewat Filament, dan setiap perubahan status mengirim pesan chat sistem + notifikasi.

### 5.3 Bisnis virtual & pickup

Bisnis `is_virtual = 1` tidak punya lokasi fisik. Delivery-nya flat rate, sedangkan pickup dilakukan di bisnis fisik yang ditautkan lewat pivot `virtual_pickup_locations` (`Business::pickupLocations()`).

### 5.4 Opsi produk

```
Business ─┬─< ProductOptionGroup ─< ProductOption (name, price)
          └─< Product >─< (pivot product_option_group_product) >─ ProductOptionGroup
```

Opsi yang dipilih disimpan sebagai JSON snapshot di `cart_items.options` / `order_items.options` (cast `App\Casts\SelectedOptions`). Format baru, dibuat server dari DB:

```json
[{"group_id": 3, "group_name": "Level Pedas", "selected": [{"id": 12, "name": "Extra pedas", "price": 0.5}]}]
```

Data lama tersimpan double-encoded dan hanya berisi `group_name` + `selected[{id, price}]`; cast-nya bisa membaca kedua format.

Untuk ditampilkan, JSON ini di-*decode* lalu tiap `id` di-lookup ulang ke `product_options`. Logikanya disalin-tempel di 5 tempat: `CheckoutController@success`, `OrderDashboardController@show`, `OrderTrackingController@tracking`, `Partner\OrderController`, dan `OrderResource`.

### 5.5 Notifikasi, chat, aktivitas

- **Notifikasi**: tabel custom `notifications` (`user_id, title, message, url, image, is_read`) yang ditulis lewat `NotificationHelper::send()`. Ini bukan Laravel Notifications.
- **Chat**: `chats` (user_one, user_two, business) + `messages`, dengan UI Livewire (`ChatBox`, `ChatSidebar`) dan halaman `/chat/{customer|seller|partner}`. Setiap perubahan status order (jalur mana pun) memicu event `OrderStatusChanged`; listener `NotifyOrderStatusChange` mengirim satu notifikasi + satu pesan chat (dari seller bila seller yang mengubah, selain itu dari akun support = superadmin pertama, `User::supportAgent()`).
- **Activity**: log per bisnis (produk ditambah, order masuk, testimoni) untuk timeline di dashboard seller.

### 5.6 Analitik trafik

Middleware global `TrackTraffic` mencatat 1 baris `traffic_logs` (IP, URL, user agent) untuk setiap **page view asli**: GET yang sukses, bukan AJAX/JSON, bukan admin, Livewire, API, webhook, atau bot. Penyimpanan dilakukan di `terminate()`, setelah respons terkirim. Data lama (±51 ribu baris, termasuk request admin & Livewire) tetap ada. Widget `TrafficChart` dan `UserActivityChart` (bubble chart hari × jam) masing-masing memakai satu query `GROUP BY`. Pembersihan manual: `php artisan traffic:clear`.

### 5.7 Modul sampingan

| Modul | Lokasi | Ringkas |
|---|---|---|
| Prosperity Expo | `ProsperityExpoRegistrationController`, `Filament/Pages/EventCheckIn`, `BulkEmailSender`, `POST /admin/event-check-in/{qr}` (admin) | Registrasi peserta → QR (UUID) + PDF tiket → scan check-in → kirim undangan massal dari CSV |
| CMS | `NewsResource`, `EventsResource`, `GalleryResource`, `QnAResource` | Konten home/news/events |
| QR & stiker | `QrLinkResource`, `StickerController` | QR link ke URL; stiker PDF per bisnis |
| Scraper | `GoogleMapsScraper`, `ReviewScrapperResource` | Menjalankan `resources/scripts/google-maps-scraper.cjs` (Puppeteer) dengan URL Google Maps sebagai argumen |
| Import | `ImportBusinessSeeder`, `ImportTestimonialSeeder` (Filament pages) | Upload JSON (hasil scraping) → insert bisnis/testimoni |
| Export | `app/Exports/*`, `BusinessExportController`, `ExportController` | Excel/PDF/Word ZIP untuk bisnis, order, revenue, payout, chat (khusus admin) |

## 6. Integrasi eksternal

| Layanan | Dipakai di | Konfigurasi |
|---|---|---|
| Stripe | `PaymentGateway`/`StripePaymentGateway`, `StripeWebhookController`, `checkout-payment.blade.php` | `config('services.stripe.*')`: `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` |
| Google Distance Matrix | `CheckoutController` (`file_get_contents`, tanpa timeout) | `config('services.google_maps.key')` |
| Google Maps JS | `home.blade.php`, `checkout.blade.php` | `config('services.google_maps.key')` |
| Google OAuth | `Auth/GoogleController` | `GOOGLE_CLIENT_ID/SECRET/REDIRECT_URI` |
| Email | `BulkEmailSender`, `ProsperityExpoMail` | `MAIL_*` / `RESEND_KEY` |

## 7. Kondisi testing & tooling

- **93 test / 284 assertion** (`tests/Feature/Security`, `tests/Feature/Payments`, `SmokeTest` yang membuka semua halaman Filament, seller, customer, dan publik). Stripe di-fake lewat `Tests\Fakes\FakePaymentGateway`.
- CI GitHub Actions: Pint (`pint.json`), Larastan level 5 dengan baseline (133 error lama), PHPUnit di MySQL.
- Factory untuk model marketplace. `DatabaseSeeder` = role + akun `admin@example.com` / `password`.
