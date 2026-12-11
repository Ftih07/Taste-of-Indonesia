# Roadmap Optimasi — dari legacy ke portfolio

> Tujuan: proyek ini bisa dibuka reviewer/recruiter dan langsung terlihat **aman, terstruktur, teruji, dan bisa di-demo**. Urutan fase disusun supaya fix paling berisiko dikerjakan dulu, dan tiap fase menghasilkan commit/PR yang bisa diceritakan. ID seperti `S1`, `B1`, `D1` merujuk ke [KNOWN-ISSUES.md](KNOWN-ISSUES.md).

## Fase 0 — Fondasi ✅ (selesai 4 Des 2026)

- [x] Commit perubahan setup lokal: `docker-compose.yml`, `phpunit.xml`, `vite.config.js`, `CLAUDE.md`, `docs/`.
- [x] *(tambahan)* Update dependency + upgrade ke **Laravel 12** (Laravel 11 EOL; `composer audit` sekarang bersih).
- [x] Laravel Pint (`pint.json` preset `laravel`) + Larastan level 5 sebagai baseline. Jalankan sekali, commit terpisah ("style: pint") supaya diff berikutnya bersih.
- [x] GitHub Actions: `composer install` → `pint --test` → `phpstan` → `php artisan test` (service MySQL).
- [x] Test pakai `RefreshDatabase` dan DB `testing`.
- [x] Pindahkan semua `env()` di luar `config/` ke `config/services.php` (`stripe.key`, `stripe.secret`, `google_maps.key`).

## Fase 1 — Keamanan ✅ (selesai 4 Des 2026)

Setiap fix disertai **feature test** yang membuktikan celahnya sudah tertutup. Ini sekaligus jadi bukti di portfolio ("security hardening with regression tests").

- [x] **S1** Kunci semua route export: pindahkan ke admin (Filament header actions) atau grup `auth` + gate `admin`.
- [x] **S2** Hitung harga di server: `CartPricingService` mengambil harga produk dan opsi dari DB, memvalidasi opsi milik produk, `max_selection`, dan `is_required`.
- [x] **S3 / B1 / B2** Alur pembayaran:
  - verifikasi PaymentIntent di halaman sukses;
  - endpoint webhook Stripe (`/stripe/webhook`, signature diverifikasi) sebagai sumber kebenaran status payment;
  - halaman sukses idempoten (hanya transisi `incomplete → pending` sekali, invoice dibuat di event/job);
  - hapus cart **untuk bisnis order tersebut**;
  - scheduled command untuk expire order `incomplete` > 24 jam dan cancel PaymentIntent-nya.
- [x] **S4 / S5** Policies: `OrderPolicy`, `ProductPolicy`, `ProductOptionGroupPolicy`, `CategoryPolicy`, `TestimonialPolicy@reply`. Ganti cek manual di controller dengan `$this->authorize()`. Validasi `option_groups.*` / `categories.*` dengan `Rule::exists(...)->where('business_id', …)`.
- [x] **S6** Rapikan `routes/web.php`: kelompokkan per permukaan (public, customer, seller, partner), hapus duplikat, beri middleware yang benar, dan pindahkan `storeReview` ke grup customer + cek kepemilikan order.
- [x] **S7** Auth (sisa: perilaku `token.expired`, lihat KNOWN-ISSUES): password min 8 (`Password::defaults()`), login hanya via email, gunakan `RateLimiter` bawaan Laravel, remember-me opsional. Akses admin lewat role (`hasRole('superadmin')`), bukan `id === 2`.
- [x] **S8** Escape HTML di `OrderResource` (pakai `e()` atau ViewColumn), ganti `{!! $menu->desc !!}`, dan sanitasi rich text news/events.
- [x] **S9** Scraper: skrip Node statis yang menerima URL lewat argumen + validasi domain (atau hapus fitur scraper dari versi portfolio).
- [x] Hapus `public/review.json`, `public/mapsscraper.json`, `app/public/mapsscraper.xlsx` dari repo.

## Fase 2 — Kebenaran data & domain ✅ (selesai 4 Des 2026)

- [x] **D1** Migration baru: FK keuangan → `restrict`/`nullOnDelete`; `SoftDeletes` di `Business` & `Product`; snapshot `product_name` + harga di `order_items`.
- [x] UNIQUE `carts(user_id, business_id)`; index untuk `traffic_logs.created_at`, `orders(business_id, delivery_status)`, `messages(chat_id, read_at)`.
- [x] PHP Enums (dipakai di kode PHP; **cast di model menunggu Fase 4** karena Blade masih membandingkan string): `OrderStatus`, `PaymentStatus`, `OrdersActivationStatus`, `ShippingType`, `RoleName` (dengan cast di model). Hapus nilai enum `pickup` yang tidak dipakai, atau pakai.
- [x] Uang sebagai integer cents di `OrderPricing`/`ShippingCalculator` (kolom DB tetap decimal(10,2)). Konstanta fee (`order_fee`, tarif Stripe) dipindah ke config.
- [x] **B4** ~~Kurangi stok di dalam `DB::transaction` + `lockForUpdate`~~ (sudah di `ApproveOrder`); `products.stock` NOT NULL default 0, jadi cabang "stock null = unlimited" di kode bisa dihapus; hapus `reduceStock()`.
- [x] **B5** Slug stabil: generate sekali, unik, tidak berubah saat nama diganti (atau simpan redirect slug lama).
- [x] **B3** Satu sumber kebenaran ongkir: `ShippingCalculator` (fee pickup sama di preview & checkout) + `DistanceService` (HTTP client Laravel, timeout, cache per pasangan koordinat).
- [x] Satukan logika unread chat ke `read_at` saja.

