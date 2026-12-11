# Known Issues & Weakness — Taste of Indonesia

> Hasil review seluruh kode backend (routes, middleware, 36 model, 28 controller, services, Livewire, Filament) plus scan view, skema DB, dan smoke test HTTP di lokal, per **4 Desember 2026**. Item bertanda ✅ **terverifikasi** sudah dicoba langsung (curl/test). Item lainnya dari pembacaan kode.
>
> Tingkat: 🔴 **Critical** (data bocor / uang bisa dimanipulasi) · 🟠 **High** · 🟡 **Medium** · ⚪ **Low / tech debt**

## Ringkasan

Status per 4 Desember 2026 (Fase 0–1: branch `refactor/phase-0-1-hardening`, Fase 2: `refactor/phase-2-data`, Fase 3: `refactor/phase-3-architecture`). Detail perbaikan ada di §6.

| # | Masalah | Tingkat | Status |
|---|---|---|---|
| S0 | Dependency: ±140 security advisory, Laravel 11 sudah EOL | 🔴 | ✅ Fixed: Laravel 12.75, `composer audit` bersih |
| S1 | Endpoint export (order, payout, revenue, **semua chat**, data bisnis) bisa diakses tanpa login | 🔴 ✅ | ✅ Fixed |
| S2 | Harga item cart diambil dari input browser → customer bisa bayar berapa saja | 🔴 | ✅ Fixed |
| S3 | Halaman sukses order tidak memverifikasi pembayaran ke Stripe | 🟠 | ✅ Fixed (+ webhook) |
| S4 | Seller bisa approve/reject (capture/cancel Stripe) order **bisnis lain** | 🟠 | ✅ Fixed |
| S5 | Seller bisa hapus option group / kategori milik bisnis lain | 🟠 | ✅ Fixed |
| S6 | Route tanpa middleware, guest dapat error 500 | 🟡 | ✅ Fixed |
| S7 | Autentikasi lemah | 🟡 | ✅ Fixed (kecuali `token.expired`, lihat §1) |
| S8 | XSS | 🟡 | ✅ Fixed |
| S9 | Code injection di scraper | 🟡 | ✅ Fixed |
| D1 | FK `CASCADE`: hapus 1 Type/QR link/produk bisa menghapus bisnis, order, payout | 🟠 | ✅ Fixed (Fase 2) |
| D2 | Constraint/index yang hilang, schema drift produksi vs migration | 🟡 | ✅ Fixed (Fase 2) |
| B1 | Refresh halaman sukses mengembalikan payment `paid` → `pending`, menduplikasi activity, menghapus cart yang salah | 🟠 | ✅ Fixed |
| B2 | Order yang tidak dibayar menumpuk | 🟠 | ✅ Fixed (`orders:expire-unpaid`) |
| B3 | Ongkir preview ≠ yang ditagih | 🟡 | ✅ Fixed (Fase 2) |
| B4 | Stok oversell | 🟡 | ✅ Fixed: stok dikunci & dikurangi saat approve |
| B5 | Slug berubah saat rename / bentrok unique index (500) | 🟡 | ✅ Fixed (Fase 2) |
| P1 | `TrackTraffic` insert ke DB di setiap request, dan heatmap admin menjalankan 168 query | 🟡 | ✅ Fixed (Fase 3) |
| B6 | Galeri terhapus sebelum validasi; upload galeri tanpa validasi tipe file | 🟠 | ✅ Fixed (Fase 3) |
| R1 | Kesiapan production: tidak ada lupa password, tidak ada email transaksi, order yang tidak di-accept seller menggantung (otorisasi kartu ditahan), invoice publik | 🟠 | ✅ Fixed (5 Des 2026) |

---

## 1. Keamanan

