# Arsitektur — Taste of Indonesia

> Snapshot kondisi kode per **5 Desember 2026**, setelah Fase 0–6 (branch `refactor/phase-4-frontend`). Dokumen ini menggambarkan apa yang *ada*, bukan apa yang *ideal*. Untuk masalahnya lihat [KNOWN-ISSUES.md](KNOWN-ISSUES.md), untuk rencana perbaikan lihat [ROADMAP.md](ROADMAP.md).

## 1. Gambaran produk

Marketplace + direktori bisnis kuliner Indonesia di Australia:

- **Direktori**: daftar toko/restoran, filter per tipe/kategori/kota, peta (Google Maps), halaman detail bisnis dengan menu, galeri, dan testimoni.
- **Marketplace**: customer bisa memesan dari bisnis yang sudah di-*approve* untuk jualan. Ada keranjang, opsi produk (add-on), checkout dengan Stripe (AUD), serta delivery atau pickup.
- **Seller dashboard**: pemilik bisnis mengelola profil, produk, opsi, kategori, order (accept/reject, antar sendiri atau minta kurir), ongkir, payout + rekening bank, dan membalas testimoni.
- **Partner portal**: kurir melihat order yang di-*assign* ke mereka dan meng-update status `on_delivery`/`delivered`.
- **Admin (Filament)**: CRUD semua data, approval bisnis/klaim, assign kurir, refund, pencatatan payout ke toko, laporan revenue, CMS (news, events, gallery, QnA), modul event *Prosperity Expo*, scraper Google Maps, import data JSON.

## 2. Tech stack

| Layer | Teknologi |
|---|---|
| Backend | PHP 8.4 (Sail runtime), Laravel 12.75, Filament 3.3 (Livewire 3) |
| DB | MySQL 8 (dump asli dari MySQL 8.4) |
| Payment | Stripe PHP SDK 17 di balik interface `PaymentGateway` (PaymentIntent manual capture + webhook) + Stripe.js di Blade |
| Auth | Session guard bawaan + role custom, Google OAuth via Socialite, reset password lewat broker Laravel |
| Dokumen | DomPDF (invoice, tiket, export), PhpWord, Maatwebsite Excel |
| Email & queue | Mailable markdown (queue `database`, `afterCommit`), Mailpit di lokal, SMTP cPanel di production |
| Lain-lain | simple-qrcode, intervention/image, spatie/image, Puppeteer (Node) untuk scraper |
| Frontend | Blade + komponen, Tailwind 3 via Vite (design system di `tailwind.config.js` + `resources/css/app.css`), Alpine (dari Livewire), Font Awesome dari npm. Dua layout: `<x-layouts.public>` dan `<x-layouts.dashboard>` (seller + kurir). Bootstrap/jQuery/Tailwind CDN sudah dihapus (Fase 4) |
| Dev env | Laravel Sail (Docker): web `:8081`, MySQL `:3308`, Vite `:5174`, Mailpit `:8026`, container `queue` + `scheduler` |
| Production | Shared hosting cPanel: satu cron `schedule:run` yang juga mengosongkan queue (`QUEUE_WORKER_VIA_SCHEDULER`), lihat [DEPLOY-CPANEL.md](DEPLOY-CPANEL.md) |

## 3. Peta direktori (yang penting saja)

```
app/
  Actions/Orders/            PlaceOrder, ConfirmOrderPayment, ApproveOrder, RejectOrder, RefundOrder,
                             MarkOrderPaymentCanceled, StoreInvoice
  Events/, Listeners/        OrderPlaced → NotifyNewOrder; OrderStatusChanged → NotifyOrderStatusChange,
                             RefundCanceledOrder
  Mail/                      Orders/* (OrderMail: queued, afterCommit), PayoutSent, ProsperityExpoMail
  Jobs/                      SendProsperityExpoInvitation
  Console/Commands/          orders:expire-unpaid, orders:expire-unaccepted, invoices:make-private,
                             users:make-admin, demo:reset, traffic:clear
  Http/Requests/             CheckoutRequest, ProductRequest, UpdateBusinessRequest (validasi pendek tetap inline)
  Enums/                     DeliveryStatus, PaymentStatus, PayoutStatus, OrdersActivation, ShippingType,
                             FulfilledBy, RoleName
  Support/                   OrderStatusFlow, SellerBalance, SellerOnboarding, RichText
  Http/Controllers/          34 controller (tipis: logika di Actions/Services)
    Dashboard/               TestimonialController (dipakai seller DAN customer)
    Partner/                 AuthController, OrderController
    Api/                     EventCheckInController, ReviewScrapperController
    Auth/GoogleController    Login Google
  Http/Middleware/           CheckRole, LogoutWhenIdle (seller, 2 jam), TrackTraffic (global)
  Policies/                  Order/Product/ProductOptionGroup/Category/TestimonialPolicy
  Filament/
    Resources/               21 resource admin (BusinessResource ±1.2k baris)
    Pages/                   BulkEmailSender, EventCheckIn, ImportBusinessSeeder, ImportTestimonialSeeder
    Widgets/                 7 chart/statistik dashboard admin
  Models/                    38 model Eloquent
  Services/                  Cart/CartPricingService, Checkout/{ShippingCalculator, DistanceMatrix, OrderPricing},
                             Payments/PaymentGateway (+Stripe), ChatService, GoogleMapsScraper
  Exports/                   7 export Excel (Maatwebsite)
  Livewire/                  ChatBox, ChatSidebar
  Observers/                 BusinessObserver (role seller), OrderObserver (event status), PayoutObserver (email payout)
  Helpers/NotificationHelper Notifikasi in-app (autoload "files" di composer.json)
routes/web.php               dikelompokkan per peran (public, auth, customer, seller, partner, admin)
routes/api.php               nearby-businesses
routes/console.php           jadwal: expire-unpaid (jam), expire-unaccepted (15 menit), prune harian, queue (cPanel), demo:reset
resources/views/             Blade; components/layouts/{public,dashboard}, components/* (UI kecil)
resources/css, resources/js  design system + Alpine store cart (dibangun Vite)
public/assets/               gambar statis (WebP), logo, suara notifikasi (4,8 MB)
deploy/cpanel/               build-release.sh + contoh .env production
database/seeders/            RoleSeeder, DatabaseSeeder (akun lokal), DemoSeeder (+ Demo/PlaceholderImage)
```

