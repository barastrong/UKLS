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

- `app_url` / `UKLS_APP_URL` — URL publik aplikasi, misalnya `https://contoh.ac.id/UKLS`. Wajib untuk transport `mail` dan `smtp`; pada transport `log`, tautan mengikuti host permintaan.
- `mail_from` / `UKLS_MAIL_FROM` — alamat pengirim yang valid. Jika kosong, alamat email pada `smtp_user` dipakai; fallback terakhir `no-reply@localhost`.
- `mail_transport` / `UKLS_MAIL_TRANSPORT` — `smtp` untuk pengiriman langsung ke server SMTP, `mail` untuk `mail()` PHP, atau `log` untuk menulis isi email ke `storage/mail`.
- `smtp_host` / `UKLS_SMTP_HOST` — hostname atau IP server SMTP.
- `smtp_port` / `UKLS_SMTP_PORT` — port SMTP, default `587`.
- `smtp_secure` / `UKLS_SMTP_SECURE` — `tls` untuk STARTTLS, `ssl` untuk TLS langsung (biasanya port `465`), atau `none` untuk koneksi tanpa enkripsi. Default `tls`, kecuali port `465` memakai `ssl`.
- `smtp_user` / `UKLS_SMTP_USER` dan `smtp_pass` / `UKLS_SMTP_PASS` — kredensial autentikasi SMTP. Jika diisi, server harus mendukung `AUTH LOGIN` atau `AUTH PLAIN`; kredensial tanpa enkripsi hanya diizinkan ke loopback. Kosongkan keduanya bila server SMTP lokal tidak memerlukan autentikasi.
- `smtp_cafile` / `UKLS_SMTP_CAFILE` — opsional, path berkas CA bundle untuk memverifikasi sertifikat TLS server. Isi bila PHP tidak memiliki CA store default, misalnya `C:/laragon/etc/ssl/cacert.pem` di Windows.

Host lokal memakai `log` secara default; host lain memakai `mail`. Pengiriman `mail` dan `smtp` ditolak bila `APP_URL` tidak valid agar tautan tidak mengikuti header Host. Saat SMTP gagal, tautan dicatat ke `storage/mail` sebagai cadangan dan kegagalan masuk log PHP. Di produksi, atur konfigurasi pengiriman dan batasi akses web ke `storage/`, `database/`, `config/`, `app/`, dan `tests/`.

## Keamanan akun

Akun baru wajib memverifikasi email sebelum masuk. Tautan verifikasi berlaku 24 jam; tautan reset password berlaku 1 jam dan sekali pakai. Perubahan email atau password mengakhiri semua sesi dan menggugurkan tautan lama. Percobaan login, lupa password, kirim ulang verifikasi, dan pendaftaran dibatasi per akun dan per IP. Aksi admin dicatat di `admin_audit_log` dan dapat dilihat melalui menu Audit.
