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

| Key                           | Dari mana                                                                           | Dipakai untuk                   |
| ----------------------------- | ----------------------------------------------------------------------------------- | ------------------------------- |
| `STRIPE_KEY`, `STRIPE_SECRET` | Stripe Dashboard → **Test mode** → Developers → API keys (`pk_test_…`, `sk_test_…`) | Checkout                        |
| `STRIPE_WEBHOOK_SECRET`       | Output `stripe listen` (lihat §3)                                                   | Webhook                         |
| `GOOGLE_MAPS_API_KEY`         | Google Cloud: aktifkan _Maps JavaScript API_, _Places API_, _Distance Matrix API_   | Peta checkout & ongkir delivery |
| `GOOGLE_CLIENT_ID/SECRET`     | Google Cloud OAuth (opsional)                                                       | Login dengan Google             |

**Login Google:** callback mengikuti alamat yang sedang dibuka (`route('google.callback')`), jadi satu OAuth client bisa dipakai untuk semua alamat. Daftarkan setiap alamat di Google Cloud Console → _Google Auth Platform_ → _Clients_ → client _Web application_ → _Authorized redirect URIs_, mis. `http://localhost:8081/auth/google/callback` dan `https://<link-tunnel>/auth/google/callback` (domain production nanti juga). Selama _Audience_ berstatus _Testing_, hanya email di daftar _Test users_ yang bisa login.

Email lokal masuk ke **Mailpit** (`MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`, lihat `.env.example`), tidak benar-benar terkirim: buka `http://localhost:8026`. Email order dikirim lewat queue, jadi container `queue` harus jalan (restart setelah mengubah class mail/job: `docker restart taste-of-indonesia-queue-1`).

### Akun & kredensial lokal

Semua akun di bawah hanya untuk lokal/demo. Jangan dipakai atau di-seed di production.

**Database mana yang dipakai app?** Lihat `DB_DATABASE` di `.env`. Saat ini laptop memakai `toi_demo` (data demo). `rasaindonesia` berisi data lama hasil impor dump.

#### Login app: database `toi_demo` (data demo)

Password semua akun: **`Demo12345`**. Customer dan seller login di `/login`, partner pengiriman di `/partner/login`, admin di `/admin/login` (sesi `/login` tidak terbawa ke admin). Semua akun demo sudah terverifikasi email.

| Role               | Email                                                                                                                                                      | Catatan                                                                                                           |
| ------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| Admin (superadmin) | `admin@demo.test`                                                                                                                                          | Panel `/admin`; juga akun support chat                                                                            |
| Customer           | `customer@demo.test`                                                                                                                                       | Customer utama dengan riwayat order                                                                               |
| Customer lain      | `tom@`, `rina@`, `james@`, `putri@`, `michael@`, `dimas@`, `olivia@`, `andi@`, `emma@`, `fajar@`, `grace@`, `hannah@`, `reza@`, `lucy@`, `yusuf@demo.test` | Penulis ulasan / order demo                                                                                       |
| Partner pengiriman | `courier@demo.test`                                                                                                                                        | **Nusantara Ekspor**: mengantar order Toko Rempah Nusantara; Martabak Malam (toko virtual, pickup di Minang Jaya) |
| Partner pengiriman | `partner2@demo.test`                                                                                                                                       | **Jawa Dwipa Trading**: mengantar order Warung Kopi Senja                                                         |
| Partner pengiriman | `partner3@demo.test`                                                                                                                                       | **Sulawesi Rasa Export**: mengantar order Dapur Manado Oma Lin                                                    |
| Seller             | `seller@demo.test`                                                                                                                                         | Rumah Makan Minang Jaya                                                                                           |
| Seller             | `mbok.sri@demo.test`                                                                                                                                       | Dapur Jawa Mbok Sri                                                                                               |
| Seller             | `made@demo.test`                                                                                                                                           | Warung Pantai Bali                                                                                                |
| Seller             | `toko@demo.test`                                                                                                                                           | Toko Rempah Nusantara (diantar partner)                                                                           |
| Seller             | `martabak@demo.test`                                                                                                                                       | Martabak Malam                                                                                                    |
| Seller             | `cak.har@demo.test`                                                                                                                                        | Sate Madura Cak Har                                                                                               |
| Seller             | `mie.medan@demo.test`                                                                                                                                      | Mie Medan Corner                                                                                                  |
| Seller             | `geprek@demo.test`                                                                                                                                         | Ayam Geprek Juragan                                                                                               |
| Seller             | `kopi.senja@demo.test`                                                                                                                                     | Warung Kopi Senja (diantar partner)                                                                               |
| Seller             | `manado@demo.test`                                                                                                                                         | Dapur Manado Oma Lin (diantar partner)                                                                            |
| Calon seller       | `tini@demo.test`                                                                                                                                           | Warung Nasi Bakar Bu Tini, masih menunggu approval admin (role masih customer)                                    |

