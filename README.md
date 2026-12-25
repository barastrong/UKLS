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

## Email dan tautan akun

Verifikasi email dan reset password memerlukan URL publik aplikasi serta pengirim yang valid. Atur di `config/config.local.php` atau variabel lingkungan:

- `app_url` / `UKLS_APP_URL` — URL publik aplikasi, misalnya `https://contoh.ac.id/UKLS`. Wajib untuk transport `mail`; pada transport `log`, tautan mengikuti host permintaan.
- `mail_from` / `UKLS_MAIL_FROM` — alamat pengirim yang valid (fallback `no-reply@localhost`).
- `mail_transport` / `UKLS_MAIL_TRANSPORT` — `mail` untuk `mail()` PHP atau `log` untuk menulis isi email ke `storage/mail`.

Host lokal memakai `log` secara default; host lain memakai `mail`. Pengiriman `mail` ditolak bila `APP_URL` tidak valid agar tautan tidak mengikuti header Host. Di produksi, atur ketiga nilai tersebut dan batasi akses web ke `storage/`, `database/`, `config/`, `app/`, dan `tests/`.

## Keamanan akun

Akun baru wajib memverifikasi email sebelum masuk. Tautan verifikasi berlaku 24 jam; tautan reset password berlaku 1 jam dan sekali pakai. Perubahan email atau password mengakhiri semua sesi dan menggugurkan tautan lama. Percobaan login, lupa password, kirim ulang verifikasi, dan pendaftaran dibatasi per akun dan per IP. Aksi admin dicatat di `admin_audit_log` dan dapat dilihat melalui menu Audit.
