# Dokumentasi internal — Taste of Indonesia

| Dokumen | Isi |
|---|---|
| [ARCHITECTURE.md](ARCHITECTURE.md) | Stack, peta direktori, model peran, alur bisnis/checkout/order (diagram), integrasi eksternal |
| [DATABASE.md](DATABASE.md) | Koneksi, ERD, kelompok tabel, kolom penting & JSON, aturan FK/cascade, index yang belum ada, seeder |
| [KNOWN-ISSUES.md](KNOWN-ISSUES.md) | Temuan keamanan, bug, integritas data, performa, dan tech debt, lengkap dengan lokasi file dan saran fix |
| [ROADMAP.md](ROADMAP.md) | Rencana bertahap merapikan proyek untuk portfolio |
| [LOCAL-TESTING.md](LOCAL-TESTING.md) | Checklist uji manual di lokal (Stripe test mode, webhook, akun) sebelum production |

Panduan untuk Claude Code ada di [../CLAUDE.md](../CLAUDE.md).

## Quick start (lokal)

```bash
./vendor/bin/sail up -d          # http://localhost:8080 · admin: /admin · MySQL: localhost:3307
./vendor/bin/sail artisan test
./vendor/bin/sail npm run build
```

Kalau setup dari nol: `composer install` (lewat image `laravelsail/php84-composer`), salin `.env`, `sail up -d`, import dump ke DB `rasaindonesia`, `sail artisan key:generate`, `sail artisan storage:link`, `sail npm install`.