## 4. Model peran & permukaan aplikasi

Semua user ada di satu tabel `users`, dan peran disimpan di `roles` + `role_user` (many-to-many). Ada 6 role: `customer`, `seller`, `partner` (kurir), `superadmin`, `admin`, `courier`. `admin` setara `superadmin` untuk panel; `courier` ada di DB lama tapi tidak dipakai (kurir = `partner`).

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
| Seller `/dashboard` | `auth`, `check.role:seller`, `idle.logout:120` | Keluar otomatis setelah 2 jam tanpa request |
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
```

- Satu persetujuan: begitu terverifikasi (approve, klaim disetujui, atau dibuat admin langsung terverifikasi), `BusinessObserver` memberi role `seller` dan `orders_status = approved`, kecuali admin sedang menghentikan penjualan (`rejected`). Role dicabut saat kepemilikan dicabut, pindah pemilik, atau bisnis dihapus.
- `Support\SellerOnboarding` menampilkan checklist di dashboard (profil, menu, pengiriman, jam buka, rekening bank). "Bisa order online" didefinisikan sekali di `Business::takes_online_orders`.
- Slug stabil (`HasStableSlug`): dibuat sekali saat create, unik, tidak berubah saat rename.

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
    L->>L: ConfirmOrderPayment (sekali saja, row lock): payment=pending, hapus cart bisnis ini, invoice PDF, event OrderPlaced
    L-->>SL: notifikasi + email "order baru, accept sebelum …"
    SL->>L: accept (dashboard seller / Filament)
    L->>L: ApproveOrder: lock produk, cek stok
    L->>S: capture
    L->>L: stock -= qty, payment=paid, order=confirmed, chat+notif+email ke customer
    Note over SL,L: reject → RejectOrder: cancel authorisation, payment=failed, order=canceled
    Note over L: orders:expire-unaccepted (15 menit): waiting > 12 jam → reject otomatis
    Note over L: orders:expire-unpaid (tiap jam): order incomplete > 24 jam → cancel
    Note over L,S: dibatalkan setelah capture → RefundCanceledOrder → RefundOrder (refund penuh)
```

Komponen harga order:

```
subtotal      = Σ cart_items.total_price  (unit_price × qty + harga opsi × qty)
delivery_fee  = 0 (pickup) | flat | per_km | flat + per_km  (aturan per bisnis)
shipping_cost = price_per_kg × max(berat aktual, berat volumetrik = cm³/6000)
order_fee     = config('marketplace.order_fee'), default 1 (pendapatan platform)
total_price   = subtotal + tax(0) + delivery_fee + shipping_cost + order_fee
gross_price   = (total_price + 0.30) / (1 − 0.036×1.1)   ← yang ditagih ke customer (OrderPricing, integer cents)
sellerPayout  = total_price − order_fee − Σ refunds       ← Order::sellerPayout()
```

Status order: `delivery_status` = `waiting → confirmed → assigned → on_delivery → delivered` atau `canceled`. Status pembayaran: `payments.status` = `incomplete → pending → paid` atau `failed`. Saat accept delivery, seller memilih `fulfilled_by` = `seller` (antar sendiri) atau `courier`; untuk kurir, admin meng-*assign* partner (`orders.partner_id`) → `assigned`, lalu kurir meng-update dari portal. Siapa boleh mengubah ke status apa ada di `Support\OrderStatusFlow`. Setiap perubahan status (`OrderObserver` → `OrderStatusChanged`) mengirim satu pesan chat sistem + notifikasi + email.