## Fase 3 — Refactor arsitektur ✅ (selesai 4 Des 2026)

- [x] **Actions/Services**: `PlaceOrderAction`, `ShippingCalculator` (sudah ada: `ApproveOrder`, `RejectOrder`, `ConfirmOrderPayment`, `CartPricingService`, `PaymentGateway`). Hapus properti dinamis di `CheckoutController` (`calculated_weightKg`, dll).
- [x] Ganti user id `2` yang di-hardcode sebagai lawan chat default (`ChatService`, `OrderResource`) dengan config/role.
- [x] **FormRequests** untuk checkout, produk dan profil bisnis. Validasi lain (cart, register, profil, filter) sengaja tetap inline: 4–6 aturan, dipakai di satu tempat.
- [x] **Events & Listeners**: `OrderPlaced`, `OrderStatusChanged` → listener kirim chat sistem, notifikasi, activity. Ini menghapus duplikasi di `OrderDashboardController` dan `OrderResource`.
- [x] **OrderItemPresenter** / accessor `options_for_view` dengan eager-load opsi, menggantikan 5 salinan loop decode opsi.
- [ ] Notifikasi: migrasi ke Laravel Database Notifications. **Ditunda**: tabel `notifications` custom dipakai navbar & halaman notifikasi; migrasi data tidak sebanding manfaatnya sebelum views ditulis ulang (Fase 4).
- [x] `TrackTraffic` → dispatch job / batch insert, exclude admin/livewire/bot; widget heatmap jadi 1 query `GROUP BY`.
- [x] Queue worker (Sail service atau Horizon) untuk email massal, generate PDF invoice, dan scraper.
- [x] Hapus dead code (daftar lengkap di KNOWN-ISSUES §5), termasuk paket `laravel-snappy` kalau tidak dipakai.
- [x] Ganti nama yang janggal secara bertahap: `TestimonialAuthController` → `Auth\LoginController`/`RegisterController`, route `/testimonial/login` → `/login` (dengan redirect dari URL lama).

## Fase 4 — Alur & frontend ✅ (4–5 Des 2026)

Keputusan alur dari pemilik project (lihat KNOWN-ISSUES §6, Fase 4):

- [x] Onboarding seller: satu persetujuan admin + checklist di dashboard.
- [x] Pengiriman: seller memilih antar sendiri / minta kurir; kurir update status dari portal partner.
- [x] Ulasan: hanya dari pembeli (label Verified / Google / Community).
- [x] Halaman toko + menu digabung, cart drawer di semua halaman baru.
- [x] Sesi seller: logout setelah idle 2 jam; order tidak bisa dihapus dari admin.
- [x] Design system Tailwind via Vite (token warna/font dari desain lama, font self-hosted, Font Awesome dari npm), layout publik, navbar tunggal + `NavbarComposer`, footer, flash, komponen kartu/form.
- [x] Halaman baru: home, direktori (filter server + pagination), toko, login/register/profil, berita (index/detail), event.
- [x] Gambar hero/about → WebP (1,7 MB → 120 KB); 81 aset lama tak terpakai dihapus (9,8 MB).
- [x] Checkout, halaman pembayaran Stripe, order sukses, My Orders + tracking → layout publik dengan design system (Grand Total di checkout = jumlah yang diotorisasi Stripe).
- [x] Notifikasi dan chat → layout publik (chat Livewire dikunci, lihat KNOWN-ISSUES).
- [x] Daftar/klaim bisnis dan Prosperity Expo (form + tiket QR) → layout publik dengan design system.
- [x] Dashboard seller (overview, order, menu, pengiriman, profil toko, ulasan, chat) dan portal kurir → `<x-layouts.dashboard>`; Bootstrap dan `layouts.app` dihapus, halaman error ikut diganti.
- [x] Cast enum di model (`Order`, `Payment`, `Business`); enum mengimplementasikan kontrak label/warna Filament.
- [x] SEO dasar: `/sitemap.xml` (toko, berita terbit, event) dan `/robots.txt` sebagai route yang mengikuti `APP_URL`.

## Kesiapan production (5 Des 2026)