Toko lain mengantar sendiri atau pickup. Data demo dibuat ulang dengan perintah di §9; akun dan password-nya selalu sama.

#### Login app: database `rasaindonesia` (data impor)

| Role               | Email                       | Password                           |
| ------------------ | --------------------------- | ---------------------------------- |
| Admin (superadmin) | `admin@example.com`         | `password` (dibuat oleh `db:seed`) |
| Customer           | `demo.customer@example.com` | `Lokal12345`                       |

Akun customer, seller dan partner lain di DB ini berasal dari dump; password aslinya tidak diketahui. Set password lokal lewat tinker (hanya mengubah DB lokal):

```bash
./vendor/bin/sail artisan tinker --execute "App\Models\User::where('email', 'EMAIL_AKUN')->first()->update(['password' => 'Lokal12345'])"
```

Cari akun per role di DBeaver: `SELECT u.id, u.email, r.name FROM users u JOIN role_user ru ON ru.user_id = u.id JOIN roles r ON r.id = ru.role_id;`

Atau buat customer baru lewat `/register` (email valid, password min. 8 karakter, huruf + angka).

#### Layanan lokal

| Layanan                     | Alamat                                          | Login                                                                                      |
| --------------------------- | ----------------------------------------------- | ------------------------------------------------------------------------------------------ |
| Web app                     | `http://localhost:8081`                         | akun di atas                                                                               |
| MySQL (DBeaver/klien lain)  | host `localhost`, port **`3308`**               | `sail` / `password` (DB `toi_demo`, `rasaindonesia`, `testing`); root: `root` / `password` |
| MySQL dari dalam container  | host `mysql`, port `3306`                       | sama                                                                                       |
| Mailpit (inbox email lokal) | `http://localhost:8026` (SMTP `localhost:1026`) | tanpa login                                                                                |

Port 3307 dan 8080 dipakai project lain (DIGITIFY). Kalau DBeaver menolak dengan `Access denied for user 'sail'@'172.20.0.1'`, koneksinya masih ke port 3307: ganti ke 3308.

Gambar upload (logo, produk, berita) tidak ada di repo, jadi banyak gambar akan rusak. Ini normal di lokal.

## 1. Autentikasi (S7)

