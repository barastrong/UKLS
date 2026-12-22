# UKLS

Aplikasi top up game berbasis PHP dan MySQL.

## Struktur

- `admin/`, `user/`, `auth/` — halaman berdasarkan peran dan autentikasi.
- `app/` — bootstrap dan layout bersama.
- `assets/` — CSS, gambar, dan upload produk.
- `config/` — konfigurasi lokal (`config.local.php`, diabaikan git).
- `storage/` — bukti pembayaran privat.
- `database/`, `tests/` — skema dan skrip pemeriksaan.

## Konfigurasi

Buat `config/config.local.php` yang mengembalikan array `host`, `user`, `pass`, dan `name`. Nilai juga dapat diberikan melalui variabel lingkungan `UKLS_DB_HOST`, `UKLS_DB_USER`, `UKLS_DB_PASS`, dan `UKLS_DB_NAME`.
