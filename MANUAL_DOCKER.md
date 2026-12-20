# Manual Docker PULIH

Panduan memahami setup Docker PULIH: web server, storage server, dan database server.
Semua file yang dibahas ada di branch **`docker-setup`**.

**Isi**

1. [Gambaran besar](#1-gambaran-besar)
2. [Istilah yang wajib paham](#2-istilah-yang-wajib-paham)
3. [Letak file](#3-letak-file)
4. [Web server (`frontend`)](#4-web-server-frontend)
5. [Storage server (`storage`)](#5-storage-server-storage)
6. [Database server (`db`)](#6-database-server-db)
7. [Container pendukung](#7-container-pendukung)
8. [Kalau salah satu mati](#8-kalau-salah-satu-mati)
9. [Apa yang perlu diganti](#9-apa-yang-perlu-diganti)
10. [Pasang di laptop baru](#10-pasang-di-laptop-baru)
11. [Perintah harian](#11-perintah-harian)
12. [Kalau ada masalah](#12-kalau-ada-masalah)
13. [Kalau ditanya saat presentasi](#13-kalau-ditanya-saat-presentasi)

---

## 1. Gambaran besar

Ada 3 server utama. Masing-masing satu container, hidup dan mati sendiri-sendiri.

| Server | Nama container | Tugas | Alamat di laptop |
|---|---|---|---|
| Web server | `frontend` | Menampilkan halaman dan menjalankan Laravel | http://localhost:8080 |
| Storage server | `storage` | Menyimpan dan mengirim foto, logo, icon | http://localhost:8082/icons/logo.svg |
| Database server | `db` | Menyimpan data pasien, jadwal, admin | tidak dibuka ke luar, lihat lewat phpMyAdmin |

Ditambah 2 container pendukung:

| Container | Tugas | Alamat |
|---|---|---|
| `tunnel` | Menghubungkan laptop ke internet lewat Cloudflare | https://app.pulih.my.id |
| `phpmyadmin` | Melihat isi database lewat browser | http://localhost:8081 |

```mermaid
flowchart LR
    U[Pengunjung] --> CF[Cloudflare] --> T[tunnel]
    T --> F[frontend<br/>web server]
    F -->|data| D[(db<br/>database server)]
    F -->|foto, logo, icon| S[storage<br/>storage server]
    P[phpmyadmin] --> D
```

Contoh saat orang membuka `app.pulih.my.id/login`:

1. Cloudflare meneruskan permintaan ke container `tunnel`.
2. `tunnel` meneruskan ke `frontend`.
3. `frontend` membuat halaman HTML, lalu browser menampilkannya.
4. Browser meminta logo dan icon. `frontend` mengambilkannya dari `storage`.
5. Saat tombol Masuk ditekan, barulah `frontend` bertanya ke `db`.

Jadi halaman login bisa tampil tanpa `db`, dan bisa dipakai tanpa `storage`.

---

## 2. Istilah yang wajib paham

| Istilah | Artinya | Contoh di PULIH |
|---|---|---|
| **Image** | Cetakan yang siap dijalankan | `pulih-frontend`, `mysql:8.0` |
| **Container** | Image yang sedang jalan | `pulih-frontend-1` |
| **Dockerfile** | Resep membuat image | Memasang nginx, PHP, Laravel |
| **docker-compose.yml** | Daftar semua container dan pengaturannya | 5 container PULIH |
| **Volume** | Penyimpanan yang tidak hilang walau container dihapus | `db_data`, `foto` |
| **Port** | Pintu masuk | `8080:80` = port 8080 laptop ke port 80 container |
| **Network** | Jaringan antar-container. Saling panggil pakai nama | `frontend` memanggil `db` dan `storage` |
| **Build** | Membuat image dari Dockerfile | `docker compose build` |

Yang paling sering bikin bingung:

- **Container boleh dihapus, volume jangan.** Data ada di volume.
- **Kode disalin saat build.** Mengubah kode tidak mengubah web yang sedang jalan sampai di-build ulang.

---

## 3. Letak file

```text
pulih/                          (branch docker-setup)
├── docker-compose.yml          daftar semua container
├── Dockerfile                  resep image frontend dan storage
├── .env                        password dan token (RAHASIA, tidak masuk git)
├── .env.example                contoh isi .env
├── docker/
│   ├── nginx/
│   │   ├── frontend.conf       aturan web server
│   │   └── storage.conf        aturan storage server
│   └── icons/
│       └── logo.svg            logo, disajikan oleh storage
├── database/
│   └── pulih_v2.sql            isi awal database
├── bootstrap/app.php           pesan saat database mati
├── app/, routes/, config/      kode Laravel (backend)
└── resources/views/            DITIMPA oleh branch frontend saat build
```

Kode datang dari branch yang berbeda:

| Branch | Isi |
|---|---|
| `backend` | Kode Laravel: controller, model, route |
| `frontend` | Tampilan: Blade, CSS, JS |
| `docker-setup` | Kode backend + semua file Docker. **Docker dijalankan dari sini** |
| `main` | Dokumen, termasuk manual ini |

Branch `frontend` tidak perlu di-merge. Saat build, Docker mengambilnya langsung dari GitHub.

---

## 4. Web server (`frontend`)

Isinya tiga hal dalam satu container:

- **nginx**: menerima permintaan dari browser.
- **PHP-FPM**: menjalankan kode PHP.
- **Laravel**: aplikasinya.

nginx tidak bisa menjalankan PHP sendiri, jadi ia mengoper file `.php` ke PHP-FPM.

### Pengaturan di `docker-compose.yml`

```yaml
frontend:
  build: { <<: *build, target: frontend }
  restart: unless-stopped
  ports: ["8080:80"]
  env_file: .env
  environment:
    DB_HOST: db
    SESSION_DRIVER: file
    CACHE_STORE: file
    QUEUE_CONNECTION: sync
    APP_DEBUG: "false"
  volumes:
    - foto:/var/www/storage/app/public
  networks:
    default:
      aliases: [web]
```

| Baris | Artinya |
|---|---|
| `build ... target: frontend` | Pakai bagian `frontend` di Dockerfile |
| `restart: unless-stopped` | Kalau crash, hidup lagi sendiri. Kalau sengaja dimatikan, tetap mati |
| `ports: 8080:80` | Buka `localhost:8080` untuk masuk ke container |
| `env_file: .env` | Ambil password dan pengaturan dari `.env` |
| `DB_HOST: db` | Alamat database adalah nama container-nya, `db` |
| `SESSION_DRIVER: file` | Session login disimpan di file, bukan database. **Ini yang membuat web tetap tampil saat db mati** |
| `CACHE_STORE`, `QUEUE_CONNECTION` | Sama: tidak menumpang ke database |
| `APP_DEBUG: "false"` | Detail error tidak dipamerkan ke pengunjung |
| `foto:/var/www/...` | Volume foto, dipakai bersama `storage` |
| `aliases: [web]` | Nama panggilan kedua. Cloudflare sudah diatur ke `http://web:80` |

Nilai di `environment` selalu mengalahkan nilai di `.env`.

### Resepnya di `Dockerfile`

**Bagian 1: membangun CSS dan JS**

```dockerfile
FROM node:22-alpine AS assets
WORKDIR /fe
COPY --from=frontend_src . .
RUN npm install && npm run build
```

`frontend_src` adalah branch `frontend` di GitHub. Hasil build dipakai bagian 2 dan 3,
lalu Node.js-nya dibuang supaya image kecil.

**Bagian 2: container frontend**

```dockerfile
FROM php:8.4-fpm AS frontend
RUN apt-get update && apt-get install -y nginx git unzip \
    && docker-php-ext-install pdo_mysql \
    && rm /etc/nginx/sites-enabled/default
```

Mulai dari PHP 8.4, pasang nginx, lalu pasang `pdo_mysql` supaya PHP bisa bicara dengan MySQL.

```dockerfile
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www
COPY . .
COPY --from=frontend_src resources/views resources/views
COPY --from=assets /fe/public/build public/build
COPY docker/nginx/frontend.conf /etc/nginx/conf.d/default.conf
```

Ambil Composer, salin kode Laravel, timpa tampilannya dengan Blade dari branch `frontend`,
lalu salin CSS/JS dan aturan nginx.

```dockerfile
RUN find resources/views -name '*.php' -exec perl -0pi -e \
    's{(brand-mark[^>]*>\s*)<svg.*?</svg>}{$1<img src="/icons/logo.svg" width="24" alt="Logo">}gs' {} +
```

Logo di Blade aslinya ditempel langsung di HTML. Baris ini menggantinya dengan gambar
`/icons/logo.svg`, supaya logo benar-benar datang dari storage.

```dockerfile
RUN composer install --no-dev --optimize-autoloader && chown -R www-data storage bootstrap/cache
CMD ["sh", "-c", "php-fpm -D && exec nginx -g 'daemon off;'"]
```

Pasang library Laravel, beri izin tulis, lalu jalankan PHP-FPM dan nginx.

### Aturan nginx: `docker/nginx/frontend.conf`

```nginx
resolver 127.0.0.11 valid=5s;
set $storage http://storage;
```

`127.0.0.11` adalah "buku alamat" milik Docker. Karena alamat storage ditaruh di variabel,
nginx baru mencarinya saat dibutuhkan. Tanpa ini, nginx **gagal start** kalau storage mati.

```nginx
location ~ ^/(storage|icons)/|\.(woff2?)$ {
    proxy_pass $storage;
    proxy_connect_timeout 2s;
}
```

Alamat yang diawali `/storage/` atau `/icons/`, dan file font icon (`.woff`, `.woff2`),
diambil dari container `storage`.

```nginx
location / {
    try_files $uri /index.php?$query_string;
}
```

Kalau filenya ada (misalnya CSS), kirim langsung. Kalau tidak ada, serahkan ke Laravel.

```nginx
location ~ \.php$ {
    ...
    fastcgi_pass 127.0.0.1:9000;
}
```

File PHP dioper ke PHP-FPM di port 9000, di container yang sama.

### Pesan saat database mati: `bootstrap/app.php`

```php
$exceptions->render(function (QueryException $e, Request $request) {
    if ((int) $e->getCode() !== 2002 || $request->expectsJson()) {
        return null;
    }
    ...
    return redirect()->route($request->is('admin*') ? 'admin.login' : 'patient.login')
        ->withInput()
        ->with('error', 'Data sedang tidak tersedia. Silakan coba beberapa saat lagi.');
});
```

Kode `2002` artinya "tidak bisa menghubungi MySQL". Daripada error 500, pengunjung dibawa ke
halaman login dengan pesan. Error lain tetap dibiarkan tampil sebagai error, supaya bug tidak tersembunyi.

---

## 5. Storage server (`storage`)

Container nginx kecil yang tugasnya hanya mengirim file.

### Di `docker-compose.yml`

```yaml
storage:
  build: { <<: *build, target: storage }
  restart: unless-stopped
  ports: ["127.0.0.1:8082:80"]
  volumes:
    - foto:/files/storage
```

`127.0.0.1` di depan port artinya hanya bisa dibuka dari laptop ini, tidak dari jaringan luar.
Pengunjung tetap bisa melihat foto karena diambilkan oleh `frontend`.

### Di `Dockerfile`

```dockerfile
FROM nginx:alpine AS storage
COPY docker/nginx/storage.conf /etc/nginx/conf.d/default.conf
COPY docker/icons /files/icons
COPY --from=assets /fe/public/build/assets /files/build/assets
RUN mkdir /files/storage && chown 33:33 /files/storage
```

`33` adalah nomor user `www-data`, yaitu user yang menjalankan Laravel. Dengan begitu Laravel
boleh menulis foto ke volume yang sama.

### Aturan nginx: `docker/nginx/storage.conf`

```nginx
root /files;
add_header Cache-Control no-store;
```

Semua file ada di folder `/files`. `no-store` melarang browser menyimpan salinan, supaya saat
storage mati gambarnya langsung hilang.

### File apa disimpan di mana

| Jenis | Taruh di | Alamat di web | Perlu build ulang? |
|---|---|---|---|
| Foto | volume `foto` | `/storage/nama.jpg` | Tidak |
| Logo dan icon gambar | `docker/icons/` | `/icons/nama.svg` | Ya |
| Font icon (Bootstrap Icons) | otomatis dari hasil build | `/build/assets/...woff2` | Otomatis |

Menambah foto:

```zsh
docker compose cp foto.jpg frontend:/var/www/storage/app/public/
```

Memakainya di Blade (branch `frontend`):

```blade
<img src="{{ asset('storage/foto.jpg') }}" alt="Foto">
<img src="{{ asset('icons/logo.svg') }}" alt="Logo">
```

---

## 6. Database server (`db`)

MySQL 8.0 dengan database bernama `pulih_v2`.

```yaml
db:
  image: mysql:8.0
  restart: unless-stopped
  environment:
    MYSQL_DATABASE: pulih_v2
    MYSQL_USER: ${DB_USERNAME}
    MYSQL_PASSWORD: ${DB_PASSWORD}
    MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASSWORD}
  volumes:
    - db_data:/var/lib/mysql
    - ./database/pulih_v2.sql:/docker-entrypoint-initdb.d/pulih_v2.sql:ro
```

| Baris | Artinya |
|---|---|
| `image: mysql:8.0` | Pakai image resmi, tidak perlu Dockerfile |
| `${DB_PASSWORD}` | Nilainya diambil dari `.env` |
| `db_data:/var/lib/mysql` | Data disimpan di volume, aman walau container dihapus |
| `pulih_v2.sql:...initdb.d/` | Isi awal, di-import otomatis |

Tidak ada `ports`, jadi database tidak bisa diakses dari luar Docker. Ini disengaja demi keamanan.

> **Penting.** Import `pulih_v2.sql` dan pembuatan password **hanya terjadi sekali**, yaitu saat
> `db_data` masih kosong. Mengubah file SQL atau password di `.env` setelah itu tidak mengubah
> database yang sudah ada.

Tabel utama:

| Tabel | Isi |
|---|---|
| `admins` | Petugas |
| `patients` | Data pasien |
| `patient_accounts` | Status akun pasien |
| `control_schedules` | Jadwal dan riwayat kontrol |
| `email_reminders` | Email pengingat |

Melihat isinya: buka http://localhost:8081, login dengan `DB_USERNAME` dan `DB_PASSWORD` dari `.env`.

---

## 7. Container pendukung

**`tunnel`** membuat web di laptop bisa dibuka dari internet tanpa hosting. Tokennya dari `.env`
(`CF_TUNNEL_TOKEN`). Alamat tujuannya diatur di dashboard Cloudflare: `app.pulih.my.id` ke
`http://web:80`. Laptop harus menyala dan terhubung internet.

**`phpmyadmin`** adalah tampilan untuk database. `PMA_HOST: db` memberi tahu di mana databasenya.

---

## 8. Kalau salah satu mati

| Dimatikan | Yang terjadi | Kenapa |
|---|---|---|
| `db` | Halaman login tampil, tapi tidak bisa masuk. Muncul "Data sedang tidak tersedia" | Session tidak disimpan di database, dan error koneksi ditangkap di `bootstrap/app.php` |
| `storage` | Foto, logo, dan icon hilang. Login tetap bisa | nginx tetap jalan karena alamat storage ada di variabel |
| `frontend` | Web tidak bisa dibuka (502). `db` dan `storage` tetap hidup | Semua halaman lewat `frontend` |
| `tunnel` | `app.pulih.my.id` error 1033, tapi `localhost:8080` tetap jalan | Hanya jalur internetnya yang putus |

Kuncinya: di `docker-compose.yml` **tidak ada `depends_on`**, jadi tidak ada container yang
menunggu atau ikut mati karena container lain.

Cara mencoba:

```zsh
docker compose stop db
docker compose start db
```

Ganti `db` dengan `storage` atau `frontend`. Bisa juga klik tombol stop/start di Docker Desktop.

Catatan: beberapa gambar kecil, misalnya tombol menu di HP, tetap muncul saat storage mati
karena masih ditempel langsung di kode Blade.

---

## 9. Apa yang perlu diganti

### Isi `.env`

| Nama | Untuk apa | Kapan diganti |
|---|---|---|
| `APP_KEY` | Kunci enkripsi Laravel | Dibuat sekali per server |
| `APP_URL` | Alamat web | Kalau domain berubah |
| `DB_USERNAME` | User database. **Jangan `root`**, MySQL akan gagal start | Saat pasang pertama |
| `DB_PASSWORD` | Password user database | Saat pasang pertama |
| `DB_ROOT_PASSWORD` | Password root MySQL | Saat pasang pertama |
| `CF_TUNNEL_TOKEN` | Token Cloudflare Tunnel | Kalau tunnel diganti |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Login admin lewat Google | Wajib diisi supaya admin bisa login |
| `ADMIN_ALLOWED_EMAIL_DOMAINS` | Domain email yang boleh jadi admin | Sesuai kebutuhan |

Setelah mengubah `.env`, jalankan `docker compose up -d`.
**Jangan pernah commit `.env` ke git**, isinya password.

### Mau mengubah sesuatu, ke mana?

| Mau apa | Ubah di mana | Lalu jalankan |
|---|---|---|
| Tampilan, CSS, JS | Branch `frontend`, lalu push ke GitHub | `docker compose up -d --build` |
| Logika Laravel | `app/`, `routes/` di `docker-setup` | `docker compose up -d --build` |
| Logo | Timpa `docker/icons/logo.svg` | `docker compose up -d --build` |
| Aturan web server | `docker/nginx/frontend.conf` | `docker compose up -d --build` |
| Aturan storage | `docker/nginx/storage.conf` | `docker compose up -d --build` |
| Port web, misalnya 8080 bentrok | `ports` di `docker-compose.yml`, ganti angka **kiri**: `"9090:80"` | `docker compose up -d` |
| Batas ukuran upload nginx | `client_max_body_size` di `frontend.conf` | `docker compose up -d --build` |
| Domain | `APP_URL` di `.env` dan hostname di dashboard Cloudflare | `docker compose up -d` |

### Yang jangan diubah

- Nama service `db` dan `storage`. Nama itu dipakai sebagai alamat.
- Alias `web`. Cloudflare mengarah ke sana.
- Nama volume `db_data`. Kalau diganti, Docker membuat database baru yang berisi data awal.

---

## 10. Pasang di laptop baru

Butuh Docker Desktop dan Git.

```zsh
git clone -b docker-setup https://github.com/pulihapps-uii/pulih.git
cd pulih
cp .env.example .env
```

Buka `.env`. Ubah baris yang sudah ada:

```env
APP_URL=http://localhost:8080
DB_USERNAME=pulih
DB_PASSWORD=isi_password_sendiri
```

Lalu tambahkan dua baris ini, karena belum ada di `.env.example`:

```env
DB_ROOT_PASSWORD=isi_password_lain
CF_TUNNEL_TOKEN=
```

Build, lalu buat `APP_KEY`:

```zsh
docker compose build
docker compose run --rm --no-deps frontend php artisan key:generate --show
```

Salin hasilnya (diawali `base64:`) ke `APP_KEY=` di `.env`, lalu jalankan:

```zsh
docker compose up -d frontend db storage phpmyadmin
```

Tunggu sampai database selesai di-import, lalu buka http://localhost:8080/login.

`tunnel` sengaja tidak dijalankan. Token yang sama di dua laptop membuat pengunjung terbagi ke
dua laptop itu. Jalankan hanya di laptop yang jadi server, dengan `docker compose up -d`.

---

## 11. Perintah harian

Jalankan dari folder `pulih`.

| Perintah | Guna |
|---|---|
| `docker compose up -d` | Nyalakan semua |
| `docker compose up -d --build` | Nyalakan dengan kode terbaru |
| `docker compose ps -a` | Lihat status, termasuk yang mati |
| `docker compose stop db` | Matikan satu container |
| `docker compose start db` | Nyalakan lagi |
| `docker compose logs --tail 50 frontend` | Lihat log |
| `docker compose down` | Matikan dan hapus container, data tetap aman |

> **JANGAN jalankan `docker compose down -v`.** Huruf `-v` menghapus volume, artinya
> **database dan semua foto hilang**.

Backup database:

```zsh
docker compose exec -T db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --databases pulih_v2' > backup.sql
```

Mengembalikan backup (menimpa data yang sekarang):

```zsh
docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD"' < backup.sql
```

File backup berisi data pasien, jadi jangan di-commit ke git.

---

## 12. Kalau ada masalah

| Gejala | Penyebab | Solusi |
|---|---|---|
| Cloudflare **error 1033** | Container `tunnel` mati | `docker compose up -d tunnel` |
| Cloudflare **502** | Container `frontend` mati | `docker compose up -d frontend` |
| "Data sedang tidak tersedia" | `db` mati atau masih menyala | `docker compose up -d db`, tunggu sebentar |
| Logo dan icon jadi kotak | `storage` mati | `docker compose up -d storage` |
| Kode sudah diubah, web tidak berubah | Belum di-build ulang | `docker compose up -d --build` |
| Perubahan tampilan tidak muncul | Belum di-push ke branch `frontend` | Push dulu, lalu build ulang |
| `port is already allocated` | Port dipakai program lain | Ganti angka kiri di `ports` |
| `db` restart terus | `DB_USERNAME=root` atau password kosong | Perbaiki `.env`, cek `docker compose logs db` |
| Error 500 | Bug di kode atau `APP_KEY` kosong | Lihat log Laravel dengan perintah di bawah |

```zsh
docker compose exec frontend tail -n 50 storage/logs/laravel.log
```

---

## 13. Kalau ditanya saat presentasi

**Kenapa dipisah jadi beberapa container?**
Supaya kalau satu bermasalah, yang lain tetap jalan, dan tiap bagian bisa diperbarui sendiri.

**Bagaimana container saling menemukan?**
Docker membuat jaringan sendiri. Nama container dipakai sebagai alamat, misalnya `db` dan `storage`.

**Kalau container dihapus, datanya hilang?**
Tidak. Data ada di volume `db_data` dan `foto`.

**Kenapa web tetap tampil saat database mati?**
Session dan cache disimpan di file, dan error koneksi diubah menjadi pesan di halaman login.

**Kenapa foto tidak disimpan di web server?**
Supaya file terpisah dari kode. Web bisa di-build ulang tanpa menyentuh foto.

**Apa bedanya nginx di `frontend` dan di `storage`?**
Di `frontend`, nginx mengoper permintaan ke PHP dan storage. Di `storage`, nginx hanya mengirim file.