- [ ] Login customer pakai **email** berhasil; pakai **nama tampilan** ditolak.
- [ ] Akun lama yang kolom email-nya berisi username (bukan email) tetap bisa login dengan nilai itu.
- [ ] Salah password 5× → pesan "Too many login attempts… seconds".
- [ ] Tanpa centang "Remember me": tidak ada cookie `remember_web_…` (DevTools → Application → Cookies) dan sesi berakhir setelah idle 120 menit. Dengan centang: cookie itu ada.
- [ ] Register dengan "abc" sebagai email / password pendek → ditolak dengan pesan yang menyebut _email_ (bukan "username"); form menjelaskan login memakai email.
- [ ] Register yang valid → langsung login dan kembali ke halaman sebelumnya; email "Confirm your email" masuk Mailpit. Buka checkout / `/register-business` sebelum konfirmasi → halaman _Confirm your email_ (bisa kirim ulang). Klik link di email → kembali ke checkout. Login Google tidak perlu konfirmasi.
- [ ] Tombol mata di kolom password (login, register, reset, profil, login partner) menampilkan/menyembunyikan password.
- [ ] Buka halaman toko → _Sign in_ (atau _Continue with Google_) → setelah login kembali ke halaman toko itu, bukan ke home.
- [ ] `/partner/login` dengan akun customer → "You do not have access to this area."
- [ ] Buka `/orders` saat belum login → diarahkan ke `/login` (dulu error 500). `/testimonial/login` lama → diarahkan ke `/login`.

## 2. Cart & harga (S2)

- [ ] Tambah produk dengan opsi ke cart → total = (harga produk + harga opsi) × qty.
- [ ] Grup opsi _required_ tanpa pilihan, atau melebihi _max selection_ → pesan error.
- [ ] Cart drawer → _Edit_ pada item: opsi lama tercentang, catatan tampil; ubah opsi/catatan/qty → _Save changes_ → total ikut berubah; catatan yang dikosongkan terhapus.
- [ ] Halaman toko: tombol _Order from the menu_ menggulir ke tab Menu (juga saat diklik berulang).
- [ ] _(opsional, DevTools)_ ubah `data-price` checkbox opsi lalu add to cart → total tetap pakai harga DB.

## 3. Checkout & pembayaran (S3, B1, B2, B3)

