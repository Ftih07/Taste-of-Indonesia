# Database — Taste of Indonesia

> MySQL 8, database `rasaindonesia`. Diambil dari dump produksi (`rasaindonesia.dump`, dibuat 1 Mei 2026 dari MySQL 8.4.2). Ada 49 tabel dan 96 migration; semua migration sudah *Ran* dan skema cocok dengan kode. Migration dari nol (`migrate:fresh`) juga sudah dicoba dan berhasil.

## 1. Koneksi lokal

| | |
|---|---|
| Host (dari laptop/DBeaver) | `localhost:3308` |
| Host (dari container app) | `mysql:3306` |
| DB / user / password | `rasaindonesia` / `sail` / `password` |
| DB untuk test | `testing` (dibuat otomatis oleh Sail, di-set di `phpunit.xml`) |

Import ulang dump (menimpa data):

```bash
docker exec -i taste-of-indonesia-mysql-1 mysql -usail -ppassword rasaindonesia < ~/Downloads/rasaindonesia.dump
```

## 2. ERD inti (marketplace)

```mermaid
erDiagram
    users ||--o{ role_user : has
    roles ||--o{ role_user : has
    users ||--o| businesses : owns
    types ||--o{ businesses : categorizes
    qr_links |o--o| businesses : "qr_link_id / business_id (dua arah)"
    businesses }o--o{ food_categories : business_food_category
    businesses }o--o{ businesses : virtual_pickup_locations
    businesses ||--o{ products : sells
    businesses ||--o{ categories : "menu categories"
    categories }o--o{ products : category_product
    businesses ||--o{ product_option_groups : defines
    product_option_groups ||--o{ product_options : contains
    product_option_groups }o--o{ products : product_option_group_product
    users ||--o{ carts : has
    businesses ||--o{ carts : "1 cart per user per business"
    carts ||--o{ cart_items : contains
    products ||--o{ cart_items : ""
    users ||--o{ orders : places
    businesses ||--o{ orders : receives
    payments ||--o| orders : pays
    orders ||--o{ order_items : contains
    products ||--o{ order_items : ""
    users |o--o{ orders : "partner_id (kurir)"
    users |o--o{ businesses : "partner_id (partner pengiriman)"
    orders |o--o| testimonials : "review terverifikasi"
    businesses ||--o{ testimonials : ""
    testimonials ||--o{ testimonial_likes : ""
    testimonials ||--o{ testimonial_images : ""
    businesses ||--o{ payouts : ""
    orders ||--o{ refunds : ""
    users |o--o{ refunds : refunded_by
    businesses ||--o{ activities : ""
    users ||--o{ chats : "user_one / user_two"
    chats ||--o{ messages : ""
    users ||--o{ notifications : ""
```

## 3. Kelompok tabel

| Kelompok | Tabel | Baris* |
|---|---|---|
| Auth & role | `users`, `roles`, `role_user`, `password_reset_tokens`, `sessions`, `personal_access_tokens` | 8 user |
| Direktori bisnis | `businesses`, `types`, `food_categories`, `business_food_category`, `gallery_businesses`, `business_claims`, `qr_links`, `stickers`, `virtual_pickup_locations` | 19 bisnis |
| Katalog | `products`, `categories`, `category_product`, `product_option_groups`, `product_options`, `product_option_group_product` | 12 produk |
| Transaksi | `carts`, `cart_items`, `orders`, `order_items`, `payments`, `refunds`, `payouts`, `vouchers`, `business_voucher` | 22 order |
| Sosial | `testimonials`, `testimonial_images`, `testimonial_likes`, `testimonial_users` (legacy), `chats`, `messages`, `notifications`, `activities` | 108 pesan |
| CMS | `news`, `events`, `galleries`, `qn_a_s` | — |
| Prosperity Expo | `participant_register_prosperity_expo`, `prosperity_expo_sent_emails` | 465 email |
| Scraper | `review_scrappers` | 3 |
| Analitik | `traffic_logs` | **~51.600 (11,8 MB, tabel terbesar)** |
| Framework | `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations` | 60 job lama di `failed_jobs` (class yang tidak pernah ada) |

\* Perkiraan dari `information_schema` per Desember 2026.

## 4. Tabel kunci & kolom penting

