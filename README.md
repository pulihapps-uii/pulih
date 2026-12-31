# PULIH

PULIH adalah aplikasi web jadwal kontrol pasien untuk fasilitas kesehatan, dibuat dengan Laravel 13.

- **Admin** (petugas) masuk dengan akun Google faskes, mendaftarkan pasien, mengatur jadwal kontrol, dan mengirim reminder lewat email.
- **Pasien** masuk dengan Nama Lengkap dan Tanggal Lahir, lalu melihat jadwal dan riwayat kontrolnya.

Tampilan dari frontend belum ada di kode ini. Di laptop, halaman yang belum punya tampilan menampilkan data JSON atau teks polos.

## Kebutuhan

- PHP 8.4.1 atau lebih baru, dengan ekstensi `pdo_mysql` (aplikasi) dan `pdo_sqlite` (test)
- Composer
- Node.js 20 atau lebih baru, beserta npm (untuk tampilan)
- MySQL atau MariaDB (di laptop: dari XAMPP)

Cek dengan `php -v` dan `composer -V`. Yang dipakai adalah PHP di terminal. Kalau PHP bawaan XAMPP lebih lama dari 8.4.1, pasang PHP yang lebih baru dan pakai XAMPP untuk MySQL saja.

## Menjalankan di laptop (XAMPP)

1. Di XAMPP, jalankan **Apache** (untuk phpMyAdmin) dan **MySQL**.
2. Di folder proyek, pasang dependensi, lalu bangun tampilan:

        composer install
        npm install
        npm run build

    Jalankan `npm run build` lagi setiap kali CSS atau JavaScript berubah.

3. Salin file pengaturan, hanya bila `.env` belum ada. Di Windows pakai `copy`, bukan `cp`.

        cp .env.example .env
        php artisan key:generate

4. Pastikan isi database di `.env` seperti ini (bawaan XAMPP, password root kosong):

        DB_CONNECTION=mysql
        DB_HOST=127.0.0.1
        DB_PORT=3306
        DB_DATABASE=pulih_v2
        DB_USERNAME=root
        DB_PASSWORD=

5. Isi database (lihat bagian berikutnya).
6. Jalankan aplikasi, lalu buka `http://localhost:8000`:

        php artisan serve

### Masuk sebagai Admin tanpa Google

Untuk uji di laptop, ubah dua baris ini di `.env`:

    PULIH_LOCAL_OAUTH_SIMULATOR=true
    ADMIN_ALLOWED_EMAIL_DOMAINS=puskesmaspulih.go.id

Domain itu dipakai admin contoh di database. Lalu buka `http://localhost:8000/admin/auth/google`.

### Email dan token API

Dengan `MAIL_MAILER=log` (bawaan), email tidak benar-benar terkirim, hanya ditulis ke `storage/logs`. Cara mengirim sungguhan ada di komentar `.env.example`.

Untuk memakai API, isi `API_TOKEN_ADMIN` dan `API_TOKEN_BACA` di `.env` dengan dua nilai acak yang berbeda. Perintah ini membuat satu nilai:

    php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"

## Mengisi database

Pilih salah satu. Semua data contoh fiktif.

**Cara 1: impor lewat phpMyAdmin.** Buka `http://localhost/phpmyadmin`, tab **Import**, pilih `database/pulih_v2.sql`, lalu **Go**. Database `pulih_v2` dibuat otomatis. Kalau sudah ada, database itu harus kosong.

**Cara 2: migrasi dan seeder.** Buat database kosong bernama `pulih_v2` di phpMyAdmin, lalu:

    php artisan migrate --seed

Tanggal jadwal di file SQL tetap (dibuat 16 Desember 2026), jadi lama-lama jadwalnya sudah lewat. Untuk data dengan jadwal mendatang, jalankan perintah ini. **Semua isi database dihapus dulu.**

    php artisan migrate:fresh --seed

## Ganti atau batal jadwal oleh pasien

Dari halaman detail jadwal, pasien bisa mengajukan ganti tanggal dan jam, atau pembatalan, dan menariknya selama belum diputuskan. Jadwal tidak berubah sampai admin menyetujui di halaman **Jadwal Kontrol**. Setelah diputuskan, pasien mendapat email, dan email itu tercatat di **Reminder Email**.

Fitur ini memakai tabel baru. Di database yang sudah berisi data, jalankan sekali: `php artisan migrate` (di Docker: `docker compose exec frontend php artisan migrate --force`).

## Menjalankan test

    php artisan test