- [x] Lupa password (customer, seller, kurir).
- [x] Email transaksi: order baru ke seller, konfirmasi + invoice ke customer, perubahan status ke customer, tugas antar ke kurir (queue, Mailpit di lokal).
- [x] Order yang tidak di-accept dalam 12 jam dibatalkan otomatis dan otorisasi kartu dilepas (`MARKETPLACE_ACCEPT_WITHIN_HOURS`).
- [x] Invoice di storage privat.
- [x] Halaman legal (`/terms`, `/privacy`, `/refund-policy`) dengan placeholder `LEGAL_*`; isi perlu dicek pengacara.
- [x] Refund: otomatis saat order yang sudah di-capture dibatalkan, plus refund penuh/sebagian dari admin; sinkron dengan webhook `charge.refunded`.
- [x] Payout ke seller: transfer manual yang tercatat (saldo per toko, rekening terenkripsi, email "payout sent"). Stripe Connect ditunda.
- [x] Infrastruktur untuk shared hosting cPanel: zip release, cron `schedule:run` yang juga menjalankan queue, backup DB harian, `users:make-admin` (lihat [DEPLOY-CPANEL.md](DEPLOY-CPANEL.md)).
- [x] Integrasi asli diuji di lokal (Stripe test mode + Google Maps), `npm audit` dan `composer audit` bersih.
- [ ] Saat production dibuat: domain + HTTPS, email account + SPF/DKIM, Stripe live + webhook, Google Maps key, error monitoring (Sentry/Flare free tier).
- [ ] Setelah deploy: `php artisan invoices:make-private` sekali, dan cek order lama `waiting` + `pending` sebelum scheduler menyala (lihat KNOWN-ISSUES §6).

## Fitur lanjutan (10 Des 2026)

- [x] Partner pengiriman per toko (otomatis setelah accept), toko *Managed by admin*, titipan pickup di toko rekanan (*Pickups here*).
- [x] Peta "What's close by?" dengan cluster, panel notifikasi, verifikasi email, edit keranjang.
- [x] `is_published`: seller/admin bisa menyembunyikan toko.
- [x] Hapus akun mandiri (`/account/delete`), anonimisasi bila ada order.
- [x] Voucher diskon (ditanggung toko, kode di checkout, batas per voucher).
- [ ] Dari production lama, ditunda: API mobile (Sanctum) dan import bisnis dari Google Maps.

## Fase 5 — Testing

Target realistis: ±40–60 feature test di jalur yang bernilai.

| Area | Contoh test |
|---|---|
| Otorisasi | guest/customer tidak bisa export; seller A tidak bisa approve order seller B / hapus opsi seller B |
| Cart | harga dari client diabaikan; opsi di luar grup ditolak; stok habis ditolak |
| Checkout | total = rumus di ARCHITECTURE §5.2 (pakai `Http::fake()` untuk Distance Matrix, mock Stripe client) |
| Order flow | approve → capture dipanggil, stok berkurang, notifikasi dibuat; reject → cancel; success page idempoten |
| Business | observer menambah/mencabut role seller; slug stabil |
| Filament | smoke test halaman resource utama bisa dibuka admin dan ditolak non-admin |

Butuh **factories** untuk semua model inti + `DemoSeeder` (lihat Fase 6).

## Fase 6 — Kemasan portfolio (5 Des 2026)

- [x] **README** baru: deskripsi produk, screenshot/GIF (home, detail bisnis, checkout, dashboard seller, admin), diagram arsitektur (bisa ambil mermaid dari docs), fitur utama, tech stack, cara run dengan Sail, akun demo.
- [x] **DemoSeeder**: bisnis, produk dengan opsi, order di berbagai status, testimoni, chat, plus gambar placeholder yang digambar GD (`Demo\PlaceholderImage`). Fresh install langsung bisa di-demo. Akun demo: admin / seller / customer / partner.
- [x] Stripe **test mode** + instruksi kartu `4242…`; Google Maps fallback kalau key kosong (pilih suburb, jarak diestimasi) supaya demo tidak bergantung pada API key.
- [ ] Deploy demo: subdomain + database terpisah di cPanel dengan `APP_DEMO=true` (reset otomatis jam 04:00 lewat scheduler). Siap, tinggal dijalankan.
- [x] Tulis **case study** ([CASE-STUDY.md](CASE-STUDY.md)) singkat: masalah awal (temuan di KNOWN-ISSUES) → apa yang diubah → hasil (jumlah test, query berkurang, ukuran aset). Ini nilai jual utama proyek legacy.
- [ ] Hapus/anonimkan data produksi asli. Jangan publikasikan dump `rasaindonesia` atau data pribadi user/peserta expo.

## Urutan kerja yang disarankan

```
~~Fase 0 → S1 → S2 → S4/S5 → S3/B1/B2 (Stripe) → S6–S9 → Fase 2 → Fase 3~~ ✅ → Fase 5 (lanjutkan test di setiap fase) → Fase 4 → Fase 6
```
