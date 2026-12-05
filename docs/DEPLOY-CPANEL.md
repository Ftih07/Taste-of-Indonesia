# Deploy ke shared hosting (cPanel)

Panduan memasang Taste of Indonesia di shared hosting cPanel (tanpa Docker, tanpa worker yang jalan terus). Spesifikasi yang jadi acuan: 5 GB disk, 1 GB RAM, 20 entry process, database dan email account dari cPanel.

Cara kerjanya di cPanel:

| Di lokal (Docker) | Di cPanel |
|---|---|
| container `laravel.test` | PHP dari cPanel (pilih versi di *Select PHP Version*) |
| container `queue` (`queue:work`) | cron `schedule:run` tiap menit yang juga mengosongkan queue (`QUEUE_WORKER_VIA_SCHEDULER=true`), jadi email terkirim paling lambat ±1 menit |
| container `scheduler` | cron yang sama |
| Mailpit | email account cPanel (SMTP) |
| `npm run build` | sudah dibuild di dalam zip, tidak perlu Node di server |

## 1. Syarat hosting

- **PHP 8.2 atau lebih baru** (disarankan 8.3), dengan extension: `ctype curl dom exif fileinfo filter gd iconv intl mbstring openssl pdo_mysql session simplexml sodium tokenizer xml xmlreader xmlwriter zip zlib`. Di cPanel: *Select PHP Version* → centang extension yang belum aktif.
- Opsi PHP (*Select PHP Version* → *Options*): `memory_limit = 256M`, `upload_max_filesize = 10M`, `post_max_size = 12M`, `max_execution_time = 60`.
- **MySQL 8 / MariaDB 10.6** atau lebih baru.
- **Terminal** di cPanel (atau SSH). Kalau tidak ada, lihat [Tanpa Terminal](#tanpa-terminal).
- Ruang disk: aplikasi ±140 MB setelah diekstrak, ditambah foto upload dan backup database.
- **Tidak didukung** di shared hosting: scraper ulasan Google Maps (butuh Node + Chromium). Halamannya akan menampilkan gagal; jalankan scraper dari lokal kalau perlu.

## 2. Persiapan di cPanel (sekali saja)

1. **Domain**: buat *Addon Domain* atau *Subdomain* dengan **Document Root** `taste-of-indonesia/public` (folder aplikasi **di luar** `public_html`, supaya `.env`, `vendor/` dan `storage/` tidak bisa dibuka dari browser). Kalau harus memakai domain utama (yang document root-nya `public_html`), lihat [Domain utama](#domain-utama).
2. **HTTPS**: *SSL/TLS Status* → jalankan AutoSSL untuk domain tadi. Stripe dan login butuh HTTPS.
3. **Database**: *MySQL Database Wizard* → buat database + user, beri **ALL PRIVILEGES**. Catat nama (diawali nama user cPanel), user dan password.
4. **Email**: *Email Accounts* → buat mis. `orders@domain-kamu`. Halaman *Connect Devices* akun itu menampilkan host SMTP (biasanya `mail.domain-kamu`, port 465 SSL). Supaya email tidak masuk spam, pastikan di *Email Deliverability* SPF dan DKIM berstatus valid.

## 3. Build dan upload

Di laptop (commit dulu, karena zip dibuat dari `HEAD`):

```bash
./vendor/bin/sail bash deploy/cpanel/build-release.sh
# → build/taste-of-indonesia-<commit>.zip (±32 MB): vendor produksi + aset Vite, tanpa tests/.env
```

Di cPanel *File Manager*: upload zip ke folder home (`/home/USER/`), klik kanan → *Extract* ke `/home/USER/taste-of-indonesia`, lalu hapus zip-nya.

Permission: folder `755`, file `644`; `storage/` dan `bootstrap/cache/` harus bisa ditulis PHP (biasanya sudah, karena PHP jalan sebagai user cPanel).

## 4. File `.env`

Salin [deploy/cpanel/env.production.example](../deploy/cpanel/env.production.example) menjadi `/home/USER/taste-of-indonesia/.env`, lalu isi semua `<…>`:

- `APP_URL` dengan `https://`, `APP_DEBUG=false`.
- Database, SMTP, Stripe **live** keys, Google Maps key, `LEGAL_*` (nama badan usaha, ABN, email, alamat; tanpa ini halaman legal tampil sebagai *Draft*).
- `APP_KEY` dibuat di langkah 5. **Simpan nilainya di tempat aman**: rekening bank seller dienkripsi dengan key ini. Kalau key hilang atau berganti, data rekening tidak bisa dibaca lagi.

## 5. Perintah pertama kali

Buka *Terminal* di cPanel:

```bash
cd ~/taste-of-indonesia
php -v                                   # pastikan 8.2+; kalau bukan, pakai path dari "which php" / ea-php83
php artisan key:generate --force         # hanya sekali, saat .env baru dibuat
php artisan storage:link                 # public/storage → storage/app/public (foto upload)
```

Lalu pilih satu:

**A. Pindah dari production lama (data asli).** Ekspor database lama, impor lewat *phpMyAdmin* ke database baru, lalu:

```bash
php artisan migrate --force              # menambah tabel/kolom baru ke data lama (refunds, payout, dll.)
php artisan invoices:make-private        # memindahkan invoice lama dari folder publik
```

Salin juga isi `storage/app/public` dari server lama (logo, foto produk, galeri) ke `~/taste-of-indonesia/storage/app/public`.

Sebelum cron dinyalakan, cek order lama yang masih menunggu (semuanya akan dibatalkan otomatis dan customernya dapat email):

```sql
SELECT o.id, o.order_number, o.created_at FROM orders o
JOIN payments p ON p.id = o.payment_id
WHERE o.delivery_status = 'waiting' AND p.status = 'pending';
```

**B. Instalasi baru (database kosong).**

```bash
php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force
```

Jangan pernah menjalankan `php artisan db:seed` tanpa `--class` (itu membuat akun lokal `admin@example.com / password`), `migrate:fresh` atau `db:wipe` di production.

Buat akun admin (A dan B):

```bash
php artisan users:make-admin kamu@domain-kamu --name="Nama Kamu"   # minta password; login di /admin
php artisan optimize                     # cache config, route, view, event
```

## 6. Cron

*Cron Jobs* di cPanel → tambah:

| Jadwal | Perintah |
|---|---|
| Setiap menit (`* * * * *`) | `cd /home/USER/taste-of-indonesia && php artisan schedule:run >> /dev/null 2>&1` |
| Setiap hari 03:00 (`0 3 * * *`) | `mkdir -p ~/backups && mysqldump --defaults-extra-file=$HOME/.my.cnf --single-transaction NAMA_DB \| gzip > ~/backups/toi-$(date +\%F).sql.gz && find ~/backups -name 'toi-*.sql.gz' -mtime +14 -delete` |

Ganti `php` dengan path PHP 8.2+ dari Terminal (`which php`) kalau perlu. Untuk backup, buat `~/.my.cnf` (permission `600`) supaya password tidak tertulis di cron:

```ini
[client]
user=cpaneluser_toi
password=PASSWORD_DATABASE
```

`schedule:run` menjalankan: kirim email/queue (tiap menit), `orders:expire-unaccepted` (15 menit), `orders:expire-unpaid` (jam), dan bersih-bersih harian (log traffic > 1 tahun, token reset, job gagal > 30 hari). Unduh backup ke laptop sesekali; backup di akun yang sama ikut hilang kalau akunnya bermasalah.

## 7. Layanan luar

- **Stripe** (live mode): *Developers → Webhooks* → endpoint `https://domain-kamu/stripe/webhook`, event `payment_intent.amount_capturable_updated`, `payment_intent.succeeded`, `payment_intent.canceled`, `charge.refunded`. Salin *Signing secret* ke `STRIPE_WEBHOOK_SECRET`.
- **Google Maps key**: batasi ke *HTTP referrer* `https://domain-kamu/*`.
- **Google login** (opsional): tambahkan redirect URI `https://domain-kamu/auth/google/callback`.

Setelah mengubah `.env`, jalankan `php artisan optimize` lagi.

## 8. Cek setelah deploy

- [ ] Home, direktori, halaman toko dan `/terms` terbuka lewat HTTPS; `/sitemap.xml` memakai domain baru.
- [ ] `https://domain-kamu/.env` dan `https://domain-kamu/storage/logs/laravel.log` **tidak** bisa dibuka (404/403).
- [ ] Login admin di `/admin`; *Forgot password?* mengirim email (cek folder spam).
- [ ] Order percobaan dengan kartu asli bernilai kecil: seller dapat email, accept → kartu ter-charge, lalu refund dari admin → uang kembali, email refund terkirim.
- [ ] Stripe → Webhooks menunjukkan respons 2xx.
- [ ] Setelah 2 menit: *Cron Jobs* berjalan (email order terkirim, tabel `jobs` kosong).

## Update versi baru

```bash
# lokal
./vendor/bin/sail bash deploy/cpanel/build-release.sh
```

Di server, ekstrak zip baru ke folder baru, pindahkan `.env` dan `storage/`, lalu tukar foldernya:

```bash
cd ~
unzip -q taste-of-indonesia-<commit>.zip -d toi-new
cp taste-of-indonesia/.env toi-new/
rm -rf toi-new/storage && cp -a taste-of-indonesia/storage toi-new/storage
cd toi-new && php artisan storage:link && php artisan migrate --force && php artisan optimize && cd ~
mv taste-of-indonesia toi-old && mv toi-new taste-of-indonesia
# cek situsnya; kalau aman: rm -rf toi-old taste-of-indonesia-<commit>.zip
```

Kalau ada masalah, kembalikan dengan menukar nama folder lagi (dan impor backup database bila migration sudah jalan).

## Domain utama

Kalau aplikasinya harus di domain utama (document root `public_html` tidak bisa diganti): tetap ekstrak aplikasi ke `~/taste-of-indonesia`, lalu ganti `public_html` dengan symlink ke folder `public` (backup isi `public_html` dulu):

```bash
mv ~/public_html ~/public_html.bak && ln -s ~/taste-of-indonesia/public ~/public_html
```

## Tanpa Terminal

Kalau cPanel tidak punya Terminal/SSH, jalankan perintah lewat *Cron Jobs*: buat cron "setiap menit" berisi misalnya `cd /home/USER/taste-of-indonesia && php artisan migrate --force >> storage/logs/deploy.log 2>&1`, tunggu satu menit, cek `storage/logs/deploy.log`, lalu **hapus cron itu**. `users:make-admin` butuh input password, jadi tanpa Terminal buat akunnya lewat `/register` dulu lalu jalankan `php artisan users:make-admin email@kamu` dengan cara yang sama.

## Kalau error

- Halaman 500: lihat `storage/logs/laravel-YYYY-MM-DD.log`.
- Setelah mengubah `.env` atau file: `php artisan optimize:clear && php artisan optimize`.
- Email tidak terkirim: cek tabel `jobs`/`failed_jobs`, cron `schedule:run`, dan setting SMTP.
- Order yang tidak di-accept tidak dibatalkan otomatis: `php artisan schedule:list`. Kalau ada *Has Mutex* yang tidak hilang (run sebelumnya terputus), `php artisan schedule:clear-cache`. Kunci ini juga kedaluwarsa sendiri dalam 10–30 menit.
- Batas shared hosting (1 GB RAM, 20 proses): export Excel yang sangat besar bisa lambat; filter per tanggal.
