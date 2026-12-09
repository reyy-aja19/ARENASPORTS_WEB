# ArenaSports

ArenaSports adalah aplikasi web penyewaan lapangan olahraga berbasis Laravel. Aplikasi ini mendukung alur pengguna untuk mencari venue/lapangan, melakukan booking, pembayaran, serta pengelolaan operasional oleh admin/venue admin.

## Fitur Utama

- Autentikasi pengguna: daftar/login dengan email & password, serta login/daftar dengan Google.
- Pencarian venue dan detail lapangan.
- Booking lapangan dengan pengecekan ketersediaan slot.
- Pembayaran booking (termasuk integrasi Midtrans sesuai konfigurasi).
- Perpanjangan booking (sesuai aturan metode pembayaran yang berlaku).
- Open Match / Event.
- Reward/poin dan penukaran reward.
- Dashboard admin untuk pengelolaan venue, lapangan, booking, pembayaran, dan data operasional.

## Tech Stack

- PHP / Laravel
- MySQL / MariaDB
- Blade + Bootstrap / CSS custom
- JavaScript

## Persiapan Lokal

1. Install dependency PHP:
   ```bash
   composer install
   ```
2. Salin environment:
   ```bash
   cp .env.example .env
   ```
   (Windows PowerShell: `Copy-Item .env.example .env`)
3. Generate app key:
   ```bash
   php artisan key:generate
   ```
4. Atur koneksi database di `.env`, lalu jalankan migrasi:
   ```bash
   php artisan migrate
   ```
5. (Opsional) buat symbolic link storage:
   ```bash
   php artisan storage:link
   ```
6. Jalankan aplikasi:
   ```bash
   php artisan serve
   ```

## Catatan Login/Register

- Login dan register mendukung **Email + Password**, **WhatsApp OTP**, dan **Google**.
- Registrasi email **hanya menerima Gmail** (`@gmail.com`). Domain lain atau typo seperti `@gmoil.com`, `@gmial.com`, dan `@gmail.co` akan ditolak dengan pesan validasi yang jelas.
- Email dinormalisasi menjadi huruf kecil dan tidak boleh duplikat. Jika email sudah terdaftar, pengguna diarahkan untuk login atau memakai email lain.
- Password minimal **8 karakter**.
- Nomor HP pada pendaftaran bersifat **opsional**, tetapi disarankan diisi agar pengelola venue mudah menghubungi jika ada kendala booking.

## Notifikasi & Queue

- Notifikasi in-app disimpan melalui channel `database`.
- Push notification mobile memakai **Firebase Cloud Messaging (HTTP v1)** dan hanya dikirim ke akun dengan role `user`.
- Kredensial Firebase dibaca dari environment (tidak di-hardcode):
  - `FIREBASE_PROJECT_ID`
  - `FIREBASE_CREDENTIALS` (path file service account yang di-mount)
  - `FIREBASE_API_KEY`
- Jalankan queue worker agar notifikasi terkirim:
  ```bash
  php artisan queue:work database --queue=default --sleep=3 --tries=3 --timeout=120
  ```
- Scheduler untuk pengingat booking (sekitar H-60 menit):
  ```bash
  php artisan schedule:run
  ```
  Dijalankan setiap menit melalui cron/Task Scheduler di server.

## Pencarian Lokasi (Geocoding)

- Form pengajuan venue dan edit venue memakai pencarian lokasi untuk mengisi latitude/longitude.
- Endpoint internal: `/api/venue-geocoding/search` (butuh login, di-throttle).
- Sumber data: **Nominatim/OpenStreetMap** dengan fallback **Photon**, serta fallback langsung dari browser bila server tidak dapat menjangkau layanan peta.
- Hasil pencarian dapat diklik untuk mengisi koordinat dan alamat venue secara otomatis.
- Jika alamat tidak ditemukan, pengguna tetap dapat menandai titik langsung pada peta atau memakai tombol **Lokasi Saya**.

## Konfigurasi Penting (Opsional)

Sesuaikan nilai di `.env` sesuai kebutuhan:

- Database: `DB_*`
- Google OAuth: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`
- Midtrans: `MIDTRANS_*`
- Firebase/FCM: `FIREBASE_PROJECT_ID`, `FIREBASE_CREDENTIALS`, `FIREBASE_API_KEY`
- Queue: `QUEUE_CONNECTION=database`
- Mail/WhatsApp/layanan lain sesuai konfigurasi project

## Lisensi

Project ini dikembangkan untuk kebutuhan internal/proyek ArenaSports.