### `businesses`
- `slug` (unique), dibuat sekali saat create (`HasStableSlug`).
- `type_id` → `types` (RESTRICT), `qr_link_id` → `qr_links` (SET NULL), `user_id` → `users` (nullable; null berarti bisnis belum diklaim).
- `partner_id` → `users` (SET NULL, nullable): partner pengiriman (perusahaan ekspor, role `partner`) yang mengantar order delivery toko ini; diisi admin. Kosong = toko mengantar sendiri / pickup. One-to-many: satu partner bisa untuk banyak toko (`User::deliveryStores()`), satu toko maksimal satu partner (`Business::partner()`).
- `managed_by_admin` (bool, default false): toko yang dijalankan admin tanpa pemilik (mis. toko milik partner). Tetap bisa berjualan tanpa `user_id`, order barunya dikirim ke semua admin (notifikasi + email) dan di-accept di admin panel, tidak muncul di klaim. Menyalakannya ikut memverifikasi toko.
- `is_published` (bool, default true, index): tampil di situs publik (direktori, home, peta, sitemap, klaim). Mati = tersembunyi, halaman hanya untuk pemilik/admin, tidak bisa dipesan. Diatur seller (*Store profile*) atau admin; otomatis mati saat pemilik menghapus akunnya.
- `is_verified` = verifikasi pemilik. `orders_status` enum `not_requested | pending | approved | rejected` = izin berjualan (otomatis `approved` saat terverifikasi; `rejected` = dihentikan admin).
- Rekening payout: `payout_account_name`, `payout_bsb`, `payout_account_number` (kolom `text`, cast `encrypted` dengan `APP_KEY`, `$hidden`).
- `status_mode` enum `auto | manual_open | manual_closed`. Kolom `is_open` di tabel ini **tertimpa** oleh accessor `getIsOpenAttribute()` yang menghitung buka/tutup dari `open_hours`.
- Pengaturan ongkir: `shipping_type` enum `flat | per_km | flat_plus_per_km`, `flat_rate`, `per_km_rate`, `per_km_unit`, `price_per_kg`, `supports_delivery`, `supports_pickup`, `is_virtual`.
- Kolom JSON (disimpan sebagai `longtext`, di-cast `array` di model): `open_hours` (`{"Monday": "10:00 - 21:00", ...}`), `services`, `contact` (`[{type: email|wa|telp|telegram, details}]`), `media_social`, `order`, `reserve` (`[{platform, link, name}]`).
- Soft delete (`deleted_at`, trait `SoftDeletes` sejak Fase 2).

