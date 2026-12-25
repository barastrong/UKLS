# UKLS

Aplikasi top up game berbasis PHP dan MySQL.

## Struktur

- `admin/`, `user/`, `auth/` — halaman berdasarkan peran dan autentikasi.
- `app/` — bootstrap dan layout bersama.
- `assets/` — CSS, gambar, dan upload produk.
- `.env` — konfigurasi lokal dan kredensial (diabaikan git; salin dari `.env.example`).
- `storage/` — bukti pembayaran privat.
- `database/`, `tests/` — skema dan skrip pemeriksaan.

## Konfigurasi

Salin `.env.example` menjadi `.env`, lalu isi kredensial database dan email. `.env` diabaikan git dan diblokir dari akses web. Variabel lingkungan dengan nama yang sama tetap diutamakan.

- `UKLS_DB_HOST`, `UKLS_DB_USER`, `UKLS_DB_PASS`, `UKLS_DB_NAME` — koneksi database.

## Email dan tautan akun

Verifikasi email dan reset password memerlukan URL publik aplikasi serta pengirim yang valid. Atur di `.env`:

- `UKLS_APP_URL` — URL publik aplikasi, misalnya `https://contoh.ac.id/UKLS`. Wajib untuk transport `mail` dan `smtp`; pada transport `log`, tautan mengikuti host permintaan.
- `UKLS_MAIL_FROM` — alamat pengirim yang valid. Jika kosong, alamat email pada `UKLS_SMTP_USER` dipakai; fallback terakhir `no-reply@localhost`.
- `UKLS_MAIL_TRANSPORT` — `smtp` untuk pengiriman langsung ke server SMTP, `mail` untuk `mail()` PHP, atau `log` untuk menulis isi email ke `storage/mail`.
- `UKLS_SMTP_HOST` — hostname atau IP server SMTP.
- `UKLS_SMTP_PORT` — port SMTP, default `587`.
- `UKLS_SMTP_SECURE` — `tls` untuk STARTTLS, `ssl` untuk TLS langsung (biasanya port `465`), atau `none` untuk koneksi tanpa enkripsi. Default `tls`, kecuali port `465` memakai `ssl`.
- `UKLS_SMTP_USER` dan `UKLS_SMTP_PASS` — kredensial autentikasi SMTP. Jika diisi, server harus mendukung `AUTH LOGIN` atau `AUTH PLAIN`; kredensial tanpa enkripsi hanya diizinkan ke loopback. Kosongkan keduanya bila server SMTP lokal tidak memerlukan autentikasi.
- `UKLS_SMTP_CAFILE` — opsional, path berkas CA bundle untuk memverifikasi sertifikat TLS server. Isi bila PHP tidak memiliki CA store default, misalnya `C:/laragon/etc/ssl/cacert.pem` di Windows.

Host lokal memakai `log` secara default; host lain memakai `mail`. Pengiriman `mail` dan `smtp` ditolak bila `APP_URL` tidak valid agar tautan tidak mengikuti header Host. Saat SMTP gagal, tautan dicatat ke `storage/mail` sebagai cadangan dan kegagalan masuk log PHP. Di produksi, atur konfigurasi pengiriman dan batasi akses web ke `storage/`, `database/`, `config/`, `app/`, `tests/`, dan `.env`.

## Keamanan akun

Akun baru wajib memverifikasi email sebelum masuk. Tautan verifikasi berlaku 24 jam; tautan reset password berlaku 1 jam dan sekali pakai. Perubahan email atau password mengakhiri semua sesi dan menggugurkan tautan lama. Percobaan login, lupa password, kirim ulang verifikasi, dan pendaftaran dibatasi per akun dan per IP. Aksi admin dicatat di `admin_audit_log` dan dapat dilihat melalui menu Audit.
