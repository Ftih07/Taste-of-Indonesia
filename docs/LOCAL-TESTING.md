# Pengujian lokal sebelum production

Checklist manual untuk mencoba semua alur di laptop sebelum membuat production baru. Test otomatis (`./vendor/bin/sail artisan test`) sudah menutup logikanya. Checklist ini untuk memastikan **tampilan dan integrasi aslinya** (Stripe, Google Maps, browser) juga jalan.

## 0. Persiapan

```bash
./vendor/bin/sail up -d            # juga menyalakan container queue + scheduler
./vendor/bin/sail artisan migrate          # migration Fase 2 (backup DB dulu, lihat CLAUDE.md)
./vendor/bin/sail artisan db:seed          # role + akun admin@example.com / password
./vendor/bin/sail artisan optimize:clear
./vendor/bin/sail npm install && ./vendor/bin/sail npm run build   # CSS/JS halaman baru (Vite)
```

Isi `.env`:

| Key | Dari mana | Dipakai untuk |
|---|---|---|
| `STRIPE_KEY`, `STRIPE_SECRET` | Stripe Dashboard → **Test mode** → Developers → API keys (`pk_test_…`, `sk_test_…`) | Checkout |
| `STRIPE_WEBHOOK_SECRET` | Output `stripe listen` (lihat §3) | Webhook |
| `GOOGLE_MAPS_API_KEY` | Google Cloud: aktifkan *Maps JavaScript API*, *Places API*, *Distance Matrix API* | Peta checkout & ongkir delivery |
| `GOOGLE_CLIENT_ID/SECRET` | Google Cloud OAuth (opsional) | Login dengan Google |

Email lokal masuk ke **Mailpit** (`MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`, lihat `.env.example`), tidak benar-benar terkirim: buka `http://localhost:8026`. Email order dikirim lewat queue, jadi container `queue` harus jalan (restart setelah mengubah class mail/job: `docker restart taste-of-indonesia-queue-1`).

### Akun untuk mencoba

- **Admin:** `admin@example.com` / `password` → `http://localhost:8080/admin`
- **Customer demo (lokal):** `demo.customer@example.com` / `Lokal12345`
- **Customer, seller, partner:** pakai akun yang ada di DB lokal. Password asli tidak diketahui, jadi set password lokal lewat tinker (hanya mengubah DB lokal):

```bash
./vendor/bin/sail artisan tinker --execute "App\Models\User::where('email', 'EMAIL_AKUN')->first()->update(['password' => 'Lokal12345'])"
```

  Cari akun per role di DBeaver: `SELECT u.id, u.email, r.name FROM users u JOIN role_user ru ON ru.user_id = u.id JOIN roles r ON r.id = ru.role_id;`
- Atau buat customer baru lewat `/register` (email valid, password min. 8 huruf + angka).

Gambar upload (logo, produk, berita) tidak ada di repo, jadi banyak gambar akan rusak. Ini normal di lokal.

## 1. Autentikasi (S7)

- [ ] Login customer pakai **email** berhasil; pakai **nama tampilan** ditolak.
- [ ] Akun lama yang kolom email-nya berisi username (bukan email) tetap bisa login dengan nilai itu.
- [ ] Salah password 5× → pesan "Too many login attempts… seconds".
- [ ] Tanpa centang "Remember me": tidak ada cookie `remember_web_…` (DevTools → Application → Cookies) dan sesi berakhir setelah idle 120 menit. Dengan centang: cookie itu ada.
- [ ] Register dengan "abc" sebagai email / password pendek → ditolak.
- [ ] `/partner/login` dengan akun customer → "You do not have access to this area."
- [ ] Buka `/orders` saat belum login → diarahkan ke `/login` (dulu error 500). `/testimonial/login` lama → diarahkan ke `/login`.

## 2. Cart & harga (S2)