### `orders`
- `order_number` unique, format `TOI-XXXXXXXX`.
- Uang (`decimal(10,2)`, AUD): `subtotal`, `discount`, `tax`, `delivery_fee`, `shipping_cost`, `order_fee`, `total_price`, `gross_price`. `total_price` = subtotal − discount + fee lain, jadi diskon voucher ditanggung toko (payout = total − order_fee − refund).
- Voucher: `voucher_id` → `vouchers` (SET NULL), `voucher_code` (snapshot), `discount`. Rumusnya ada di [ARCHITECTURE.md §5.2](ARCHITECTURE.md#52-cart--checkout--order-inti-marketplace).
- Logistik: `total_weight_actual`, `total_volume`, `total_weight_volumetric`, `chargeable_weight`, `shipping_lat/lng`, `delivery_option` enum `pickup | delivery`.
- `delivery_status` enum `waiting | confirmed | assigned | pickup | on_delivery | delivered | canceled`. Nilai `pickup` ada di enum tapi tidak pernah dipakai kode.
- `order_date` default `CURRENT_TIMESTAMP` (tidak di-set eksplisit oleh kode).
- `fulfilled_by` enum `seller | courier` (diisi saat accept delivery: `courier` bila toko punya `businesses.partner_id`).
- `payment_id` → `payments` (SET NULL), `partner_id` → `users` (SET NULL), `pickup_business_id` → `businesses` (SET NULL).

### `payments`
`status` enum `incomplete | pending | paid | failed`, `transaction_id` = Stripe PaymentIntent id. Relasinya 1:1 dengan order lewat `orders.payment_id`. `incomplete` = belum dibayar, `pending` = kartu diotorisasi (menunggu accept), `paid` = di-capture, `failed` = dibatalkan. Refund **tidak** mengubah status ini; lihat `refunds`.

Data lokal (dump produksi, per 5 Des 2026): 9 order `confirmed` yang payment-nya masih `pending`. Kemungkinan statusnya diubah manual lewat admin lama tanpa capture Stripe, jadi datanya tidak konsisten (tidak diubah). Order `waiting` + `pending` lama sudah dibatalkan oleh `orders:expire-unaccepted`.

### `vouchers` / `business_voucher`
Kode diskon dari admin: `code` (unik, huruf besar), `discount_type` enum `percent | fixed` (`DiscountType`), `discount_value`, `max_discount` (batas untuk persen), `min_subtotal`, `usage_limit` (total, null = tak terbatas), `per_customer_limit` (default 1), `starts_at`/`ends_at`, `is_active`. Berlaku hanya di toko pada pivot `business_voucher` (CASCADE). Satu pemakaian = order dengan payment `pending`/`paid` yang tidak dibatalkan. Voucher yang sudah dipakai tidak bisa dihapus dari admin (matikan saja).

### `refunds`
Satu baris per refund: `order_id` (RESTRICT), `amount` decimal(10,2), `reason`, `provider_refund_id` (unique, id refund Stripe), `refunded_by` → `users` (SET NULL; null = otomatis/webhook).

### `payouts`
`business_id` (RESTRICT), `amount`, `status` enum `pending | paid` (label *Scheduled* / *Sent*, `PayoutStatus`), `payout_date`, `reference` (referensi transfer bank).

### `cart_items` / `order_items`
`options` berisi JSON snapshot opsi yang dipilih (`[{group_name, selected:[{id, price}]}]`). `unit_price` dan `total_price` dihitung server (`CartPricingService`) dari harga di DB, lalu dihitung ulang saat checkout. Baris lama tersimpan **double-encoded** (string JSON di dalam JSON); cast `SelectedOptions` membaca kedua format dan menulis JSON biasa.

### `testimonials`
Testimoni bisa datang dari tiga sumber:
1. Import hasil scraping Google (`testimonial_user_id` / `image_url`, tanpa `user_id`).
2. Testimoni bebas dari customer (`user_id`).
3. Review order (`order_id`).

Kolom `publishedAtDate` bertipe `varchar` (bukan tanggal), hasil import scraping; dibiarkan. Model punya `image_url_product` di `$fillable`, padahal kolom itu tidak ada (tidak berbahaya).

### `traffic_logs`
`ip_address, url, user_agent, timestamps`, index `created_at`. Hanya page view asli yang dicatat; baris lebih dari 1 tahun dihapus `model:prune` harian.

## 5. Aturan foreign key

Sejak Fase 2, `Business` dan `Product` memakai **soft delete**, dan FK data keuangan tidak lagi cascade:

| FK | Aturan |
|---|---|
| `businesses.type_id`, `orders.business_id`, `orders.user_id`, `order_items.product_id`, `payouts.business_id`, `refunds.order_id` | **RESTRICT**: hapus permanen ditolak selama masih ada data terkait |
| `businesses.qr_link_id`, `businesses.partner_id` | SET NULL |
| `orders.payment_id/partner_id/pickup_business_id`, `testimonials.replied_by`, `qr_links.business_id` | SET NULL |
| FK lain (`products.business_id`, `cart_items.*`, `messages.chat_id`, …) | CASCADE (aman karena induknya di-soft-delete) |

`order_items.product_name` menyimpan nama produk saat checkout. Relasi `Order::business()` dan `OrderItem::product()` memakai `withTrashed()`. Panel admin menolak menghapus Type yang masih dipakai bisnis dan User yang punya order/bisnis; force delete bisnis yang punya order juga ditolak.

**Schema drift:** produksi punya `businesses.qr_link_id` dan `qr_links.business_id` yang dibuat manual. Migration `2026_12_04_000000_*` menambahkannya hanya bila belum ada. Kolom JSON bertipe `longtext` di produksi tetapi `json` di fresh install; `businesses.user_id` di produksi `NO ACTION`, di migration `SET NULL`.

## 6. Index & constraint

Ditambahkan di Fase 2: UNIQUE `carts(user_id, business_id)`; index `payments.transaction_id`, `orders(business_id, delivery_status)`, `orders.order_date`, `messages(chat_id, read_at)`, `traffic_logs.created_at`, `businesses.orders_status`, `news.status`. Slug `businesses`, `news`, `events` unik (index sudah ada); slug sekarang dibuat sekali dan tidak berubah saat rename.

## 7. Seeder & data awal

- `DatabaseSeeder` memanggil `RoleSeeder` lalu membuat akun `admin@example.com` / `password` dengan role `superadmin` (akses Filament berbasis role).
- `RoleSeeder` idempoten: `customer, seller, partner, courier, admin, superadmin` (sesuai data produksi).
- Seeder lama (`BusinessSeeder`, `GallerySeeder`, `TestimonialSeeder`) membaca file hasil scraping Google di `public/`. File itu tersaji publik dan berisi data pribadi reviewer, jadi file dan seeder-nya dihapus pada Fase 1 (masih ada di git history).
- Factory tersedia untuk model marketplace (`Business`, `Product`, opsi, `Cart`, `Order`, `Payment`, `Testimonial`, dll), **hanya untuk test**.
- `DemoSeeder`: data demo lengkap (akun `*@demo.test` / `Demo12345`), hanya untuk database kosong/terpisah. Lihat README.