Jalankan forwarding webhook (perlu [Stripe CLI](https://docs.stripe.com/stripe-cli)):

```bash
stripe login
stripe listen --forward-to localhost:8081/stripe/webhook   # salin whsec_… ke STRIPE_WEBHOOK_SECRET, lalu optimize:clear
```

Kartu test: sukses `4242 4242 4242 4242`, butuh 3DS `4000 0025 0000 3155`, ditolak `4000 0000 0000 0002` (tanggal masa depan, CVC bebas).

- [ ] Halaman checkout memakai navbar baru; rincian (subtotal, delivery fee, ongkir berat, service fee, biaya kartu) dan **Grand Total** sama dengan tombol _Pay A$…_ di halaman pembayaran.
- [ ] **Pickup**: ongkir di preview = A$0 dan total di Stripe sama dengan total di halaman.
- [ ] **Delivery** (butuh Maps key): pilih titik di peta → ongkir sesuai aturan toko (flat / per km / flat + per km).
- [ ] Toko virtual + pickup: hanya lokasi pickup milik toko itu yang diterima.
- [ ] Bayar dengan 4242 → halaman sukses, order muncul di dashboard seller dengan payment `pending`, invoice PDF terbuat. Cart toko itu kosong, cart toko lain tetap ada.
- [ ] Refresh halaman sukses beberapa kali → tidak ada aktivitas/invoice dobel.
- [ ] `/orders`: angka _Waiting for store / Being prepared / On the way / Delivered_ menghitung semua order (bukan hanya halaman aktif) dan bisa diklik sebagai filter; filter _Payment_ bekerja; order delivered → _Write a review_ membuka modal bintang, setelah kirim jadi _Reviewed_.
- [ ] Tracking order pickup hanya punya langkah Order placed → Accepted → Picked up; tombol _Call the store_ muncul bila toko mengisi kontak telepon/WhatsApp.
- [ ] Ikon lonceng (navbar situs, sidebar & top bar dashboard seller/partner) membuka panel notifikasi tanpa pindah halaman; klik notifikasi → tandai terbaca dan buka tautannya; _Mark all read_ langsung mengosongkan badge. _See all notifications_ → `/notifications` (hapus notifikasi di sana).
- [ ] `/register-business` (customer tanpa bisnis): kirim form → kartu "We're reviewing your request"; `/claim-business` ikut menampilkan status itu. Seller terverifikasi diarahkan ke dashboard.
- [ ] `/claim-business`: cari nama/alamat, pilih listing tanpa pemilik → _Send claim request_; tolak di admin lalu klaim lagi → kembali `pending`.
- [ ] `/prosperity-expo`: pilih tipe peserta, kirim → halaman tiket dengan QR; _Download PDF ticket_ dan _Print_ (hanya tiket yang tercetak). Isian tetap ada bila validasi gagal.
- [ ] Chat (`/chat/customer`, seller `/chat/seller`): percakapan dengan toko berjudul nama toko; kirim teks dan foto; pesan kosong ditolak; centang dua saat sudah dibaca; di HP daftar dan percakapan bergantian dengan tombol kembali.
- [ ] Buka `/order/success/{id}` dari order yang **belum dibayar** → diarahkan ke "My Orders" dengan pesan pembayaran belum terkonfirmasi.
- [ ] Terminal `stripe listen` menampilkan `payment_intent.amount_capturable_updated` → `[204]`.
- [ ] Kartu ditolak → order tetap `incomplete`, tidak muncul di dashboard seller.
- [ ] Order yang tidak dibayar dibatalkan otomatis tiap jam oleh container `scheduler`; untuk langsung mencoba: `./vendor/bin/sail artisan orders:expire-unpaid --hours=0` (tanpa notifikasi ke customer).

## 4. Dashboard seller (S4, S5)

- [ ] **Approve** order → di Stripe Dashboard payment berstatus _Succeeded_ (captured), stok produk berkurang, customer dapat notifikasi + chat.
- [ ] Approve order yang stoknya tidak cukup → pesan error, Stripe tidak di-capture.
- [ ] **Reject** order → di Stripe _Canceled_, order `canceled`.
- [ ] Ubah status: assigned → on_delivery → delivered. Setiap perubahan = **satu** notifikasi + **satu** pesan chat dari seller ke customer.
- [ ] Hapus produk → hilang dari menu & cart, tetapi order lama tetap menampilkan nama produknya.
- [ ] Ubah nama bisnis → URL `/business/{slug}` lama tetap jalan.
- [ ] Edit profil bisnis dengan alamat dikosongkan → error validasi, **galeri tetap utuh**; upload file non-gambar ke galeri ditolak.
- [ ] Tampilan dashboard (desktop & HP 390px): sidebar/menu HP, badge order baru, Sign out berfungsi, tidak ada scroll horizontal.
- [ ] Menu: filter produk, toggle _On sale_ (tidak bisa saat toko belum disetujui), tambah/edit produk, kategori dan grup opsi (max choices kosong = tanpa batas).
- [ ] Profil toko: jam buka (hari libur = _Closed_, _Copy Monday_), kontak/link bisa ditambah-hapus, pin peta dari link Maps; simpan → tampil di halaman toko.
- [ ] Ulasan: filter _Needs a reply_, balas ulasan Google (tanpa notifikasi) dan ulasan customer (customer dapat notifikasi).
- [ ] Portal kurir `/partner/orders`: tab _To deliver / Delivered / All_, detail menampilkan alamat pickup + tujuan (tanpa payout), tombol _Picked up_ lalu _Delivered_, Sign out.

## 5. Panel admin (S1, D1, S8)

- [ ] Login `/admin` sebagai admin; customer/seller tidak bisa masuk.
- [ ] Semua menu terbuka tanpa error.
- [ ] Export (Business, Orders, Payouts, Revenue) bisa diunduh dari admin; URL export dibuka tanpa login → diarahkan ke login.
- [ ] Hapus Type yang dipakai bisnis → notifikasi "Cannot delete", bisnis aman.
- [ ] Hapus user yang punya order → ditolak.
- [ ] Hapus bisnis → masuk _Trashed_ (filter), bisa di-restore; force delete bisnis yang punya order ditolak.
- [ ] Confirm/Cancel Payment dari tabel Orders berjalan sama seperti di dashboard seller.
- [ ] Event check-in (Prosperity Expo → QR Check-In) dengan QR peserta → status `present`.
- [ ] Ubah status order dari admin lalu **Save** → notifikasi/chat dikirim dari akun support (superadmin), juga ke partner bila ada.
- [ ] Prosperity Expo → Sent Emails → pilih beberapa → _Send Selected Emails_ → muncul "N invitations queued"; email masuk ke `storage/logs/laravel.log` dan kolom _Sent_ terisi (`docker logs taste-of-indonesia-queue-1`).
- [ ] Dashboard admin: grafik traffic & heatmap tampil (label hari/jam, warna sesuai jumlah kunjungan).
- [ ] Tabel Orders & Businesses: badge status berwarna; _Order Business Revenue_ terbuka dan bisa diurutkan.
- [ ] `/sitemap.xml` berisi toko & berita terbit; `/robots.txt` menunjuk ke sitemap dengan domain dari `APP_URL`.

## 6. Lain-lain

- [ ] Halaman publik: home, direktori, detail bisnis, menu, news, events, Prosperity Expo.
- [ ] Chat customer ↔ seller: badge belum dibaca hilang setelah chat dibuka.
- [ ] Scraper Google Maps (opsional): butuh Chromium untuk Puppeteer (`sail npm install` tanpa `PUPPETEER_SKIP_DOWNLOAD`).

## Kalau ada yang salah

- Log: `storage/logs/laravel.log`
- Kembalikan DB: import file di `../db-backups/` atau dump asli `~/Downloads/rasaindonesia.dump` (lihat [DATABASE.md](DATABASE.md)).

## 7. Alur & tampilan baru (Fase 4)

- [ ] Home: pencarian → direktori; tombol _Use my location_ menampilkan toko terdekat (izinkan lokasi di browser).
- [ ] Home → _What's close by?_ (butuh Maps key): semua toko tampil di peta; dari jauh berupa lingkaran berangka, klik/zoom memecahnya jadi pin; nama toko baru muncul di zoom dekat; klik pin atau item di daftar samping → kartu (foto, rating, _Order online_/_View details_, _Directions_). _Use my location_ → titik biru + lingkaran radius, daftar urut terdekat; _Show all places_ mengembalikan semua.
- [ ] Direktori: filter tipe/kategori/kota/"Order online", _Top rated_, pagination; URL bisa dibagikan.
- [ ] Halaman toko: tab Menu / Info / Ulasan; `/business/{slug}/menu` lama → tab Menu. Pesan yang jelas bila toko belum bisa order online / sedang tutup.
- [ ] Tambah produk dengan opsi (wajib/maks pilihan) → cart drawer per toko → _Checkout_.
- [ ] Seller: dashboard menampilkan checklist sampai profil, lokasi, pengiriman dan produk lengkap; produk baru langsung dijual.
- [ ] Toko tanpa partner (mis. `geprek@demo.test`): order delivery hanya bisa _Accept, I'll deliver it_. Toko dengan partner (mis. `toko@demo.test`): _Accept order_ → order langsung _Courier assigned_ ke partnernya, customer melihat nama partner di tracking, partner (`courier@demo.test`) melihatnya di portal → _Picked up_ / _Delivered_. Admin → Orders → _Change partner_ untuk memindahkan ke partner lain; Business → tab _Delivery Setting_ → _Delivery partner_; Users → _New delivery partner_.
- [ ] Toko dikelola admin: Business → edit toko → _Delivery Setting_ → nyalakan _Managed by admin_ (lalu _Cabut Kepemilikan_ bila perlu tanpa pemilik) → toko tetap bisa dipesan, tidak muncul di `/claim-business`; order baru memunculkan notifikasi + email (Mailpit) ke setiap admin, tautannya membuka halaman order di admin dengan tombol _Accept order_ / _Reject_; accept → langsung ke partner toko.
- [ ] Business → _Assign Kepemilikan_ pada toko tanpa pemilik: cari akun lewat nama/email (admin dan akun yang sudah punya toko tidak muncul / ditolak) → toko terverifikasi, _Managed by admin_ mati, akun mendapat role seller + notifikasi.
- [ ] Titipan pickup: order pickup Martabak Malam (lokasi Minang Jaya) → `martabak@demo.test` _Accept order_ → `seller@demo.test` dapat notifikasi + email (Mailpit) "will be collected at your store"; sidebar _Pickups here_ (badge) menampilkan order tanpa harga → _Collected_ → status customer _Collected_, Martabak Malam dapat notifikasi "Order collected". Toko yang bukan lokasi pickup tidak melihat menu ini.
- [ ] Mobile (lebar ~390px): navbar, toko, cart drawer.

## 8. Kesiapan production (email, batas accept, invoice)

- [ ] `/login` → _Forgot password?_ → email masuk ke Mailpit → link membuka form password baru → login dengan password baru. Link yang sama dipakai lagi → "expired or already used". Email yang tidak terdaftar → pesan yang sama (tidak membocorkan akun).
- [ ] Kurir: _Forgot password?_ di `/partner/login` → setelah reset diarahkan ke login partner.
- [ ] Checkout sampai sukses → seller dapat notifikasi in-app + email "New order … to accept"; customer dapat email "Order … sent to …" dengan invoice PDF terlampir.
- [ ] Seller accept → email "… accepted order"; kurir di-assign → kurir dapat email "New delivery"; on delivery / delivered / cancelled → email ke customer.
- [ ] Dashboard seller, tracking dan halaman sukses menampilkan "Accept by …". Coba batas pendek: `./vendor/bin/sail artisan orders:expire-unaccepted --hours=0` → order dibatalkan, otorisasi kartu dilepas (cek di Stripe test dashboard), customer dapat email cancelled.
- [ ] Link _Invoice_ di My Orders / dashboard seller membuka PDF. Login sebagai customer lain → 403. URL lama `/storage/invoices/…` → 404.

## 9. Refund, payout, legal, demo

- [ ] Admin → _Orders_ → order `paid` → _Refund_ sebagian (mis. A$5) → customer dapat notifikasi + email "refund", tracking dan dashboard seller menampilkan baris refund, payout seller berkurang. Refund lagi melebihi sisa → ditolak.
- [ ] Order yang sudah di-accept lalu dibatalkan (admin set _Canceled_) → refund penuh otomatis (cek di Stripe test dashboard). Refund dari dashboard Stripe → `charge.refunded` lewat `stripe listen` → tercatat di order.
- [ ] Seller → _Payouts_: isi BSB + nomor rekening (spasi/strip boleh) → tampil tersamar. Admin → _Payouts_: widget _Stores owed_ → _Record payout_ (jumlah terisi otomatis) → status _Scheduled_ → _Mark as sent_ → seller dapat email + notifikasi, saldo "owed" berkurang.
- [ ] `/terms`, `/privacy`, `/refund-policy` tampil dengan label _Draft_ selama `LEGAL_*` kosong; isi `.env` → `sail artisan optimize:clear` → label hilang.
- [ ] Tanpa `GOOGLE_MAPS_API_KEY`: checkout delivery menampilkan input jalan + pilihan suburb, ongkir muncul ("· x km").
- [ ] Demo di DB terpisah (jangan `rasaindonesia`): buat DB `toi_demo` (root, beri grant ke `sail`), lalu `docker exec -u sail -e DB_DATABASE=toi_demo taste-of-indonesia-laravel.test-1 php artisan migrate:fresh --seed --seeder=DemoSeeder --force`. Akun `*@demo.test` / `Demo12345` (lihat README).
