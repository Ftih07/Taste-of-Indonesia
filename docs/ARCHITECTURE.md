# Arsitektur — Taste of Indonesia

> Snapshot kondisi kode per **4 Desember 2026** (commit terakhir: "Final TOI Development", 3 Nov 2025). Dokumen ini menggambarkan apa yang *ada*, bukan apa yang *ideal*. Untuk masalahnya lihat [KNOWN-ISSUES.md](KNOWN-ISSUES.md), untuk rencana perbaikan lihat [ROADMAP.md](ROADMAP.md).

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
| Backend | PHP 8.4 (Sail runtime), Laravel 11.31, Filament 3.2 (Livewire 3) |
| DB | MySQL 8 (dump asli dari MySQL 8.4) |
| Payment | Stripe PHP SDK 17 (PaymentIntent manual capture) + Stripe.js di Blade |
| Auth | Session guard bawaan + role custom, Google OAuth via Socialite, Sanctum (terpasang, praktis tidak dipakai) |
| Dokumen | DomPDF (invoice, tiket, export), Snappy/wkhtmltopdf (terpasang, path default Windows), PhpWord, Maatwebsite Excel |
| Lain-lain | simple-qrcode, intervention/image, spatie/image, Puppeteer (Node) untuk scraper |
| Frontend | Blade "halaman besar" + inline CSS/JS, Bootstrap, jQuery, GSAP, Swiper, Tailwind **via CDN**, ionicons. Vite terpasang tapi belum dipakai view mana pun |
| Dev env | Laravel Sail (Docker): web `:8080`, MySQL `:3307`, Vite `:5174` |

## 3. Peta direktori (yang penting saja)

```
app/
  Http/Controllers/          ~28 controller, logika bisnis langsung di controller (tidak ada FormRequest/Service layer)
    Dashboard/               TestimonialController (dipakai seller DAN customer)
    Partner/                 AuthController, OrderController
    Api/                     EventCheckInController, ReviewScrapperController
    Auth/GoogleController    Login Google
  Http/Middleware/           CheckRole, TokenExpired, LoginThrottle, TrackTraffic (global)
  Filament/
    Resources/               21 resource admin (BusinessResource ±1.2k baris)
    Pages/                   BulkEmailSender, EventCheckIn, ImportBusinessSeeder, ImportTestimonialSeeder
    Widgets/                 7 chart/statistik dashboard admin
  Models/                    36 model Eloquent
  Services/                  ChatService (static), GoogleMapsScraper (Node/Puppeteer)
  Exports/                   7 export Excel (Maatwebsite)
  Livewire/                  ChatBox, ChatSidebar
  Observers/BusinessObserver Sinkron role seller saat verifikasi/cabut kepemilikan
  Helpers/NotificationHelper Notifikasi in-app (autoload "files" di composer.json)
routes/web.php               ±330 baris, campuran grup middleware + route lepas
routes/api.php               nearby-businesses, check-in
resources/views/             62 Blade, banyak yang 500–1800 baris (CSS+JS inline)
public/assets/               JS/CSS vendor (jQuery, Bootstrap, GSAP, dll) + gambar statis (15 MB)
```

## 4. Model peran & permukaan aplikasi

Semua user ada di satu tabel `users`, dan peran disimpan di `roles` + `role_user` (many-to-many). Ada 6 role: `customer`, `seller`, `partner`, `superadmin`, `admin`, `courier`. Dua role terakhir ada di DB tapi tidak dipakai.

```mermaid
flowchart LR
    G[Guest] -->|register/login /testimonial/*| C[customer]
    G -->|Google OAuth| C
    C -->|register bisnis / klaim bisnis| P{Admin approve}
    P -->|role seller ditambahkan| S[seller]
    C -->|admin ubah role di UserResource| PT[partner]
    A[User id = 2] -->|canAccessPanel| F[/admin Filament/]
    S --> SD[/dashboard/*/]
    PT --> PP[/partner/*/]
```

| Permukaan | Guard / middleware | Catatan |
|---|---|---|
| Situs publik | — | Home, direktori, detail bisnis & menu, news, events, Prosperity Expo |
| Customer | `auth`, `check.role:customer` | Cart, checkout, orders, testimoni, chat, notifikasi |
| Seller `/dashboard` | `auth`, `token.expired`, `check.role:seller` | Sebagian route seller **tidak** memakai `token.expired` (testimonial) |
| Partner `/partner` | `auth`, `check.role:partner` | Login terpisah `/partner/login` |
| Admin `/admin` | Filament `Authenticate` + `User::canAccessPanel()` | Hanya user **id 2**, bukan berbasis role |