- [ ] Tambah produk dengan opsi ke cart → total = (harga produk + harga opsi) × qty.
- [ ] Grup opsi *required* tanpa pilihan, atau melebihi *max selection* → pesan error.
- [ ] Edit item di cart (ubah opsi/qty) → total ikut berubah, centang opsi lama tetap tampil.
- [ ] *(opsional, DevTools)* ubah `data-price` checkbox opsi lalu add to cart → total tetap pakai harga DB.

## 3. Checkout & pembayaran (S3, B1, B2, B3)

Jalankan forwarding webhook (perlu [Stripe CLI](https://docs.stripe.com/stripe-cli)):

```bash
stripe login
stripe listen --forward-to localhost:8080/stripe/webhook   # salin whsec_… ke STRIPE_WEBHOOK_SECRET, lalu optimize:clear
```

Kartu test: sukses `4242 4242 4242 4242`, butuh 3DS `4000 0025 0000 3155`, ditolak `4000 0000 0000 0002` (tanggal masa depan, CVC bebas).

- [ ] Halaman checkout memakai navbar baru; rincian (subtotal, delivery fee, ongkir berat, service fee, biaya kartu) dan **Grand Total** sama dengan tombol *Pay A$…* di halaman pembayaran.
- [ ] **Pickup**: ongkir di preview = A$0 dan total di Stripe sama dengan total di halaman.
- [ ] **Delivery** (butuh Maps key): pilih titik di peta → ongkir sesuai aturan toko (flat / per km / flat + per km).
- [ ] Toko virtual + pickup: hanya lokasi pickup milik toko itu yang diterima.
- [ ] Bayar dengan 4242 → halaman sukses, order muncul di dashboard seller dengan payment `pending`, invoice PDF terbuat. Cart toko itu kosong, cart toko lain tetap ada.
- [ ] Refresh halaman sukses beberapa kali → tidak ada aktivitas/invoice dobel.
- [ ] `/orders`: angka *Waiting for store / Being prepared / On the way / Delivered* menghitung semua order (bukan hanya halaman aktif) dan bisa diklik sebagai filter; filter *Payment* bekerja; order delivered → *Write a review* membuka modal bintang, setelah kirim jadi *Reviewed*.
- [ ] Tracking order pickup hanya punya langkah Order placed → Accepted → Picked up; tombol *Call the store* muncul bila toko mengisi kontak telepon/WhatsApp.
- [ ] `/notifications`: klik notifikasi → tandai terbaca dan buka tautannya di situs ini; *Mark all as read*; hapus.
- [ ] `/register-business` (customer tanpa bisnis): kirim form → kartu "We're reviewing your request"; `/claim-business` ikut menampilkan status itu. Seller terverifikasi diarahkan ke dashboard.
- [ ] `/claim-business`: cari nama/alamat, pilih listing tanpa pemilik → *Send claim request*; tolak di admin lalu klaim lagi → kembali `pending`.
- [ ] `/prosperity-expo`: pilih tipe peserta, kirim → halaman tiket dengan QR; *Download PDF ticket* dan *Print* (hanya tiket yang tercetak). Isian tetap ada bila validasi gagal.
- [ ] Chat (`/chat/customer`, seller `/chat/seller`): percakapan dengan toko berjudul nama toko; kirim teks dan foto; pesan kosong ditolak; centang dua saat sudah dibaca; di HP daftar dan percakapan bergantian dengan tombol kembali.
- [ ] Buka `/order/success/{id}` dari order yang **belum dibayar** → diarahkan ke "My Orders" dengan pesan pembayaran belum terkonfirmasi.
- [ ] Terminal `stripe listen` menampilkan `payment_intent.amount_capturable_updated` → `[204]`.
- [ ] Kartu ditolak → order tetap `incomplete`, tidak muncul di dashboard seller.
- [ ] Order yang tidak dibayar dibatalkan otomatis tiap jam oleh container `scheduler`; untuk langsung mencoba: `./vendor/bin/sail artisan orders:expire-unpaid --hours=0` (tanpa notifikasi ke customer).

## 4. Dashboard seller (S4, S5)

- [ ] **Approve** order → di Stripe Dashboard payment berstatus *Succeeded* (captured), stok produk berkurang, customer dapat notifikasi + chat.
- [ ] Approve order yang stoknya tidak cukup → pesan error, Stripe tidak di-capture.
- [ ] **Reject** order → di Stripe *Canceled*, order `canceled`.
- [ ] Ubah status: assigned → on_delivery → delivered. Setiap perubahan = **satu** notifikasi + **satu** pesan chat dari seller ke customer.
- [ ] Hapus produk → hilang dari menu & cart, tetapi order lama tetap menampilkan nama produknya.
- [ ] Ubah nama bisnis → URL `/business/{slug}` lama tetap jalan.
- [ ] Edit profil bisnis dengan alamat dikosongkan → error validasi, **galeri tetap utuh**; upload file non-gambar ke galeri ditolak.
- [ ] Tampilan dashboard (desktop & HP 390px): sidebar/menu HP, badge order baru, Sign out berfungsi, tidak ada scroll horizontal.
- [ ] Menu: filter produk, toggle *On sale* (tidak bisa saat toko belum disetujui), tambah/edit produk, kategori dan grup opsi (max choices kosong = tanpa batas).
- [ ] Profil toko: jam buka (hari libur = *Closed*, *Copy Monday*), kontak/link bisa ditambah-hapus, pin peta dari link Maps; simpan → tampil di halaman toko.
- [ ] Ulasan: filter *Needs a reply*, balas ulasan Google (tanpa notifikasi) dan ulasan customer (customer dapat notifikasi).
- [ ] Portal kurir `/partner/orders`: tab *To deliver / Delivered / All*, detail menampilkan alamat pickup + tujuan (tanpa payout), tombol *Picked up* lalu *Delivered*, Sign out.

## 5. Panel admin (S1, D1, S8)

- [ ] Login `/admin` sebagai admin; customer/seller tidak bisa masuk.
- [ ] Semua menu terbuka tanpa error.
- [ ] Export (Business, Orders, Payouts, Revenue) bisa diunduh dari admin; URL export dibuka tanpa login → diarahkan ke login.
- [ ] Hapus Type yang dipakai bisnis → notifikasi "Cannot delete", bisnis aman.
- [ ] Hapus user yang punya order → ditolak.
- [ ] Hapus bisnis → masuk *Trashed* (filter), bisa di-restore; force delete bisnis yang punya order ditolak.
- [ ] Confirm/Cancel Payment dari tabel Orders berjalan sama seperti di dashboard seller.
- [ ] Event check-in (Prosperity Expo → QR Check-In) dengan QR peserta → status `present`.
- [ ] Ubah status order dari admin lalu **Save** → notifikasi/chat dikirim dari akun support (superadmin), juga ke partner bila ada.
- [ ] Prosperity Expo → Sent Emails → pilih beberapa → *Send Selected Emails* → muncul "N invitations queued"; email masuk ke `storage/logs/laravel.log` dan kolom *Sent* terisi (`docker logs taste-of-indonesia-queue-1`).
- [ ] Dashboard admin: grafik traffic & heatmap tampil (label hari/jam, warna sesuai jumlah kunjungan).
- [ ] Tabel Orders & Businesses: badge status berwarna; *Order Business Revenue* terbuka dan bisa diurutkan.
- [ ] `/sitemap.xml` berisi toko & berita terbit; `/robots.txt` menunjuk ke sitemap dengan domain dari `APP_URL`.

## 6. Lain-lain

- [ ] Halaman publik: home, direktori, detail bisnis, menu, news, events, Prosperity Expo.
- [ ] Chat customer ↔ seller: badge belum dibaca hilang setelah chat dibuka.
- [ ] Scraper Google Maps (opsional): butuh Chromium untuk Puppeteer (`sail npm install` tanpa `PUPPETEER_SKIP_DOWNLOAD`).

## Kalau ada yang salah

- Log: `storage/logs/laravel.log`
- Kembalikan DB: import file di `../db-backups/` atau dump asli `~/Downloads/rasaindonesia.dump` (lihat [DATABASE.md](DATABASE.md)).

## 7. Alur & tampilan baru (Fase 4)

- [ ] Home: pencarian → direktori; tombol *Use my location* menampilkan toko terdekat (izinkan lokasi di browser).
- [ ] Direktori: filter tipe/kategori/kota/"Order online", *Top rated*, pagination; URL bisa dibagikan.
- [ ] Halaman toko: tab Menu / Info / Ulasan; `/business/{slug}/menu` lama → tab Menu. Pesan yang jelas bila toko belum bisa order online / sedang tutup.
- [ ] Tambah produk dengan opsi (wajib/maks pilihan) → cart drawer per toko → *Checkout*.
- [ ] Seller: dashboard menampilkan checklist sampai profil, lokasi, pengiriman dan produk lengkap; produk baru langsung dijual.
- [ ] Seller menerima order delivery: *Accept & deliver myself* atau *Accept & request a courier*. Kurir: admin → Orders → filter *Waiting for a courier* → Assign partner → partner login → tombol *Picked up* / *Delivered*.
- [ ] Mobile (lebar ~390px): navbar, toko, cart drawer.

## 8. Kesiapan production (email, batas accept, invoice)

- [ ] `/login` → *Forgot password?* → email masuk ke Mailpit → link membuka form password baru → login dengan password baru. Link yang sama dipakai lagi → "expired or already used". Email yang tidak terdaftar → pesan yang sama (tidak membocorkan akun).
- [ ] Kurir: *Forgot password?* di `/partner/login` → setelah reset diarahkan ke login partner.
- [ ] Checkout sampai sukses → seller dapat notifikasi in-app + email "New order … to accept"; customer dapat email "Order … sent to …" dengan invoice PDF terlampir.
- [ ] Seller accept → email "… accepted order"; kurir di-assign → kurir dapat email "New delivery"; on delivery / delivered / cancelled → email ke customer.
- [ ] Dashboard seller, tracking dan halaman sukses menampilkan "Accept by …". Coba batas pendek: `./vendor/bin/sail artisan orders:expire-unaccepted --hours=0` → order dibatalkan, otorisasi kartu dilepas (cek di Stripe test dashboard), customer dapat email cancelled.
- [ ] Link *Invoice* di My Orders / dashboard seller membuka PDF. Login sebagai customer lain → 403. URL lama `/storage/invoices/…` → 404.

## 9. Refund, payout, legal, demo

- [ ] Admin → *Orders* → order `paid` → *Refund* sebagian (mis. A$5) → customer dapat notifikasi + email "refund", tracking dan dashboard seller menampilkan baris refund, payout seller berkurang. Refund lagi melebihi sisa → ditolak.
- [ ] Order yang sudah di-accept lalu dibatalkan (admin set *Canceled*) → refund penuh otomatis (cek di Stripe test dashboard). Refund dari dashboard Stripe → `charge.refunded` lewat `stripe listen` → tercatat di order.
- [ ] Seller → *Payouts*: isi BSB + nomor rekening (spasi/strip boleh) → tampil tersamar. Admin → *Payouts*: widget *Stores owed* → *Record payout* (jumlah terisi otomatis) → status *Scheduled* → *Mark as sent* → seller dapat email + notifikasi, saldo "owed" berkurang.
- [ ] `/terms`, `/privacy`, `/refund-policy` tampil dengan label *Draft* selama `LEGAL_*` kosong; isi `.env` → `sail artisan optimize:clear` → label hilang.
- [ ] Tanpa `GOOGLE_MAPS_API_KEY`: checkout delivery menampilkan input jalan + pilihan suburb, ongkir muncul ("· x km").
- [ ] Demo di DB terpisah (jangan `rasaindonesia`): buat DB `toi_demo` (root, beri grant ke `sail`), lalu `docker exec -u sail -e DB_DATABASE=toi_demo taste-of-indonesia-laravel.test-1 php artisan migrate:fresh --seed --seeder=DemoSeeder --force`. Akun `*@demo.test` / `Demo12345` (lihat README).