Test memakai SQLite di memori, jadi database MySQL tidak tersentuh dan XAMPP tidak perlu menyala. Kerjakan dulu langkah 2 dan 3 di atas: tanpa `.env` dan `APP_KEY`, sebagian test gagal.

## API Jadwal Kontrol (hanya lokal dan testing)

Alamat dasar: `http://localhost:8000/api/jadwal` (jalankan `php artisan serve`).
Header: `Authorization: Bearer <token>`, isi token dari `.env` (`API_TOKEN_ADMIN`, `API_TOKEN_BACA`).
Untuk POST dan PUT tambahkan `Content-Type: application/json`.
Route ini tidak aktif di production. Batasnya 60 permintaan per menit per IP.

| Metode | Alamat | Fungsi | Berhasil |
|---|---|---|---|
| GET | `/api/jadwal` | semua jadwal, 15 per halaman (`?page=2` untuk berikutnya) | 200 |
| GET | `/api/jadwal?id=1` | satu jadwal | 200 |
| POST | `/api/jadwal` | tambah (token admin) | 201 |
| PUT | `/api/jadwal?id=1` | ubah (token admin) | 200 |
| DELETE | `/api/jadwal?id=1` | hapus (token admin) | 200 |

Body POST:

    {"id_pasien": 1, "tanggal_kontrol": "2027-01-10", "waktu_kontrol": "09:00", "poli_layanan": "Poli Umum"}

Validasi sama dengan form admin:

- `id_pasien` harus ada.
- `tanggal_kontrol` berformat YYYY-MM-DD dan `waktu_kontrol` HH:MM. Waktunya belum lewat.
- Pasien belum punya jadwal terjadwal di tanggal dan jam yang sama.
- `poli_layanan` wajib, maksimal 100 karakter.
- `catatan` opsional, maksimal 2000 karakter.

`id_admin` diambil dari data pasien dan status selalu `scheduled`. Keduanya diabaikan bila dikirim.

Body PUT:

    {"tanggal_kontrol": "2027-01-12", "waktu_kontrol": "10:00", "poli_layanan": "Poli Umum", "catatan": "Bawa buku kontrol"}

- Validasi sama dengan form ubah jadwal. `tanggal_kontrol`, `waktu_kontrol`, dan `poli_layanan` wajib dikirim.
- `catatan` yang tidak dikirim atau kosong akan dihapus.
- `id_pasien`, `id_admin`, dan `status` tidak bisa diubah.
- Hanya jadwal berstatus `scheduled` yang bisa diubah. Selain itu 409.

DELETE menghapus jadwal `scheduled` atau `cancelled`. Jadwal `completed` (riwayat pasien) dan jadwal yang sudah punya reminder ditolak (409).

`id` yang kosong atau bukan angka dibalas 400, dan `id` yang tidak ada dibalas 404.

Kode status: 200, 201, 400, 401, 403, 404, 405, 409, 422, 429, 500.

## Pengaturan di server

Di `.env` server, wajib:

    APP_ENV=production
    APP_DEBUG=false

`APP_DEBUG=true` di server akan menampilkan detail error, termasuk potongan kode dan query database, kepada pengunjung.

Sesuaikan juga:

- `APP_URL`: alamat asli aplikasi (https), yaitu `https://app.pulih.my.id`.
- `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`: milik server, dengan password yang kuat.
- `PULIH_LOCAL_OAUTH_SIMULATOR=false`.
- `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET`. Daftarkan `APP_URL` + `/admin/auth/google/callback` sebagai redirect URI di Google Cloud Console.
- `ADMIN_ALLOWED_EMAIL_DOMAINS`: domain email faskes yang sebenarnya.
- `MAIL_*` (atau `EMAILJS_*`) agar email benar-benar terkirim.

Arahkan web server ke folder `public/`, dan pastikan `storage/` serta `bootstrap/cache/` bisa ditulis. Lalu:

    composer install --no-dev --optimize-autoloader
    npm install
    npm run build
    php artisan key:generate
    php artisan migrate --force
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache

- `key:generate` cukup sekali, saat pertama kali dipasang.
- Setelah mengubah `.env`, jalankan lagi `config:cache` dan `route:cache`.
- Jangan impor `pulih_v2.sql` atau menjalankan seeder di server, karena isinya data contoh. Jangan jalankan `migrate:fresh`, karena menghapus semua data.
- `npm run build` wajib. Tanpa hasil build, halaman tidak bisa dibuka.