`CheckRole` (`check.role:a,b`) lolos jika user punya **salah satu** role tersebut. Kalau gagal, user di-redirect ke home; kalau belum login, response-nya JSON 401.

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
    participant SL as Seller

    U->>L: POST /cart/add (product_id, unit_price, options JSON)
    U->>L: GET /checkout/{business}
    U->>L: POST /shipping/calculate (lat/lng)
    L->>G: jarak bisnis → alamat
    U->>L: POST /checkout/process
    L->>G: hitung ulang jarak
    L->>S: PaymentIntent.create (capture_method=manual, AUD, gross-up fee)
    L->>L: Payment(incomplete) + Order(waiting) + OrderItems
    L-->>U: halaman bayar (client_secret)
    U->>S: confirmPayment (Stripe.js)
    S-->>U: redirect /order/success/{order}
    U->>L: GET /order/success/{order}
    L->>L: payment=pending, Activity, hapus cart, generate invoice PDF
    SL->>L: PATCH /dashboard/orders/{order}/approve
    L->>S: PaymentIntent.capture
    L->>L: stock -= qty, payment=paid, order=confirmed, chat+notif ke customer
    Note over SL,L: atau /reject → PaymentIntent.cancel, payment=failed, order=canceled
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

Opsi yang dipilih disimpan sebagai JSON snapshot di `cart_items.options` / `order_items.options`:

```json
[{"group_name": "Level Pedas", "selected": [{"id": 12, "price": 0.5}]}]
```

Untuk ditampilkan, JSON ini di-*decode* lalu tiap `id` di-lookup ulang ke `product_options`. Logikanya disalin-tempel di 5 tempat: `CheckoutController@success`, `OrderDashboardController@show`, `OrderTrackingController@tracking`, `Partner\OrderController`, dan `OrderResource`.

### 5.5 Notifikasi, chat, aktivitas

- **Notifikasi**: tabel custom `notifications` (`user_id, title, message, url, image, is_read`) yang ditulis lewat `NotificationHelper::send()`. Ini bukan Laravel Notifications.
- **Chat**: `chats` (user_one, user_two, business) + `messages`, dengan UI Livewire (`ChatBox`, `ChatSidebar`) dan halaman `/chat/{customer|seller|partner}`. `ChatService` mengirim pesan sistem saat status order berubah. Admin (id 2) jadi lawan bicara default.
- **Activity**: log per bisnis (produk ditambah, order masuk, testimoni) untuk timeline di dashboard seller.

### 5.6 Analitik trafik

Middleware global `TrackTraffic` meng-*insert* 1 baris `traffic_logs` (IP, URL, user agent) untuk **setiap** request, termasuk request Livewire/Filament dan aset yang lewat PHP. Saat ini isinya sudah 51 ribu baris. Data ini dipakai widget `TrafficChart` dan `UserActivityChart` (heatmap 7×24). Pembersihan dilakukan manual lewat `php artisan traffic:clear`.

### 5.7 Modul sampingan

| Modul | Lokasi | Ringkas |
|---|---|---|
| Prosperity Expo | `ProsperityExpoRegistrationController`, `Filament/Pages/EventCheckIn`, `BulkEmailSender`, `api/check-in/{qr}` | Registrasi peserta → QR (UUID) + PDF tiket → scan check-in → kirim undangan massal dari CSV |
| CMS | `NewsResource`, `EventsResource`, `GalleryResource`, `QnAResource` | Konten home/news/events |
| QR & stiker | `QrLinkResource`, `StickerController` | QR link ke URL; stiker PDF per bisnis |
| Scraper | `GoogleMapsScraper`, `ReviewScrapperResource` | Menulis skrip JS sementara lalu menjalankan `node` + Puppeteer |
| Import | `ImportBusinessSeeder`, `ImportTestimonialSeeder` (Filament pages) | Upload JSON (hasil scraping) → insert bisnis/testimoni |
| Export | `app/Exports/*`, `BusinessExportController`, `ExportController` | Excel/PDF/Word ZIP untuk bisnis, order, revenue, payout, chat |

## 6. Integrasi eksternal

| Layanan | Dipakai di | Konfigurasi |
|---|---|---|
| Stripe | `CheckoutController`, `OrderDashboardController`, `checkout-payment.blade.php` | `STRIPE_KEY`, `STRIPE_SECRET` (dibaca lewat `env()` langsung) |
| Google Distance Matrix | `CheckoutController` (`file_get_contents`, tanpa timeout) | `GOOGLE_MAPS_API_KEY` (`env()`) |
| Google Maps JS | `home.blade.php` (via config), `checkout.blade.php` (via `env()`) | `GOOGLE_MAPS_API_KEY` |
| Google Places | `PlacesController` (tidak punya route = dead code) | `GOOGLE_API_KEY` |
| Google OAuth | `Auth/GoogleController` | `GOOGLE_CLIENT_ID/SECRET/REDIRECT_URI` |
| Email | `BulkEmailSender`, `ProsperityExpoMail` | `MAIL_*` / `RESEND_KEY` |

## 7. Kondisi testing & tooling

- Hanya ada 2 test bawaan Laravel (`ExampleTest`). Test baru bisa jalan setelah DB `testing` di-migrate.
- Tidak ada CI, belum ada konfigurasi Pint/PHPStan, dan tidak ada factory selain `UserFactory`.
- Seeder hanya membuat role (tanpa role `partner`, tapi dengan role `hybrid` yang tidak dipakai) dan satu test user. Dari fresh install, **belum ada user yang bisa masuk admin** karena akses admin di-hardcode ke `id = 2`.