Jarak delivery: `DistanceMatrix` (Google Distance Matrix, HTTP client dengan timeout, cache per pasangan koordinat). Tanpa key Maps, jarak diestimasi (garis lurus × 1,3) dan checkout meminta suburb, bukan pin peta.

### 5.2a Refund & payout

- **Refund**: satu baris `refunds` per refund (jumlah, id refund Stripe, siapa). `payments.status` tetap `paid`. `RefundOrder` mengunci order, memanggil Stripe dengan idempotency key, mencatat Activity, dan mengirim notifikasi + email ke customer. Dipicu oleh admin (aksi *Refund* di `OrderResource`, penuh/sebagian), otomatis oleh `RefundCanceledOrder` saat order yang sudah di-capture dibatalkan, atau disinkronkan dari webhook `charge.refunded` (refund dari dashboard Stripe).
- **Payout**: transfer bank manual. `Support\SellerBalance` menghitung earned (order `paid`/`delivered`), upcoming (sedang berjalan), paid out, dan owed. Admin mencatat payout di `PayoutResource` (widget *Stores owed*, status `Scheduled` → `Sent`); `PayoutObserver` memberi tahu seller. Rekening bank (`businesses.payout_*`) dienkripsi dengan `APP_KEY`.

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

Untuk ditampilkan, pakai accessor `OrderItem::options_for_view` (`[{group_name, items:[{name, price}]}]`); jangan decode manual.

### 5.5 Notifikasi, chat, aktivitas

- **Notifikasi**: tabel custom `notifications` (`user_id, title, message, url, image, is_read`) yang ditulis lewat `NotificationHelper::send()`. Ini bukan Laravel Notifications.
- **Email**: order baru (seller), order diterima + invoice (customer), perubahan status, refund, tugas antar (kurir), payout terkirim (seller), reset password. Semua lewat queue.
- **Chat**: `chats` (user_one, user_two, business) + `messages`, dengan UI Livewire (`ChatBox`, `ChatSidebar`) dan halaman `/chat/{customer|seller|partner}`. Setiap perubahan status order (jalur mana pun) memicu event `OrderStatusChanged`; listener `NotifyOrderStatusChange` mengirim satu notifikasi + satu pesan chat (dari seller bila seller yang mengubah, selain itu dari akun support = superadmin pertama, `User::supportAgent()`).
- **Activity**: log per bisnis (produk ditambah, order masuk, testimoni) untuk timeline di dashboard seller.

### 5.6 Analitik trafik

Middleware global `TrackTraffic` mencatat 1 baris `traffic_logs` (IP, URL, user agent) untuk setiap **page view asli**: GET yang sukses, bukan AJAX/JSON, bukan admin, Livewire, API, webhook, atau bot. Penyimpanan dilakukan di `terminate()`, setelah respons terkirim. Data lama (±51 ribu baris, termasuk request admin & Livewire) tetap ada. Widget `TrafficChart` dan `UserActivityChart` (bubble chart hari × jam) masing-masing memakai satu query `GROUP BY`. Log lebih dari 1 tahun dihapus otomatis (`model:prune` harian); pembersihan manual: `php artisan traffic:clear`.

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
| Google Distance Matrix | `Services\Checkout\DistanceMatrix` (HTTP client, timeout, cache; estimasi kalau key kosong) | `config('services.google_maps.key')` |
| Google Maps JS | `checkout.blade.php` (pin alamat) | `config('services.google_maps.key')` |
| Google OAuth | `Auth/GoogleController` | `GOOGLE_CLIENT_ID/SECRET/REDIRECT_URI` |
| Email | `Mail/Orders/*`, `PayoutSent`, reset password, `BulkEmailSender`, `ProsperityExpoMail` | `MAIL_*` (SMTP; Mailpit di lokal) |

## 7. Kondisi testing & tooling

- **262 test / 1.158 assertion** (security, payments, refund, payout, alur order, email, dashboard, `SmokeTest` yang membuka semua halaman). Stripe di-fake lewat `Tests\Fakes\FakePaymentGateway`; `phpunit.xml` memaksa key Stripe/Maps kosong.
- Integrasi asli diuji manual (5 Des 2026, Stripe test mode + Google Maps): otorisasi kartu 4242 lewat Payment Element, accept → capture, refund sebagian, auto-refund saat dibatalkan, reject → otorisasi dibatalkan, webhook `charge.refunded` bertanda tangan (idempoten, tanda tangan salah → 400), Distance Matrix.
- CI GitHub Actions: Pint (`pint.json`), Larastan level 5 dengan baseline (64 error lama), PHPUnit di MySQL.
- Factory untuk model marketplace. `DatabaseSeeder` = role + akun `admin@example.com` / `password`; `DemoSeeder` = data demo lengkap.