### S1 🔴 ✅ Export data tanpa autentikasi
[routes/web.php:275-319](../routes/web.php#L275-L319). Route berikut tidak berada di grup middleware mana pun:

```
GET  /export-businesses                 → semua bisnis (xlsx)
GET  /export-business-pdf/{id}          GET /businesses/export-all-pdf
GET  /export-businesses-word-zip        GET /export-businesses-pdf
GET  /export/orders                     → semua order, nama customer, nominal
GET  /export/payouts   /export/revenue  → data keuangan semua bisnis
GET  /export/messages                   → SELURUH isi chat privat customer ↔ seller ↔ admin
GET  /review-scrapper/{id}/download     POST /review-scrapper/download-multiple
```

Sudah dicoba: `curl http://localhost:8080/export/orders` tanpa login menghasilkan file Excel valid. Endpoint export-all PDF/Word juga cukup berat, jadi bisa dipakai untuk membebani server.
**Fix:** pindahkan ke grup `auth` + cek admin (atau jadikan Filament action saja). Untuk `/dashboard/export`, tambahkan middleware seller (sekarang guest dapat 500).

### S2 🔴 Manipulasi harga lewat cart
[CartController.php:60](../app/Http/Controllers/CartController.php#L60) memvalidasi `unit_price` dari request, lalu [baris 134](../app/Http/Controllers/CartController.php#L134) menghitung `total_price` dari nilai itu. Harga opsi juga dibaca dari JSON `options` kiriman browser (`selected[].price`). `CheckoutController@checkout` menjumlahkan `cart_items.total_price` apa adanya untuk nominal Stripe. Akibatnya customer bisa membuat order seharga A$0,01.
**Fix:** abaikan harga dari client. Ambil `Product::price` dan `ProductOption::price` dari DB, validasi bahwa opsi memang milik grup produk tersebut, dan cek `max_selection`/`is_required`. Hitung ulang total di server saat checkout.

### S3 🟠 Status pembayaran tidak diverifikasi
[CheckoutController.php:432](../app/Http/Controllers/CheckoutController.php#L432) (`success`) langsung menandai payment `pending` (= sudah dibayar, menunggu capture), membuat invoice, dan menghapus cart **tanpa** memanggil `PaymentIntent::retrieve()`. Customer bisa membuka `/order/success/{id}` tanpa membayar, sehingga order "masuk" ke seller. Tidak ada Stripe webhook sama sekali.
**Fix:** retrieve PaymentIntent dan pastikan `status === 'requires_capture'`. Tambahkan webhook `payment_intent.amount_capturable_updated` / `payment_intent.canceled` sebagai sumber kebenaran.

### S4 🟠 IDOR approve/reject order
[OrderDashboardController.php:190](../app/Http/Controllers/OrderDashboardController.php#L190) (`approve`) dan [:247](../app/Http/Controllers/OrderDashboardController.php#L247) (`reject`) memakai route-model binding `Order $order` tanpa cek `order->business_id === auth()->user()->business->id`. Seller mana pun bisa capture atau cancel PaymentIntent bisnis lain. Bandingkan dengan `updateStatus` yang sudah mengecek.
**Fix:** buat `OrderPolicy` dan panggil `$this->authorize('manage', $order)`.

### S5 🟠 IDOR katalog & testimoni
- [ProductDashboardController.php:262](../app/Http/Controllers/ProductDashboardController.php#L262) `destroyOptionGroup` dan [:328](../app/Http/Controllers/ProductDashboardController.php#L328) `destroyCategory`: `findOrFail($id)` lalu delete tanpa cek kepemilikan.
- `toggleSell` dan `store` tidak memastikan `option_groups[]` / `categories[]` yang di-*sync* milik bisnis sendiri.
- [Dashboard/TestimonialController.php:34](../app/Http/Controllers/Dashboard/TestimonialController.php#L34) `reply`: seller bisa membalas testimoni bisnis mana pun.
- [OrderTrackingController.php:111](../app/Http/Controllers/OrderTrackingController.php#L111) `storeReview` (route `/partner/orders/review`, [web.php:134](../routes/web.php#L134)) **tanpa middleware auth**. Customer bisa me-review order orang lain dengan `business_id` bebas; guest mendapat 500.

### S6 🟡 Route tanpa middleware yang seharusnya ada
- `DELETE /dashboard` ([web.php:46](../routes/web.php#L46)) menghapus bisnis user tanpa `auth`/role (guest → 500, user login → bisnis terhapus + cascade, lihat D1). Butuh konfirmasi dan middleware.
- `POST /profile/update` ([web.php:220](../routes/web.php#L220)) tanpa `auth`.
- `GET /api/check-in/{qr}` publik: siapa pun yang tahu UUID bisa menandai peserta hadir, dan response-nya mengembalikan data pribadi (email, kontak).
- `/order/success/{order}` berada di luar grup `auth` dan hanya mengandalkan cek `user_id` di controller (guest → 403). Sebaiknya dipindah ke grup `auth`.

### S7 🟡 Autentikasi lemah
- Password minimal 3 karakter ([TestimonialAuthController.php:24](../app/Http/Controllers/TestimonialAuthController.php#L24)).
- Login mencocokkan `email` **atau** `name` ([:54](../app/Http/Controllers/TestimonialAuthController.php#L54)), padahal `name` tidak unique, jadi bisa login ke akun yang salah. Registrasi menyimpan "username" ke kolom `email` tanpa validasi format email.
- Selalu `remember = true`. `token.expired` hanya mengecek `session('auth_token_created')`, jadi setelah session habis, cookie remember me mengembalikan login **tanpa** nilai itu dan expiry 30 menit terlewati.
- `LoginThrottle` berbasis IP, blok bertingkat sampai 1 tahun, sehingga satu IP kantor/kampus bisa terkunci. Login partner tidak memakai throttle sama sekali.
- Akses admin = `$this->id === 2` ([User.php:60](../app/Models/User.php#L60)). Role `admin`/`superadmin` di DB tidak berpengaruh.

> ✅ Diselesaikan di Fase 4: `token.expired` dihapus, diganti `LogoutWhenIdle` (seller keluar setelah 2 jam tanpa request), remember-me opsional.

### S8 🟡 XSS
- `OrderResource` kolom "Products & Options" memakai `->html()` dengan nama produk/opsi **tanpa escape** ([OrderResource.php:433](../app/Filament/Resources/OrderResource.php#L433)). Nama itu diisi seller, jadi seller bisa menyuntikkan script ke panel admin (stored XSS → session admin).
- `business/menu.blade.php:235` `data-desc="{!! $menu->desc !!}"`: deskripsi produk dari seller dirender mentah di atribut HTML.
- `{!! $event->desc !!}` / `{!! $currentNews->desc !!}`: konten admin (RichEditor). Risikonya rendah, tapi sebaiknya disanitasi (mis. `mews/purifier`).

### S9 🟡 Command/script injection di scraper
[GoogleMapsScraper.php:85](../app/Services/GoogleMapsScraper.php#L85) menyisipkan URL dari admin langsung ke string JS (`page.goto('$url')`), menulisnya ke file, lalu menjalankan `node`. URL berisi `'` bisa mengeksekusi JS/Node arbitrer di server. Hanya admin yang bisa memicunya, tapi tetap RCE. Selain itu ada `headless: 'false'` (string), screenshot ke `/tmp`, dan scraping Google Maps melanggar ToS.
**Fix:** kirim URL sebagai argumen/env ke skrip statis, validasi domain `google.com/maps`.

### S10 ⚪ Lain-lain
- `env('STRIPE_KEY')` / `env('GOOGLE_MAPS_API_KEY')` dipanggil di Blade dan controller. Tidak bocor, tapi akan jadi `null` begitu `config:cache` dipakai di produksi.
- `public/review.json` dan `public/mapsscraper.json` (hasil scraping, berisi reviewer ID Google) tersaji publik. `app/public/mapsscraper.xlsx` ikut ter-commit.
- `file_get_contents()` ke Google API tanpa timeout dan tanpa error handling HTTP.
- ~~Invoice PDF disimpan di disk `public` dan bisa dibuka siapa saja yang tahu URL-nya.~~ ✅ Fixed (5 Des 2026): invoice di disk privat `local`, disajikan lewat `orders.invoice` yang memeriksa `OrderPolicy@viewInvoice`.

---

## 2. Bug fungsional

### B1 🟠 Halaman sukses order tidak idempoten
[CheckoutController@success](../app/Http/Controllers/CheckoutController.php#L432) dijalankan ulang setiap kali halaman di-refresh atau dibuka lagi:
- `payment.status` di-set `pending`, termasuk kalau sudah `paid` setelah seller approve, jadi seller bisa mencoba approve lagi dan capture gagal.
- `Activity` "New Order Received" dibuat dobel, dan invoice PDF di-generate ulang.
- Yang dihapus adalah `Cart::where('user_id')->first()` ([:486](../app/Http/Controllers/CheckoutController.php#L486)), yaitu cart **pertama** user, belum tentu cart bisnis yang barusan di-checkout (user bisa punya 1 cart per bisnis).

### B2 🟠 Order dibuat sebelum dibayar
`checkout()` membuat `Order` + `Payment(incomplete)` sebelum customer membayar. Order yang ditinggalkan menumpuk (`incomplete/waiting`) dan PaymentIntent manual-capture tidak pernah di-cancel. Stripe otomatis membatalkan otorisasi setelah ±7 hari. Kalau seller approve setelah itu, capture gagal.
**Fix:** job terjadwal untuk expire order lama + webhook. Pertimbangkan membuat order hanya setelah `requires_capture`.

### B3 🟡 Perhitungan ongkir tidak konsisten
- `calculateShipping` mengembalikan `delivery_fee = 2` untuk pickup ([CheckoutController.php:147](../app/Http/Controllers/CheckoutController.php#L147)), sedangkan `checkout()` memakai 0. Angka yang ditampilkan ke user ≠ yang ditagih.
- Bisnis virtual + delivery: kalau lat/lng kosong, kode melempar `\Exception` generik (500) alih-alih error validasi.
- Tidak ada pengecekan `max_selection` / `is_required` opsi di server.
- Semua perhitungan uang memakai float PHP, bukan integer cents.

### B4 🟡 Stok
- Stok dicek saat add-to-cart dan checkout, tapi baru dikurangi saat seller approve, tanpa `lockForUpdate`/transaksi. Oversell sangat mungkin.
- `Product::reduceStock()` memakai `$this->items` yang tidak ada di `Product`. Fungsi ini rusak sekaligus tidak dipanggil di mana pun.
- `checkout()` mengecek `$product->stock < qty` tanpa memperhatikan `stock === null` (unlimited), padahal `CartController` memperlakukan null sebagai unlimited.

### B5 🟡 Slug berubah-ubah
- `Business`: slug di-regenerate (`name-uniqid()`) setiap kali nama diubah ([Business.php:235-241](../app/Models/Business.php#L235-L241)). URL lama, link SEO, dan QR yang sudah dicetak jadi 404.
- `News`/`Events`: slug di-regenerate di **setiap** update tanpa cek unik, jadi bisa bentrok dengan berita lain.

### B6 🟡 Lain-lain
- `/show` dan `/tokorestoran` → **500** ✅ (view `show` / `tokorestoran` sudah dihapus, route masih ada). `/` didefinisikan 3 kali di `web.php` (yang terakhir yang dipakai).
- `/dashboard/export` untuk guest → **500** ✅.
- `DashboardBusinessController@update` menghapus/mengganti galeri **sebelum** `validate()` ([baris 116 vs 123](../app/Http/Controllers/DashboardBusinessController.php#L116)). Kalau validasi gagal, galeri sudah terlanjur terhapus.
- `Business` model tidak memakai `SoftDeletes` (trait hanya di-import), padahal tabel punya `deleted_at` dan `BusinessResource` menampilkan Restore/ForceDelete. Delete = hard delete + cascade.
- `Chat::unreadCountFor()` memakai `read_at`, `unreadMessages()` memakai `is_read`, dan `ChatSidebar` memakai `is_read`. Hitungan pesan belum dibaca bisa berbeda antar halaman.
- `User::cart()` adalah `hasOne`, padahal user bisa punya banyak cart (satu per bisnis). `BusinessController@menu` jadi hanya melihat cart pertama.
- 9 order berstatus `confirmed` dengan payment masih `pending` di data produksi. Kemungkinan diubah manual via admin tanpa capture.
- `ExampleTest` gagal kalau DB `testing` belum di-migrate (tidak memakai `RefreshDatabase`).

---

## 3. Integritas data

### D1 🟠 Cascade delete yang berbahaya
Lihat [DATABASE.md §5](DATABASE.md#5-aturan-foreign-key-perlu-diperhatikan). Contoh nyata: admin menghapus Type "Restaurant" di Filament → semua bisnis restoran + produk + **order + payout** ikut terhapus permanen. Menghapus produk juga menghapus baris `order_items` di order lama.
**Fix:** ubah FK keuangan (`orders.business_id`, `order_items.product_id`, `payouts.business_id`, `businesses.type_id`, `businesses.qr_link_id`) ke `RESTRICT`/`SET NULL`, aktifkan `SoftDeletes` di `Business` dan `Product`, dan simpan snapshot nama/harga produk di `order_items`.

### D2 🟡 Constraint yang hilang
- Tidak ada UNIQUE `carts(user_id, business_id)`, sehingga `firstOrCreate` rentan race condition.
- `testimonials.publishedAtDate` bertipe varchar.
- Enum status disimpan sebagai string bebas di kode (tidak ada PHP Enum), jadi typo tidak tertangkap.

---

## 4. Performa

### P1 🟡 Traffic logging sinkron
`TrackTraffic` (middleware global) melakukan `INSERT` di setiap request, termasuk polling Livewire dan request panel admin. Tabelnya sudah 51 ribu baris / 11,8 MB tanpa index `created_at`. Widget `UserActivityChart` menjalankan **7×24 = 168 query** `COUNT` dengan `DAYOFWEEK()/HOUR()` (tidak bisa memakai index) setiap kali dashboard admin dibuka.
**Fix:** satu query `GROUP BY DAYOFWEEK, HOUR`, index `created_at`, filter request (exclude admin/livewire/bot), pertimbangkan queue atau tabel agregat harian. Alternatif: Plausible/Umami/GA.

### P2 🟡 N+1 & query boros
- `average_rating` dihitung dari koleksi `testimonials` yang di-load penuh per bisnis (home, direktori). `Business::getCompletenessStatusAttribute()` menjalankan query `products()->count()` per baris tabel admin.
- `Testimonial::getLikesCountAttribute()` menjalankan query per testimoni.
- Loop opsi (`ProductOption::find()` per opsi per item) di 5 tempat.
- `ChatSidebar` me-load **semua** pesan untuk setiap chat hanya untuk mengambil pesan terakhir dan jumlah belum dibaca.
- `/store-and-restaurant` dan `/news` tanpa pagination (`->get()` semua).
- `BusinessController@show` memuat produk dua kali (`with('products...')` + `$business->products()` lagi) dan memakai `ORDER BY RAND()`.

### P3 ⚪ Aset frontend
Halaman memuat jQuery, Bootstrap, GSAP, Swiper, Fancybox, MixItUp, Tailwind **CDN** (versi JIT runtime, tidak untuk produksi), ionicons 5 *dan* 7, serta 3 varian Google Fonts. CSS/JS inline per halaman (43 view punya `<style>`, 34 punya `<script>`) tidak ter-cache. Folder `public/assets` berisi gambar 15 MB tanpa optimasi.

---

## 5. Kualitas kode & tech debt

| Area | Kondisi |
|---|---|
| Lapisan aplikasi | Tidak ada FormRequest, Policy (kecuali Testimonial), Service/Action layer. Logika checkout, harga, dan ongkir ada di controller ±500 baris. |
| Duplikasi | Decode opsi (×5), perhitungan berat/volume (×2), query ke Distance Matrix (×2), filter order (×3), halaman navbar (`partials/navbar`, `cart/partials/navbar`, `dashboard/partials/navbar` masing-masing 500–800 baris). |
| Hard-code | User id 2 (admin, lawan chat default) di 4 file, `order_fee = 1`, tarif Stripe `3.6% × 1.1 + 0.30`, mata uang `aud`, timezone `Australia/Melbourne` tersebar, URL `https://tasteofindonesia.com.au` di `BulkEmailSender`. |
| Konsistensi | Komentar & pesan campur Indonesia/Inggris; komentar yang menjelaskan hal-hal sepele per baris di beberapa file (`bootstrap/app.php`, routes Prosperity Expo). Nama model `Events` (jamak), `QnA` → tabel `qn_a_s`, `ReviewScrapper` (typo). |
| Dead code | `PlacesController` (tanpa route), `App\Exceptions\Handler` (tidak terpasang di Laravel 11), `TestimonialUser` (auth model legacy), `Product::reduceStock()`, `BusinessScrappingResource/Pages/*` (resource class-nya sudah tidak ada), `resources/views/testing.html`, `QrLinkDownloadController::generateAndSave` (tanpa route), role `courier`/`admin`/`hybrid`, paket `barryvdh/laravel-snappy` (path wkhtmltopdf default Windows `D:\Tefa\...`), `laravel/sanctum` (hanya `/user`), `routes/api.php` mendefinisikan `/nearby-businesses` dua kali. |
| Test | 0 test bermakna. Tidak ada CI. |
| Queue | `QUEUE_CONNECTION=database`, tapi tidak ada job/worker. Email massal dikirim sinkron dalam request Filament (rawan timeout). 60 job tertinggal di tabel `jobs`. |
| Frontend | Vite & Tailwind terpasang tapi tidak dipakai. Konfigurasi Vite sebelumnya menunjuk ke 6 file CSS yang sudah dihapus (sudah diperbaiki 4 Des 2026). |
| README | Masih README default Laravel. (✅ diganti README portfolio + [CASE-STUDY.md](CASE-STUDY.md), 5 Des 2026) |

---

## 6. Riwayat perbaikan (Fase 0 & 1, 4 Des 2026)

| Commit | Isi |
|---|---|
| `chore(deps)` ×2 | Update dependency dalam constraint, lalu **upgrade ke Laravel 12** (Laravel 11 EOL, 27 advisory hanya di-patch di 12.74+). Laravel 12 menambah directive `@context` yang merusak JSON-LD di home/direktori → di-escape `@@context`. |
| `chore: CI, Larastan…` | GitHub Actions (Pint, Larastan level 5 + baseline, PHPUnit di MySQL), factory, `RefreshDatabase`, `RoleSeeder` idempoten (+ role `partner`), key Stripe/Maps lewat `config()`. |
| `fix(security): lock down data exports…` | **S1, S6.** Export di belakang gate `access-admin`; admin Filament berbasis role; guest yang membuka halaman ber-auth tadinya **error 500** (`Route [login] not defined`) → sekarang redirect ke login; route mati dihapus; check-in Expo jadi POST admin + CSRF. |
| `fix(security): price cart lines…` | **S2.** `CartPricingService`; ditemukan juga bahwa `options` di cart/order tersimpan **double-encoded** → cast `SelectedOptions` membaca kedua format. |
| `fix(security): enforce ownership…` | **S4, S5.** Policy per resource + validasi id milik bisnis sendiri; review order hanya untuk order milik sendiri yang sudah delivered. |
| `fix(payments)…` | **S3, B1, B2.** `PaymentGateway` (Stripe, di-fake di test), `ConfirmOrderPayment` idempoten, webhook Stripe, `ApproveOrder`/`RejectOrder` dipakai bersama seller & admin (sebelumnya duplikat), `orders:expire-unpaid` tiap jam. |
| `fix(security): harden… login` | **S7.** Login email saja, regenerasi session, remember-me opsional, RateLimiter, password min 8 huruf+angka. |
| `fix(security): escape…` | **S8.** Escape di tabel order Filament & modal menu (`textContent`), `RichText::clean()` untuk news/events. |
| `fix(security): … Maps scraper…` | **S9.** Skrip Node statis + argumen proses + whitelist domain. Scraper ternyata **tidak pernah bisa jalan** di Puppeteer 24 (`waitForTimeout` dihapus, log bercampur dengan JSON) → diperbaiki. Data hasil scraping (data pribadi reviewer) dihapus dari `public/`. |

Hasil: **93 test / 284 assertion**, `composer audit` bersih, baseline Larastan turun dari 235 ke 133 error.

### Fase 2 (4 Des 2026)

| Commit | Isi |
|---|---|
| `fix(data): stop deletes from cascading…` | **D1.** Soft delete untuk `Business` & `Product`; FK keuangan jadi `RESTRICT` (`businesses.qr_link_id` → `SET NULL`); snapshot `order_items.product_name`; Filament menolak hapus Type/User yang masih dipakai dengan notifikasi. Ditemukan **schema drift**: `businesses.qr_link_id` dan `qr_links.business_id` dibuat manual di produksi, tidak ada di migration → ditambahkan lewat migration yang hanya jalan bila kolomnya belum ada. |
| `fix(data): one cart per customer…` | **D2.** UNIQUE `carts(user_id, business_id)`, index untuk webhook, dashboard, chat, traffic. Rollback diuji. |
| `refactor: introduce status enums…` | Enum `DeliveryStatus`, `PaymentStatus`, `OrdersActivation`, `ShippingType`, `RoleName` dipakai di kode PHP. Jadi cast model di Fase 4 (5 Des 2026). |
| `fix(checkout): one shipping calculator…` | **B3.** `ShippingCalculator` dipakai preview & checkout (pickup A$2 vs A$0 diperbaiki), `DistanceMatrix` (HTTP client, timeout, cache), `OrderPricing` dalam sen. Ikut diperbaiki: lokasi pickup toko virtual tidak divalidasi; lokasi kosong / gagal hitung jarak → 500. |
| `fix(data): stable, unique slugs…` | **B5.** `HasStableSlug`: slug dibuat sekali, unik, tidak berubah saat rename. Slug news/events punya unique index, jadi rename ke judul yang sama atau dua event berjudul sama → 500. |
| `refactor(chat)…` | Definisi "belum dibaca" & "tandai terbaca" disatukan (sebelumnya disalin di 4 tempat); `ChatSidebar` tidak lagi memuat semua pesan. |

Hasil: **115 test / 384 assertion**, baseline Larastan 119.

Catatan: `OrderResource` (admin) masih punya bulk delete untuk order. Penghapusan itu disengaja oleh admin dan ikut menghapus `order_items`. Pertimbangkan untuk menghapus aksinya atau mengganti dengan pembatalan.

### Fase 3 (4 Des 2026)

| Commit | Isi |
|---|---|
| `chore: remove dead code…` | Hapus Sanctum, laravel-snappy, `Exceptions\Handler`, page Filament yatim, `testing.html`, guard `testimonial`. **Koreksi §5:** `TestimonialUser` (penulis review Google), `QrLinkDownloadController::generateAndSave` dan `StickerController` ternyata masih dipakai. Ikut diperbaiki: halaman menu membaca cart pertama user (bisnis mana saja). |
| `refactor(orders): one options_for_view…` | Loop decode opsi yang disalin 7× diganti accessor `OrderItem::options_for_view` (1 query batch). |
| `refactor(orders): notify status changes…` | `OrderObserver` → event `OrderStatusChanged` → listener `NotifyOrderStatusChange`: satu notifikasi + satu pesan chat untuk setiap perubahan status dari jalur mana pun (sebelumnya 6 salinan dengan teks berbeda; toggle admin mengirim **sebelum** form disimpan). User id `2` yang di-hardcode diganti `User::supportAgent()`. |
| `perf(analytics)…` | **P1.** Traffic hanya mencatat page view asli, setelah respons. Widget: satu query `GROUP BY` per chart (sebelumnya sampai 30 dan 168 query). Heatmap ternyata **tidak pernah tampil** (closure PHP sebagai warna) → dibangun ulang sebagai bubble chart. |
| `feat(queue)…` | Undangan Expo dikirim per job (sebelumnya semua dalam satu request admin). Container `queue` + `scheduler` di Docker Compose. Link undangan tidak lagi di-hardcode ke domain produksi. 60 job lama di tabel `jobs` (class `GenerateBusinessPdfJob` yang tidak pernah ada di repo) pindah ke `failed_jobs`. |
| `refactor(checkout): … PlaceOrder action` | Logika checkout ±150 baris pindah ke `Actions\Orders\PlaceOrder` + `CheckoutRequest`. |
| `fix(security): validate business uploads…` | **B6** + **upload galeri tanpa validasi** (file apa pun masuk ke disk publik) + logo pendaftaran bisnis tidak pernah tersimpan. |
| `refactor(products)…` | `ProductRequest` dipakai create & update; harga tidak boleh negatif. |
| `refactor(auth)…` | `/login`, `/register`, `/logout`, `ProfileController`; URL `/testimonial/*` lama di-redirect 301. |

Hasil: **134 test / 454 assertion**, baseline Larastan 104.

### Fase 4 (4–5 Des 2026)

| Commit | Isi |
|---|---|
| `feat(flows)…` | Onboarding satu persetujuan (klaim juga memverifikasi bisnis), `orders.fulfilled_by` + `OrderStatusFlow`, portal partner bisa update status, testimoni bebas dihapus, `LogoutWhenIdle` (2 jam idle), order tidak bisa dihapus dari admin. Ditemukan: status `assigned` berarti "Assigned to Chef", "Preparing" **dan** kurir di tiga tempat; validasi `Rule::enum()->only([])` meloloskan semua nilai (lubang otorisasi dari Fase 3, sudah ditutup). |
| `feat(frontend): Tailwind design system…` | Design system + halaman toko gabungan + cart drawer. Ditemukan & diperbaiki: jam buka dibandingkan dalam **UTC** (toko di Melbourne terlihat tutup di siang hari), bisnis tanpa jam buka dianggap **selalu tutup** sehingga tidak pernah bisa menerima order, format jam yang aneh → 500, deskripsi produk admin tampil sebagai HTML mentah. |
| `feat(frontend): server-side directory…` | Direktori dengan filter di server + pagination. `Business::takes_online_orders` jadi satu definisi "bisa order online" (kartu sebelumnya bilang "Order online" untuk toko yang belum mengatur pickup/delivery). |
| `feat(frontend): rebuild the home page…` | Home baru; widget Google Maps (butuh API key) diganti "Near me" berbasis lokasi browser; API nearby divalidasi. |
| `feat(frontend): rebuild sign in…`, `…news and event pages` | Halaman auth, profil, berita, event pada layout baru dengan JSON-LD. |
| `perf`, `chore(frontend)` | Gambar WebP; 81 aset lama dihapus. |
| `feat(frontend): port checkout…`, `…payment page`, `…order success`, `…My Orders and order tracking` | Alur pembelian di layout baru dengan desain lama. Ditemukan & diperbaiki: Grand Total di checkout tidak memuat delivery fee, service fee dan biaya kartu (pelanggan ditagih lebih dari yang tertulis); halaman sukses menjanjikan email konfirmasi yang tidak pernah dikirim dan bilang "on its way" padahal kartu baru diotorisasi; statistik My Orders hanya menghitung halaman aktif; filter pembayaran memakai nilai yang tidak pernah cocok; order pickup menampilkan langkah kurir; tombol *Call Support* tidak melakukan apa-apa; error Stripe Payment Element tidak ditampilkan. |

| `feat(frontend): rebuild notifications and chat…` | Ditemukan & diperbaiki: `ChatBox::$chatId` (properti publik Livewire) bisa diubah dari browser sehingga user bisa membaca/mengirim pesan di percakapan orang lain; pesan kosong tersimpan sebagai tipe `system` (terlihat seperti update resmi); URL notifikasi absolut dengan host lama (`127.0.0.1:8000`). |
| `style(frontend): restyle checkout…` | Halaman alur pembelian disamakan dengan design system (sebelumnya porting tampilan lama). |
| `feat(frontend): rebuild business register/claim and Prosperity Expo…` | Ditemukan & diperbaiki: pencarian di halaman klaim menyusun HTML dari nama bisnis dengan `innerHTML` (**XSS** lewat nama listing); user bisa mendaftarkan beberapa bisnis atau mengirim klaim berulang; klaim yang pernah ditolak tidak bisa diajukan lagi (status tetap `rejected`); notifikasi pendaftaran menautkan ke dashboard seller (403 bagi user yang belum disetujui); `participant_type` Expo tidak divalidasi (harga bisa diisi bebas), tanpa batas panjang dan tanpa rate limit; form Expo kehilangan isian saat validasi gagal; tiket menampilkan tanggal hari ini, bukan tanggal registrasi. CI memasang `imagick` (QR PNG). |
| `feat(frontend): rebuild the seller dashboard and courier portal…` | Layout dashboard baru untuk seller dan kurir; Bootstrap/`layouts.app` dihapus. Ditemukan & diperbaiki: profil toko **tidak pernah bisa disimpan** oleh toko yang belum disetujui (field `status_mode` tidak dirender, error tidak tampil); link navbar (Profile, Notifications, Help) dan Sign out mengarah ke `#`, portal partner tidak punya logout; tombol "Add product" menautkan route POST (405); error approve/reject order tidak pernah ditampilkan; kurir melihat payout seller tetapi tidak melihat alamat pickup; berat produk berlabel gram padahal disimpan dalam kg; grup opsi disimpan tanpa validasi dan `max_selection` kosong → 500; relasi `ProductOptionGroup::products()` memakai pivot key yang salah; membalas ulasan Google mencoba mengirim notifikasi ke user `null`; `per_page` di daftar order tanpa batas; grafik memakai satu sumbu untuk pendapatan dan jumlah order; N+1 di beberapa halaman. Preferensi "If unavailable" lama (`merchant_recommendation`) kini tampil sebagai teks (`OrderItem::unavailable_preference`). |

| `refactor: cast status enums…`, `feat(seo)…` | Enum jadi cast di `Order`, `Payment`, `Business` (data lokal dicek dulu: tidak ada nilai di luar enum). Ditemukan & diperbaiki: badge status di tabel admin **tidak pernah berwarna** (`DeliveryStatus::colors()` berformat `nilai => warna`, `BadgeColumn` butuh `warna => nilai`); widget *User Activity Heatmap* tampil sebagai teks JS mentah (tanda kutip ganda dari `json_encode` memotong atribut `x-data`) dan warnanya tertimpa default Filament; halaman *Order Business Revenue* **500** (`ONLY_FULL_GROUP_BY`: Filament mengurutkan per `orders.id` pada query yang di-`GROUP BY`; kolom hitungan juga ditandai sortable); donat kategori menampilkan sumbu X/Y kosong. `sitemap.xml` + `robots.txt` sebagai route. |

Hasil: **215 test / 794 assertion**, baseline Larastan 65.

Data lokal yang perlu dicek (tidak diubah): user 20 memiliki bisnis 128 yang sudah terverifikasi tetapi hanya punya role `partner`, jadi tidak bisa membuka dashboard seller. `BusinessObserver` hanya menambah role saat `is_verified`/`user_id` berubah, jadi data impor seperti ini tidak ikut diperbaiki.

### Kesiapan production (5 Des 2026)

| Commit | Isi |
|---|---|
| `feat(auth): password reset…` | Lupa password untuk customer, seller dan kurir (`/forgot-password`, link berlaku 60 menit, sekali pakai, tidak membocorkan apakah email terdaftar, RateLimiter 5 per 10 menit). Mailpit di Docker Compose untuk melihat email lokal. |
| `fix(security): serve invoices from private storage` | Invoice PDF di disk privat (`StoreInvoice`, `OrderInvoiceController`, `OrderPolicy@viewInvoice`); file lama dipindah dengan `invoices:make-private`. Font dompdf di-subset (invoice 1,6 MB → 44 KB). |
| `feat(orders): cancel orders the store never accepts` | `orders:expire-unaccepted` tiap 15 menit membatalkan order `waiting` + payment `pending` setelah `marketplace.accept_within_hours` (default 12 jam) dan melepas otorisasi kartu. Batas waktu tampil di dashboard seller, tracking dan halaman sukses. |
| `feat(orders): email customers, stores and couriers` | Event `OrderPlaced` → notifikasi in-app + email ke seller dan email + invoice ke customer; perubahan status (accepted, on the way, delivered, cancelled) → email ke customer; kurir dapat email saat ditugaskan. Semua email di-queue `afterCommit`. Ditemukan: seller **tidak pernah diberi tahu** ada order baru (tidak ada notifikasi atau email), padahal order harus di-accept. |

Hasil: **232 test / 880 assertion**, baseline Larastan 65.

### Refund, payout, legal, deploy, demo (5 Des 2026)

| Commit | Isi |
|---|---|
| `feat(payments): refunds…` | Tabel `refunds` (satu baris per refund, id refund Stripe unik). `RefundOrder` (kunci baris order, idempotency key ke Stripe) dipanggil otomatis oleh `RefundCanceledOrder` saat order yang sudah di-capture dibatalkan, dan manual (penuh/sebagian) dari admin. Webhook `charge.refunded` menyinkronkan refund yang dibuat di dashboard Stripe. Payout seller = total − order fee − refund (`Order::sellerPayout()`). Ditemukan: kolom *Net payout* di admin bisa diurutkan padahal bukan kolom DB (klik → error SQL). |
| `feat(payouts)…` | `SellerBalance` (earned/upcoming/paid out/owed), rekening bank seller terenkripsi (`encrypted` cast, `$hidden`, tampil tersamar), halaman `/dashboard/payouts`, widget "Stores owed" + aksi *Mark as sent* di admin, email `PayoutSent`, langkah ke-5 di checklist onboarding. |
| `feat(legal)…` | `/terms`, `/privacy`, `/refund-policy` (hukum Australia: Privacy Act/APP, ACL), data operator dari `LEGAL_*` (tampil *Draft* selama kosong), link di footer, register dan checkout. |
| `feat(deploy): run on cPanel shared hosting` | `QUEUE_WORKER_VIA_SCHEDULER` (scheduler mengosongkan queue tiap menit), prune harian (`traffic_logs` > 1 tahun, token reset, failed jobs > 30 hari), `users:make-admin`, `deploy/cpanel/build-release.sh`, [DEPLOY-CPANEL.md](DEPLOY-CPANEL.md). Scraper yang gagal (tanpa Node) tidak lagi 500. |
| `feat(checkout): estimate delivery from a suburb…` | Tanpa Google Maps key, checkout memakai pilihan suburb dan jarak garis lurus × 1,3. `phpunit.xml` memaksa key Maps/Stripe kosong: sebelumnya test ongkir hanya lulus karena `.env` lokal kebetulan punya key Maps (di CI pasti gagal). |
| `fix(business): owners of businesses created verified can sell` | **Bug:** bisnis yang dibuat langsung terverifikasi (admin di Filament, atau impor) tidak memberi pemiliknya role `seller` dan `orders_status` tetap `not_requested`, karena `BusinessObserver` hanya bereaksi pada *update*. Begitu juga saat bisnis terverifikasi dipindah ke pemilik lain. Sekarang ditangani di `creating`/`created`/`updating`. (Kasus user 20 di atas punya akar yang sama; datanya tidak diubah.) |
| `feat(demo)…` | `DemoSeeder` (5 toko, menu dengan opsi, order di semua status, ulasan, chat, payout, berita/event; gambar placeholder dibuat GD), `demo:reset` (menolak jalan kalau DB berisi data selain demo), `APP_DEMO` (banner, akun demo di `/login`, reset tiap 04:00). |

Hasil: **259 test / 1029 assertion**, baseline Larastan 64.

### Finishing (5 Des 2026)

| Commit | Isi |
|---|---|
| `chore(deps)…` | `npm audit`: 31 advisory (4 critical) lewat dependency `puppeteer` → 0 (puppeteer 26). `composer audit` bersih. |
| `fix(orders): expiry runs can't stall` | **Bug:** `withoutOverlapping()` tanpa batas waktu menahan kunci **24 jam** kalau run terputus (container restart; di cPanel: proses dibunuh). Di lokal `orders:expire-unaccepted` berhenti berjalan sejak 18:45 sehingga order lama tidak dibatalkan. Kunci sekarang kedaluwarsa setelah 10/30 menit. **Bug:** kalau Stripe tidak mengenali satu PaymentIntent (mis. data impor dari akun Stripe lain), seluruh run crash dan order lain ikut tidak diproses; sekarang order itu dilewati dan dilaporkan. `demo:reset` hanya menganggap DB berisi data demo kalau `admin@demo.test` benar-benar admin (siapa pun bisa mendaftar dengan email itu). |
| `feat(demo)…` | `DemoSeeder` diperluas: 10 toko (Melbourne + Sydney) + 1 menunggu approval, 16 customer, ±190 order dalam 90 hari (pola jam makan, sebagian dibatalkan/di-refund), ulasan + balasan, payout dari saldo sebenarnya, chat, 30 hari `traffic_logs` (IP dari range dokumentasi RFC 5737). Foto menu/cover/konten: Creative Commons dari Openverse (Flickr) di `database/seeders/Demo/images`, kredit di `credits.json` + halaman `/image-credits` (hanya `APP_DEMO`). Kartu toko sekarang memakai foto galeri pertama (sama dengan header halaman toko), baru logo. **Bug:** `TrafficChart` tidak pernah menggambar grafik: callback JS ditulis sebagai string PHP (Chart.js menerima teks, bukan fungsi), warna garis berupa array per titik, dan kanvas jatuh ke tinggi 150px; dropdown filter menampilkan "Today" padahal datanya 7 hari. Callback string yang sama dihapus dari tooltip `EventsCalendarChart` dan `CategoryDistributionChart`. Screenshot README diambil ulang. |

Integrasi asli diuji manual dengan Stripe test mode + Google Maps (lihat ARCHITECTURE §7): otorisasi, capture, refund sebagian, auto-refund, reject, webhook bertanda tangan, Distance Matrix. Semua sesuai.

Hasil: **262 test / 1158 assertion**, baseline Larastan 64.

Catatan production: saat scheduler pertama kali jalan, semua order lama yang masih `waiting` + `pending` langsung dibatalkan dan customernya mendapat email (di lokal: order #199 dari Agustus 2025). Cek dulu dengan `SELECT o.id, o.created_at FROM orders o JOIN payments p ON p.id = o.payment_id WHERE o.delivery_status = 'waiting' AND p.status = 'pending';` sebelum menyalakan mail/scheduler.
