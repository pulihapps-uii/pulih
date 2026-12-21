# Manual Backend PULIH

Panduan memahami kode backend PULIH: fungsi tiap file, alur login, database, dan cara mengubahnya.
Kode yang dibahas ada di branch **`backend`**. Untuk Docker, baca [MANUAL_DOCKER.md](MANUAL_DOCKER.md).

**Isi**

1. [Gambaran besar](#1-gambaran-besar)
2. [Perjalanan satu request](#2-perjalanan-satu-request)
3. [Peta folder](#3-peta-folder)
4. [Database](#4-database)
5. [Login dan keamanan](#5-login-dan-keamanan)
6. [Semua halaman dan alamatnya](#6-semua-halaman-dan-alamatnya)
7. [Controller](#7-controller)
8. [Model](#8-model)
9. [Validasi form](#9-validasi-form)
10. [Service](#10-service)
11. [Email reminder](#11-email-reminder)
12. [Konfigurasi dan `.env`](#12-konfigurasi-dan-env)
13. [Test](#13-test)
14. [Cara menambah fitur](#14-cara-menambah-fitur)
15. [Yang bisa dirapikan](#15-yang-bisa-dirapikan)
16. [Kalau ditanya saat presentasi](#16-kalau-ditanya-saat-presentasi)

---

## 1. Gambaran besar

Backend PULIH dibuat dengan **Laravel 13**, framework **PHP**. Semua proses (login, simpan data,
kirim email) berjalan di PHP.

Pemakainya ada dua:

| Pemakai | Login dengan | Bisa apa |
|---|---|---|
| **Admin** (petugas puskesmas) | Akun Google berdomain faskes | Daftarkan pasien, buat jadwal, tandai selesai, kirim email pengingat |
| **Pasien** | Nama lengkap + tanggal lahir | Hanya **melihat** jadwal dan riwayat kontrolnya sendiri |

Laravel memakai pola **MVC**:

| Huruf | Bagian | Di PULIH |
|---|---|---|
| **M**odel | Data dan tabel database | `app/Models/` |
| **V**iew | Tampilan HTML | Blade, dikerjakan di branch `frontend` |
| **C**ontroller | Mengatur alur: terima permintaan, ambil data, kirim ke view | `app/Http/Controllers/` |

Pembagian tugas tim: backend menyiapkan data dan aturan, frontend membuat tampilannya.
Controller mengirim data dengan nama variabel tertentu (misalnya `$schedules`), lalu Blade di
branch `frontend` menampilkannya.

---

## 2. Perjalanan satu request

Contoh: pasien yang sudah login membuka `/jadwal`.

```mermaid
flowchart LR
    A[Browser buka /jadwal] --> B[routes/web.php]
    B --> C[Middleware EnsurePatient]
    C -->|belum login| L[Dibawa ke /login]
    C -->|sudah login| D[Patient/ScheduleController]
    D --> E[Model ControlSchedule]
    E --> F[(Database)]
    D --> G[View patient.schedules.index]
    G --> H[HTML ke browser]
```

1. **Route** (`routes/web.php`) mencocokkan alamat `/jadwal` dengan controller-nya.
2. **Middleware** (`EnsurePatient`) memeriksa: sudah login sebagai pasien? Akunnya masih aktif?
3. **Controller** mengambil jadwal milik pasien itu lewat **Model**.
4. **Model** membuat query ke database.
5. Controller mengirim hasilnya ke **View**, lalu view menjadi HTML.

Hampir semua fitur PULIH mengikuti pola ini.

---

## 3. Peta folder

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   │   ├── AdminAuthController.php     login admin lewat Google
│   │   │   ├── PatientAuthController.php   login pasien
│   │   │   └── Concerns/ShowsLoginPage.php cadangan bila view login belum ada
│   │   ├── Admin/
│   │   │   ├── DashboardController.php     ringkasan angka
│   │   │   ├── PatientController.php       daftar dan registrasi pasien
│   │   │   ├── ScheduleController.php      jadwal kontrol
│   │   │   └── ReminderController.php      email pengingat
│   │   ├── Patient/
│   │   │   ├── DashboardController.php     beranda pasien
│   │   │   ├── ScheduleController.php      jadwal + kalender mingguan + detail
│   │   │   └── HistoryController.php       riwayat kontrol
│   │   └── Concerns/
│   │       ├── RendersPage.php             cadangan bila view belum ada
│   │       └── ReadsSearchTerm.php         membersihkan kata pencarian
│   ├── Middleware/
│   │   ├── EnsureAdmin.php                 penjaga halaman admin
│   │   └── EnsurePatient.php               penjaga halaman pasien
│   └── Requests/                           aturan validasi form
│       ├── PatientLoginRequest.php
│       └── Admin/
│           ├── StorePatientRequest.php
│           ├── StoreScheduleRequest.php
│           └── SendReminderRequest.php
├── Models/                                 satu file per tabel
│   ├── Admin.php, Patient.php, PatientAccount.php
│   ├── ControlSchedule.php, EmailReminder.php
│   └── User.php                            bawaan Laravel, tidak dipakai
├── Services/
│   ├── HealthcareEmailPolicy.php           email siapa yang boleh jadi admin
│   └── ReminderService.php                 mencatat dan mengirim email
├── Mail/
│   ├── ControlReminderMail.php             isi email pengingat
│   └── Transport/EmailJsTransport.php      kirim email lewat EmailJS
└── Providers/AppServiceProvider.php        mendaftarkan pengirim "emailjs"

config/
├── auth.php                                dua jenis login: admin dan pasien
├── pulih.php                               pengaturan khusus PULIH
└── services.php                            kunci Google dan EmailJS

database/
├── migrations/                             resep membuat tabel
├── seeders/                                data contoh
├── factories/                              pembuat data palsu untuk test
└── pulih_v2.sql                            isi database siap import

resources/views/emails/control-reminder.blade.php   template email
routes/web.php                                      daftar semua alamat
tests/Feature/                                      test otomatis
tests/views/                                        view kosong khusus untuk test
```

---

## 4. Database

Nama database: `pulih_v2`. Ada 5 tabel utama.

```mermaid
erDiagram
    admins ||--o{ patients : mendaftarkan
    admins ||--o{ control_schedules : membuat
    admins ||--o{ email_reminders : mengirim
    patients ||--|| patient_accounts : punya
    patients ||--o{ control_schedules : punya
    patients ||--o{ email_reminders : menerima
    control_schedules ||--o{ email_reminders : diingatkan
```

| Tabel | Isi | Kolom penting |
|---|---|---|
| `admins` | Petugas | `google_id`, `nama`, `email`, `avatar` |
| `patients` | Data pasien | `nik` (16 angka, unik), `nama_lengkap`, `tanggal_lahir`, `email`, `no_hp`, `alamat`, `catatan_admin`, `id_admin` |
| `patient_accounts` | Akun login pasien | `id_pasien`, `status` (`active`/`inactive`), `dibuat_otomatis_pada`, `terakhir_login_pada` |
| `control_schedules` | Jadwal dan riwayat | `id_pasien`, `id_admin`, `tanggal_kontrol`, `waktu_kontrol`, `poli_layanan`, `catatan`, `status` |
| `email_reminders` | Catatan email pengingat | `id_pasien`, `id_jadwal` (boleh kosong), `subjek`, `isi_pesan`, `email_tujuan`, `status_kirim`, `dikirim_pada` |

**Status jadwal**

| Status | Artinya | Tampil di |
|---|---|---|
| `scheduled` | Akan datang | Menu Jadwal pasien |
| `completed` | Sudah dilakukan | Menu Riwayat pasien |
| `cancelled` | Batal | Tidak tampil di jadwal maupun riwayat |

**Status email:** `queued` (sedang dikirim), `sent` (terkirim), `failed` (gagal, bisa dikirim ulang).

Aturan hapus data:

- Pasien yang masih punya jadwal atau email **tidak bisa dihapus** (`restrictOnDelete`). Data medis tidak hilang tanpa sengaja.
- Kalau pasien dihapus, akunnya ikut terhapus (`cascadeOnDelete`).
- Kalau jadwal dihapus, catatan emailnya tetap ada dan `id_jadwal` dikosongkan (`nullOnDelete`).

Dua tempat untuk mengubah struktur tabel:

| File | Dipakai oleh |
|---|---|
| `database/migrations/*.php` | `php artisan migrate`, dan semua test |
| `database/pulih_v2.sql` | Import lewat phpMyAdmin dan Docker |

**Kalau mengubah satu, ubah juga yang lain.** Test `DatabaseSqlTest` memeriksa keduanya tetap sama.

---

## 5. Login dan keamanan

### Dua jenis login (guard)

`config/auth.php` membuat dua "pintu" terpisah:

```php
'guards' => [
    'admin'   => ['driver' => 'session', 'provider' => 'admins'],
    'patient' => ['driver' => 'session', 'provider' => 'patients'],
],
```

Artinya admin dan pasien tidak tercampur. `auth('admin')->user()` memberi admin yang login,
`auth('patient')->user()` memberi pasien yang login.

Keduanya memakai **session PHP lewat Laravel**: setelah login, server mengingat siapa kita lewat
cookie `pulih-session`.

### Login admin lewat Google

File: `app/Http/Controllers/Auth/AdminAuthController.php`, memakai library **Laravel Socialite**.

```mermaid
sequenceDiagram
    participant A as Admin
    participant P as PULIH
    participant G as Google
    A->>P: Klik "Masuk dengan Google" (/admin/auth/google)
    P->>G: Arahkan ke halaman login Google
    A->>G: Pilih akun dan izinkan
    G->>P: Kembali ke /admin/auth/google/callback
    P->>P: Cek email terverifikasi dan domain diizinkan
    P->>A: Masuk ke /admin
```

| Fungsi | Tugas |
|---|---|
| `showLogin()` | Tampilkan halaman login admin |
| `redirect()` | Kirim admin ke Google. Kalau `GOOGLE_CLIENT_ID` kosong, tampilkan pesan "Login Google belum dikonfigurasi" |
| `callback()` | Terima jawaban Google, cek email, simpan atau perbarui data admin, lalu login |
| `logout()` | Keluar dan hapus session |
| `simulateLogin()` | Login tanpa Google, **hanya** di localhost dan `APP_ENV=local`, untuk mencoba tanpa internet |
| `reject()` | Kembali ke halaman login dengan pesan error |

Aturan siapa yang boleh jadi admin ada di `HealthcareEmailPolicy` (bab 10):

- Email harus sudah diverifikasi Google.
- Domain email harus ada di `ADMIN_ALLOWED_EMAIL_DOMAINS`.
- Email umum (Gmail, Yahoo, Outlook, dan lain-lain) **selalu ditolak**, kecuali alamat itu ditulis di `ADMIN_ALLOWED_EMAILS`.
- Admin baru otomatis tercatat di tabel `admins` saat pertama login.

Kalau admin sudah ada di database (misalnya dari seeder), ia dikenali lewat email, lalu
`google_id`-nya diperbarui.

### Login pasien

File: `app/Http/Controllers/Auth/PatientAuthController.php`.

Pasien cukup mengisi **nama lengkap** dan **tanggal lahir**. Ini dipilih karena pasiennya banyak
lansia yang belum tentu punya email atau akun Google.

Urutan di fungsi `login()`:

1. `PatientLoginRequest` membersihkan input (spasi ganda dihapus) dan mengecek formatnya.
2. **Pembatas percobaan:** 5 kali salah untuk nama yang sama dari IP yang sama, dan 30 kali per IP.
3. Cari pasien dengan tanggal lahir itu, akun berstatus `active`, dan nama yang cocok tanpa membedakan huruf besar/kecil.
4. Hasilnya harus **tepat satu** pasien:
   - **Tidak ada:** "Nama atau tanggal lahir tidak cocok, atau akun Anda belum aktif."
   - **Lebih dari satu** (nama dan tanggal lahir kembar): ditolak supaya tidak masuk ke akun orang lain. Pasien diminta menghubungi petugas.
5. Login berhasil: session diganti baru, `terakhir_login_pada` dicatat, lalu pasien dibawa ke beranda.

### Penjaga halaman (middleware)

| File | Menjaga | Yang diperiksa setiap kali halaman dibuka |
|---|---|---|
| `EnsureAdmin.php` | Semua `/admin/...` | Sudah login sebagai admin **dan** domain emailnya masih diizinkan |
| `EnsurePatient.php` | `/`, `/jadwal`, `/riwayat`, `/kontrol/...` | Sudah login sebagai pasien **dan** akunnya masih `active` |

Karena diperiksa setiap kali, mencabut akses langsung berlaku. Akun yang dinonaktifkan atau
domain yang dihapus dari `.env` langsung dikeluarkan.

### Daftar pengaman

| Pengaman | Melindungi dari | Di mana |
|---|---|---|
| Session diganti saat login | Pencurian session (session fixation) | `$request->session()->regenerate()` |
| Token CSRF di setiap form | Form palsu dari situs lain | Bawaan Laravel, `@csrf` di Blade |
| Cookie `httponly`, `secure`, `samesite=lax` | Cookie dicuri lewat JavaScript atau dikirim lewat http | Bawaan Laravel |
| Pembatas percobaan login | Menebak tanggal lahir | `RateLimiter` di `PatientAuthController` |
| Data kembar ditolak | Salah masuk ke akun orang lain | `PatientAuthController` |
| Data dicari hanya milik sendiri | Pasien mengintip data pasien lain | `$patient->controlSchedules()->...` di controller pasien |
| Domain email faskes | Orang luar jadi admin | `HealthcareEmailPolicy` |
| Portal pasien hanya baca | Pasien mengubah data | Tidak ada route POST untuk pasien selain login/logout |
| Isi email tanpa data medis | Kebocoran penyakit lewat email | `ControlReminderMail` hanya berisi tanggal dan jam |
| `catatan_admin` disembunyikan | Catatan petugas ikut tampil | `$hidden` di model `Patient` |

---

## 6. Semua halaman dan alamatnya

Semua alamat ada di `routes/web.php`.

### Login

| Method | Alamat | Nama route | Fungsi |
|---|---|---|---|
| GET | `/admin/login` | `admin.login` | `AdminAuthController@showLogin` |
| GET | `/admin/auth/google` | `admin.google.redirect` | `AdminAuthController@redirect` |
| GET | `/admin/auth/google/callback` | `admin.google.callback` | `AdminAuthController@callback` |
| POST | `/admin/logout` | `admin.logout` | `AdminAuthController@logout` |
| GET | `/login` | `patient.login` | `PatientAuthController@showLogin` |
| POST | `/login` | `patient.login.submit` | `PatientAuthController@login` |
| POST | `/logout` | `patient.logout` | `PatientAuthController@logout` |

### Admin (wajib login admin)

| Method | Alamat | Nama route | Fungsi |
|---|---|---|---|
| GET | `/admin` | `admin.dashboard` | Ringkasan angka |
| GET | `/admin/patients` | `admin.patients.index` | Daftar pasien + pencarian |
| POST | `/admin/patients` | `admin.patients.store` | Daftarkan pasien baru |
| GET | `/admin/schedules` | `admin.schedules.index` | Daftar jadwal |
| POST | `/admin/schedules` | `admin.schedules.store` | Buat jadwal |
| PATCH | `/admin/schedules/{id}/complete` | `admin.schedules.complete` | Tandai selesai |
| GET | `/admin/reminders` | `admin.reminders.index` | Daftar email + form kirim |
| POST | `/admin/reminders` | `admin.reminders.send` | Kirim email |
| POST | `/admin/reminders/{id}/resend` | `admin.reminders.resend` | Kirim ulang email yang gagal |

### Pasien (wajib login pasien, hanya baca)

| Method | Alamat | Nama route | Fungsi |
|---|---|---|---|
| GET | `/` | `patient.dashboard` | Beranda |
| GET | `/jadwal` | `patient.schedules.index` | Jadwal + kalender mingguan |
| GET | `/riwayat` | `patient.history.index` | Riwayat kontrol |
| GET | `/kontrol/{id}` | `patient.schedules.show` | Detail satu jadwal |

Lihat semua route langsung dari terminal:

```zsh
php artisan route:list
```

---

## 7. Controller

Daftar ini juga menjadi **kontrak dengan tim frontend**: nama view dan nama variabel yang dikirim.

### Admin

**`Admin/DashboardController`** → view `admin.dashboard`

| Variabel | Isi |
|---|---|
| `patientCount` | Jumlah pasien |
| `activeScheduleCount` | Jumlah jadwal berstatus `scheduled` |
| `reminderCounts` | Jumlah email per status: `queued`, `sent`, `failed` |
| `upcomingSchedules` | 5 jadwal terdekat |
| `recentReminders` | 5 email terakhir |

**`Admin/PatientController`**

- `index()` → view `admin.patients.index`, variabel `patients` (15 per halaman) dan `search`. Mencari di nama, NIK, dan email.
- `store()` menyimpan pasien **dan** membuat akunnya yang langsung aktif, dalam satu transaksi: dua-duanya tersimpan, atau tidak sama sekali. Kalau ada pasien lain dengan nama dan tanggal lahir sama, petugas diberi peringatan, karena keduanya nanti tidak bisa login.

**`Admin/ScheduleController`**

- `index()` → view `admin.schedules.index`, variabel `schedules` (15 per halaman), `patients` (untuk pilihan di form), `status` (filter).
- `store()` membuat jadwal berstatus `scheduled`.
- `complete()` mengubah status menjadi `completed`. Hanya jadwal `scheduled` yang bisa. Catatan boleh diperbarui; kalau dikosongkan, catatan lama tetap.

**`Admin/ReminderController`**

- `index()` → view `admin.reminders.index`, variabel `reminders`, `patients` (beserta jadwal mendatangnya), `templates` (dari `config/pulih.php`), `status`.
- `send()` mengirim email lewat `ReminderService`.
- `resend()` mengirim ulang **hanya** email yang gagal, dan menolak bila jadwalnya sudah selesai, batal, atau lewat.

### Pasien

Semua controller pasien mengambil data lewat `$patient->controlSchedules()`, jadi yang terambil
**hanya milik pasien yang login**.

| Controller | View | Variabel |
|---|---|---|
| `Patient/DashboardController` | `patient.dashboard` | `patient`, `nextSchedule`, `upcomingSchedules`, `recentHistory`, `filter`, `search` |
| `Patient/ScheduleController@index` | `patient.schedules.index` | `patient`, `selectedDate`, `weekDays`, `schedules` |
| `Patient/ScheduleController@show` | `patient.schedules.show` | `patient`, `schedule`, `reminders` |
| `Patient/HistoryController` | `patient.history.index` | `patient`, `histories`, `search` |

Catatan:

- **Beranda:** `filter` bisa `semua`, `jadwal`, atau `riwayat`. Tanpa pencarian, riwayat dibatasi 5 terakhir.
- **Kalender:** `?date=2026-12-21` untuk satu tanggal, `?week=2026-12-21` untuk satu minggu. `weekDays` berisi 7 hari mulai Senin, tiap hari punya `date`, `isSelected`, `isToday`, `hasSchedule`.
- **Detail jadwal** milik pasien lain menghasilkan 404.

### Trait bantu (folder `Concerns`)

| Trait | Fungsi |
|---|---|
| `RendersPage` | `page($view, $data)`. Kalau view belum ada **dan** di lokal, data dikirim sebagai JSON. Dulu dipakai sebelum Blade dari frontend ada |
| `ShowsLoginPage` | Sama, khusus halaman login. Kalau view belum ada, tampil teks "Tampilan ... belum dibuat (tugas frontend)" |
| `ReadsSearchTerm` | Mengambil `?search=`, membuang spasi berlebih, maksimal 100 karakter |

---

## 8. Model

Satu model mewakili satu tabel. Isinya:

| Bagian | Guna | Contoh |
|---|---|---|
| `$fillable` | Kolom yang boleh diisi dari form | `nik`, `nama_lengkap`, dst. |
| `casts()` | Ubah tipe otomatis | `tanggal_lahir` jadi objek tanggal |
| Konstanta | Nilai status, supaya tidak salah ketik | `ControlSchedule::STATUS_SCHEDULED` |
| Relasi | Hubungan antar-tabel | `$patient->controlSchedules` |
| Scope | Query yang sering dipakai | `->upcoming()` |

**`Admin` dan `Patient`** turunan dari `Authenticatable`, karena keduanya bisa login.
`$rememberTokenName = ''` artinya tidak ada fitur "ingat saya". `Patient` menyembunyikan
`catatan_admin` saat diubah ke JSON.

**`ControlSchedule`** berisi scope yang dipakai di banyak controller:

| Scope | Hasil |
|---|---|
| `upcoming()` | Status `scheduled`, tanggal hari ini atau nanti, urut dari yang terdekat |
| `history()` | Status `completed`, urut dari yang terbaru |
| `search($kata)` | Cari di `poli_layanan` dan `catatan` |

`waktu_kontrol` otomatis ditampilkan sebagai `08:30` dan disimpan sebagai `08:30:00`.

**`EmailReminder`** hanya punya `created_at`, tidak ada `updated_at`, karena isinya catatan.

**`PatientAccount`** tidak memakai `created_at`/`updated_at`, tetapi `dibuat_otomatis_pada`.

Contoh memakai model:

```php
$patient->controlSchedules()->upcoming()->get();   // jadwal mendatang seorang pasien
ControlSchedule::query()->history()->count();      // jumlah semua riwayat
$schedule->patient->nama_lengkap;                  // nama pasien dari sebuah jadwal
```

---

## 9. Validasi form

Setiap form punya kelas `Request` sendiri di `app/Http/Requests/`. Controller hanya menerima
data yang **sudah lolos** validasi lewat `$request->validated()`. Kalau gagal, Laravel otomatis
kembali ke form dengan pesan error dan isian sebelumnya.

| File | Form | Aturan penting |
|---|---|---|
| `PatientLoginRequest` | Login pasien | Nama wajib; tanggal format `Y-m-d`, tidak boleh lewat hari ini |
| `Admin/StorePatientRequest` | Registrasi pasien | NIK 16 angka dan unik; email unik; no HP 8–15 angka; alamat wajib |
| `Admin/StoreScheduleRequest` | Buat jadwal | Pasien harus ada; tanggal mulai hari ini; jam format `08:30`; poli wajib |
| `Admin/SendReminderRequest` | Kirim email | Jadwal (kalau dipilih) harus milik pasien itu, masih `scheduled`, dan belum lewat; subjek ≤150, isi ≤1000 karakter |

Isi satu file Request:

| Fungsi | Guna |
|---|---|
| `prepareForValidation()` | Bersihkan input dulu. Contoh: `0812-3456 7890` jadi `081234567890` |
| `rules()` | Aturannya |
| `messages()` | Pesan error bahasa Indonesia |
| `attributes()` | Nama kolom yang tampil di pesan, misalnya `no_hp` jadi "No. HP" |

---

## 10. Service

Kode yang dipakai lebih dari satu tempat dipisah ke `app/Services/`.

### `HealthcareEmailPolicy`

Fungsi utama: `allows($email)`, jawabannya `true` atau `false`.

1. Format email harus benar.
2. Kalau email ada di `ADMIN_ALLOWED_EMAILS`, boleh masuk.
3. Kalau domainnya email umum (gmail.com, yahoo.co.id, outlook.com, dan lain-lain), ditolak.
4. Kalau domainnya ada di `ADMIN_ALLOWED_EMAIL_DOMAINS`, boleh masuk.

Dipakai oleh `AdminAuthController` saat login dan `EnsureAdmin` di setiap halaman.

### `ReminderService`

| Fungsi | Tugas |
|---|---|
| `send()` | Catat email dengan status `queued`, lalu kirim. Dicatat dulu supaya tetap ada jejak walau proses terputus |
| `resend()` | Ubah `failed` jadi `queued` dalam satu query, lalu kirim lagi. Dua klik bersamaan tidak mengirim dua email. Email tujuan memakai data pasien terbaru |
| `deliver()` | Kirim. Berhasil jadi `sent` dan `dikirim_pada` diisi; gagal jadi `failed` dan error dicatat ke log |

---

## 11. Email reminder

Alurnya:

```text
ReminderController → ReminderService → ControlReminderMail → pengirim (MAIL_MAILER) → pasien
```

**`ControlReminderMail`** menyusun email dari template
`resources/views/emails/control-reminder.blade.php`. Isinya: nama pasien, pesan dari petugas,
tanggal dan jam kontrol, identitas faskes, dan link ke portal. **Poli dan catatan sengaja tidak
dimasukkan**, karena bisa mengungkap penyakit pasien.

Pilihan pengirim, diatur dengan `MAIL_MAILER` di `.env`:

| Nilai | Hasil |
|---|---|
| `log` | Tidak benar-benar terkirim, hanya ditulis ke `storage/logs/laravel.log`. Cocok untuk mencoba |
| `emailjs` | Kirim lewat EmailJS. Isi 4 kunci `EMAILJS_...` |
| `smtp` | Kirim lewat Gmail atau server email lain. Panduannya ada di `.env.example` |

**`EmailJsTransport`** adalah pengirim buatan sendiri, didaftarkan di `AppServiceProvider`. Ia
mengirim ke API EmailJS. Kalau kena batas 1 permintaan per detik (kode 429), dicoba sekali lagi.
Kalau kunci belum diisi, email langsung dianggap gagal dengan pesan jelas.

Template di EmailJS harus memakai: To = `{{to_email}}`, Subject = `{{subject}}`,
Content = `{{{message_html}}}`.

---

## 12. Konfigurasi dan `.env`

Laravel membaca `.env` lewat file di `config/`. Kode **jangan** memanggil `env()` langsung; pakai
`config('...')`.

### `config/pulih.php`

| Kunci | Dari `.env` | Isi |
|---|---|---|
| `admin_allowed_email_domains` | `ADMIN_ALLOWED_EMAIL_DOMAINS` | Domain admin, pisahkan dengan koma |
| `admin_allowed_emails` | `ADMIN_ALLOWED_EMAILS` | Pengecualian per alamat |
| `local_oauth_simulator` | `PULIH_LOCAL_OAUTH_SIMULATOR` | Login admin tanpa Google di localhost |
| `faskes` | `PULIH_FASKES_NAMA`, `_ALAMAT`, `_TELEPON` | Identitas di email |
| `reminder_templates` | (ditulis langsung) | 3 contoh isi email di form admin |

### `.env` yang berhubungan dengan backend

| Nama | Untuk apa |
|---|---|
| `APP_KEY` | Kunci enkripsi session dan cookie. Wajib |
| `APP_URL` | Alamat web, dipakai untuk link |
| `APP_ENV` | `local` atau `production`. Simulator dan cadangan JSON hanya aktif di `local` |
| `DB_*` | Koneksi database |
| `SESSION_DRIVER` | Tempat menyimpan session. Docker memakai `file` |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Login admin |
| `ADMIN_ALLOWED_EMAIL_DOMAINS`, `ADMIN_ALLOWED_EMAILS` | Siapa yang boleh jadi admin |
| `MAIL_MAILER`, `EMAILJS_*` | Pengiriman email |
| `PULIH_FASKES_*` | Identitas faskes di email |

### Menyalakan login Google

1. Buka https://console.cloud.google.com, lalu **APIs & Services → Credentials → Create Credentials → OAuth client ID**.
2. Pilih **Web application**. Isi **Authorized redirect URIs**:
   ```text
   https://app.pulih.my.id/admin/auth/google/callback
   http://localhost:8080/admin/auth/google/callback
   ```
3. Salin hasilnya ke `.env`:
   ```env
   GOOGLE_CLIENT_ID=...
   GOOGLE_CLIENT_SECRET=...
   ```
4. Kalau mau mencoba dengan Gmail, tambahkan alamatnya di `ADMIN_ALLOWED_EMAILS`.
5. Di Docker, jalankan `docker compose up -d`.

---

## 13. Test

Ada 65 test otomatis di `tests/Feature/`. Test memakai database SQLite di memori, jadi tidak
menyentuh database asli. Tanggal "hari ini" dikunci ke 16 Desember 2026, dan view diganti view
kosong dari `tests/views/`, supaya test tidak bergantung pada tampilan.

| File | Yang diuji |
|---|---|
| `AdminLoginTest` | Login Google, aturan domain, simulator, pencabutan akses |
| `PatientLoginTest` | Login pasien, data salah, data kembar, pembatas percobaan |
| `PatientPortalTest` | Pasien hanya melihat datanya sendiri, kalender, pencarian |
| `PatientRegistrationTest` | Registrasi pasien dan akun otomatis |
| `AdminScheduleTest` | Buat jadwal, tandai selesai, dashboard |
| `ReminderTest` | Kirim, gagal, kirim ulang, isi email tanpa data medis |
| `EmailJsTransportTest` | Pengiriman lewat EmailJS |
| `DatabaseSqlTest` | `pulih_v2.sql` sama dengan migrasi |

Menjalankan di laptop (butuh PHP dan Composer), dari folder yang berisi branch `backend`:

```zsh
composer install
cp .env.example .env
php artisan key:generate
php artisan test
```

Atau tanpa memasang PHP, lewat Docker:

```zsh
docker run --rm -v "$PWD":/app -w /app composer:2 sh -c 'composer install && cp -n .env.example .env && php artisan key:generate && php artisan test'
```

> **Kondisi sekarang: 22 test gagal.** Penyebabnya di test, bukan di aplikasi. Di commit
> `4f21347`, domain admin di `tests/TestCase.php` diganti menjadi `pulih.my.id`, tetapi email
> contoh di test masih `@puskesmaspulih.go.id`. Kalau keduanya disamakan, **65 dari 65 lulus**.

---

## 14. Cara menambah fitur

Contoh: halaman admin untuk **membatalkan jadwal**.

**1. Route** di `routes/web.php`, di dalam grup admin:

```php
Route::patch('schedules/{schedule}/cancel', [AdminScheduleController::class, 'cancel'])
    ->whereNumber('schedule')
    ->name('schedules.cancel');
```

**2. Fungsi** di `Admin/ScheduleController.php`:

```php
public function cancel(ControlSchedule $schedule): RedirectResponse
{
    if ($schedule->status !== ControlSchedule::STATUS_SCHEDULED) {
        return redirect()->route('admin.schedules.index')
            ->with('error', 'Hanya jadwal yang masih terjadwal yang bisa dibatalkan.');
    }

    $schedule->update(['status' => ControlSchedule::STATUS_CANCELLED]);

    return redirect()->route('admin.schedules.index')->with('success', 'Jadwal dibatalkan.');
}
```

**3. Test** di `tests/Feature/AdminScheduleTest.php`, lalu jalankan `php artisan test`.

**4. Kabari tim frontend:** nama route `admin.schedules.cancel`, method `PATCH`, dan pesan
`success`/`error` di session.

Urutan umum fitur baru:

1. Butuh kolom baru? Buat migrasi (`php artisan make:migration ...`) **dan** ubah `pulih_v2.sql`.
2. Tambahkan kolom di `$fillable` model.
3. Ada form? Buat Request (`php artisan make:request ...`).
4. Tulis fungsi di controller dan daftarkan route-nya.
5. Tulis test.
6. Beri tahu tim frontend nama view dan variabelnya.

---

## 15. Yang bisa dirapikan

Kodenya secara umum rapi dan ber-test. Yang masih bisa dirapikan:

| Yang bisa dirapikan | Di mana | Kenapa |
|---|---|---|
| Test gagal karena domain | `tests/TestCase.php` | Samakan domain dengan email contoh di test (bab 13) |
| Cadangan "view belum dibuat" | `RendersPage.php`, `ShowsLoginPage.php` | Blade dari frontend sudah ada. Controller bisa langsung `return view(...)` |
| Model `User` dan `welcome.blade.php` | `app/Models/User.php`, `resources/views/` | Bawaan Laravel, tidak dipakai |
| Rumus pencarian `like` ditulis dua kali | `PatientController.php`, `ControlSchedule.php` | Bisa dijadikan satu |
| Daftar email admin dibersihkan dua kali | `config/pulih.php`, `HealthcareEmailPolicy.php` | Cukup sekali |
| Pesan error form diulang | 4 file di `app/Http/Requests/` | Bisa dipindah ke satu file bahasa (`lang/id/validation.php`) |

Branch `docker-setup` punya satu tambahan yang belum ada di `backend`: `bootstrap/app.php` menangkap
error "database mati" dan menampilkan "Data sedang tidak tersedia" di halaman login.

---

## 16. Kalau ditanya saat presentasi

**Backend-nya pakai apa?**
Laravel 13 dengan PHP 8.4 dan database MySQL 8.

**Login-nya pakai PHP?**
Ya. Laravel adalah PHP. Login disimpan di session PHP, dengan cookie yang aman (`httponly`, `secure`).

**Kenapa admin pakai Google tapi pasien tidak?**
Admin adalah petugas dengan email resmi faskes, jadi Google memastikan orangnya asli. Pasien
banyak lansia, jadi cukup nama dan tanggal lahir.

**Bagaimana mencegah orang menebak tanggal lahir?**
Percobaan dibatasi 5 kali per nama dan 30 kali per IP, lalu harus menunggu.

**Bagaimana kalau ada dua pasien dengan nama dan tanggal lahir sama?**
Login ditolak supaya tidak salah masuk. Petugas sudah diperingatkan saat mendaftarkan.

**Pasien bisa lihat data pasien lain?**
Tidak. Semua data diambil lewat relasi milik pasien yang login, dan ada test-nya.

**Kenapa email tidak menyebut poli atau penyakit?**
Email bisa dibaca orang lain. Isinya hanya tanggal dan jam, detailnya dilihat di portal setelah login.

**Admin dari Gmail bisa masuk?**
Tidak, kecuali alamatnya sengaja ditulis di `ADMIN_ALLOWED_EMAILS`.

**Bagaimana memastikan kodenya benar?**
Ada 65 test otomatis untuk login, hak akses, registrasi, jadwal, dan email.
