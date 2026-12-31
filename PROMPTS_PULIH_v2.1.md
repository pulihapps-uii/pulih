# Master Prompt Satuan — PULIH v2.1 (Backend & Frontend)

Panduan prompt per tugas untuk dijalankan satu per satu di **Claude / Antigravity (Gemini 4 Neon High)**. Setiap prompt sudah dibatasi wilayah filenya dan **dilarang menjalankan `git commit` / `git push`** supaya kamu bisa mengecek hasil, commit, dan push sendiri ke branch masing-masing.

- **Referensi PRD:** [PRD_PULIH_v2.0.md](../PRD_PULIH_v2.0.md)
- **Referensi UI Pasien:** [ui-reference-patient.jpg](ui-reference-patient.jpg)

---

## Checklist Progres & Peta Branch

### Backend
- [ ] **BE-1** — `be/1-database-models` (5 tabel, Model, Factory, Seeder)
- [ ] **BE-2** — `be/2-auth-google-and-patient` (Google OAuth Faskes + Login Pasien Nama & Tgl Lahir)
- [ ] **BE-3** — `be/3-admin-patient-schedules` (Registrasi Awal Auto-Akun, Jadwal & Riwayat, Read-Only Pasien)
- [ ] **BE-4** — `be/4-email-reminder-smtp` (Mailable, Template Email, SMTP, Log & Kirim Ulang)
- [ ] **BE-5** — `be/5-tests-and-sql` (PHPUnit Feature Tests + `database/pulih_v2.sql`)

### Frontend
- [ ] **FE-1** — `fe/1-design-system-and-nav` (Design System Referensi + Mobile Hamburger Offcanvas & Desktop Navbar)
- [ ] **FE-2** — `fe/2-patient-login-dashboard` (Login Pasien + Beranda Pasien)
- [ ] **FE-3** — `fe/3-patient-schedule-history` (Jadwal Kalender Mingguan + Riwayat + Detail)
- [ ] **FE-4** — `fe/4-admin-panel-ui` (UI Panel Administrasi Faskes)

---

## Template Git Manual (Setiap Selesai 1 Prompt)

```bash
git checkout -b <nama-branch>
git status
git add .
git commit -m "<pesan-commit>"
git push -u origin <nama-branch>
```

---

## BAGIAN A — PROMPT BACKEND (5 Prompt Satuan)

### Prompt BE-1 — Database (5 Tabel), Model, Factory & Seeder
- **Branch:** `be/1-database-models`
- **Commit:** `feat(be): add 5 core migrations, models, factories, and seeders`

```markdown
Baca `PRD_PULIH_v2.0.md`. Kamu adalah Laravel Backend Engineer untuk PULIH v2.1 (MySQL via phpMyAdmin/XAMPP).

TUGAS SATUAN (BE-1):
1. Buat/rapikan 5 migrasi tabel inti sesuai Bagian 9 PRD: `admins`, `patients`, `patient_accounts`, `control_schedules`, `email_reminders`.
2. Buat 5 Eloquent Model lengkap dengan relasi, fillable, dan casts (tanggal/waktu).
3. Buat Factory & Seeder dengan data dummy pasien PTM Indonesia yang realistis (admin beremail resmi faskes, beberapa pasien aktif, jadwal `scheduled`, riwayat `completed`, dan contoh log `email_reminders`).

ATURAN KETAT:
- HANYA ubah file di `database/` dan `app/Models/`. Jangan sentuh `resources/views/`, `resources/css/`, `resources/js/`, atau fitur lain.
- Jangan kerjakan auth/controller dulu.
- Jangan jalankan `git commit` atau `git push` (saya commit sendiri).
- Sebelum selesai, jalankan `vendor/bin/pint --dirty` dan verifikasi migrasi/seeder bebas error.
```

---

### Prompt BE-2 — Login Admin (Google OAuth Faskes) & Login Pasien (Nama + Tgl Lahir)
- **Branch:** `be/2-auth-google-and-patient`
- **Commit:** `feat(be): implement google oauth healthcare policy and patient login`

```markdown
Baca `PRD_PULIH_v2.0.md` (terutama BR-01, BR-03, FR-01, FR-07). Kamu adalah Laravel Backend Engineer untuk PULIH v2.1.

TUGAS SATUAN (BE-2):
1. Buat `App\Services\HealthcareEmailPolicy` yang hanya mengizinkan domain email resmi layanan kesehatan dari `.env` (`ADMIN_ALLOWED_EMAIL_DOMAINS`) dan WAJIB menolak email umum (`@gmail.com`, `@yahoo.com`, dll.).
2. Implementasi Login Admin via Google OAuth (`Laravel Socialite`) pada route:
   - `GET /admin/login` (`admin.login`)
   - `GET /admin/auth/google` (`admin.google.redirect`)
   - `GET /admin/auth/google/callback` (`admin.google.callback`)
   - `POST /admin/logout` (`admin.logout`)
   Sertakan mode simulator lokal bila `PULIH_LOCAL_OAUTH_SIMULATOR=true` di `.env` agar mudah dites di localhost.
3. Implementasi Login Pasien pada route:
   - `GET /login` (`patient.login`)
   - `POST /login` (`patient.login.submit`) — HANYA pakai `nama_lengkap` (case-insensitive & trim spasi) + `tanggal_lahir`, wajib cek `patient_accounts.status === 'active'`.
   - `POST /logout` (`patient.logout`)
4. Buat middleware proteksi route Admin dan route Pasien.

ATURAN KETAT:
- HANYA ubah area Backend (`app/`, `routes/web.php`, `config/`, `.env.example`). Jangan desain CSS/HTML.
- Jangan jalankan `git commit` atau `git push`.
- Rapikan dengan `vendor/bin/pint --dirty` lalu tampilkan daftar route (`php artisan route:list`).
```

---

### Prompt BE-3 — Registrasi Awal Pasien (Auto-Create Akun), Jadwal & Riwayat Kontrol
- **Branch:** `be/3-admin-patient-schedules`
- **Commit:** `feat(be): add admin patient auto-account registration and schedule endpoints`

```markdown
Baca `PRD_PULIH_v2.0.md` (BR-02, BR-05, FR-02, FR-03, FR-04, FR-08 s.d. FR-10). Kamu adalah Laravel Backend Engineer untuk PULIH v2.1.

TUGAS SATUAN (BE-3):
1. Backend Admin:
   - `GET /admin` (`admin.dashboard`) — ringkasan jumlah pasien, jadwal aktif, dan reminder.
   - `GET /admin/patients` (`admin.patients.index`) & `POST /admin/patients` (`admin.patients.store`) — validasi lengkap (NIK unik, email unik, nama, tgl lahir, no hp, alamat) dan **otomatis buat `patient_accounts` berstatus `active`** di dalam `DB::transaction()`.
   - `GET /admin/schedules` (`admin.schedules.index`), `POST /admin/schedules` (`admin.schedules.store`), dan `PATCH /admin/schedules/{schedule}/complete` (`admin.schedules.complete`) untuk menandai selesai agar masuk ke riwayat pasien.
2. Backend Portal Pasien (Read-Only):
   - `GET /` (`patient.dashboard`) — kirim `$patient`, `$nextSchedule`, `$upcomingSchedules`, `$recentHistory`, `$filter`, `$search`.
   - `GET /jadwal` (`patient.schedules.index`) — kirim `$patient`, `$selectedDate`, `$weekDays`, `$schedules` (mendukung filter tanggal/minggu).
   - `GET /riwayat` (`patient.history.index`) — kirim `$patient`, `$histories`, `$search`.
   - `GET /kontrol/{schedule}` (`patient.schedules.show`) — kirim `$patient`, `$schedule`, `$reminders`, WAJIB blokir (403/404) jika jadwal bukan milik pasien yang login.

ATURAN KETAT:
- HANYA ubah area Backend (`app/`, `routes/web.php`). Jangan desain CSS/JS.
- Jangan jalankan `git commit` atau `git push`.
- Jalankan `vendor/bin/pint --dirty` sebelum selesai.
```

---

### Prompt BE-4 — Pengiriman Reminder Email (SMTP) & Kirim Ulang
- **Branch:** `be/4-email-reminder-smtp`
- **Commit:** `feat(be): implement smtp email reminder delivery and resend flow`

```markdown
Baca `PRD_PULIH_v2.0.md` (BR-04, BR-06, BR-07, FR-05, FR-06, FR-12). Kamu adalah Laravel Backend Engineer untuk PULIH v2.1.

TUGAS SATUAN (BE-4):
1. Buat Mailable `ControlReminderMail` + template email HTML bersih & ramah dibaca (`resources/views/emails/control-reminder.blade.php`) yang mencantumkan nama pasien, pesan/jadwal kontrol, dan identitas faskes (tanpa data medis sensitif).
2. Buat Service & Controller Admin untuk reminder email:
   - `GET /admin/reminders` (`admin.reminders.index`) — daftar pasien, jadwal terkait, dan log riwayat status pengiriman (`queued`/`sent`/`failed`).
   - `POST /admin/reminders` (`admin.reminders.send`) — simpan ke `email_reminders`, kirim via Laravel Mail (SMTP), update status menjadi `sent` (+ `dikirim_pada`) atau `failed` jika gagal.
   - `POST /admin/reminders/{reminder}/resend` (`admin.reminders.resend`) — kirim ulang reminder yang berstatus `failed`.

ATURAN KETAT:
- HANYA ubah file Backend & `resources/views/emails/control-reminder.blade.php`. Jangan ubah layout halaman web lainnya.
- Jangan jalankan `git commit` atau `git push`.
- Jalankan `vendor/bin/pint --dirty` sebelum selesai.
```

---

### Prompt BE-5 — PHPUnit Feature Tests & Export `database/pulih_v2.sql`
- **Branch:** `be/5-tests-and-sql`
- **Commit:** `test(be): add feature test coverage and sync pulih_v2.sql dump`

```markdown
Baca `PRD_PULIH_v2.0.md`. Kamu adalah Laravel Backend Engineer untuk PULIH v2.1.

TUGAS SATUAN (BE-5):
1. Tulis PHPUnit Feature Tests di `tests/Feature/` untuk menguji semua aturan bisnis kritis:
   - Login Admin via Google OAuth mengizinkan domain faskes & MENOLAK `@gmail.com`.
   - Admin input registrasi awal pasien otomatis membuat `patient_accounts` (`active`).
   - Pasien login hanya dengan Nama Lengkap + Tanggal Lahir berhasil; data salah/inactive ditolak.
   - Isolasi data: pasien A tidak bisa mengakses detail jadwal milik pasien B.
   - Admin kirim email reminder (`Mail::fake()`) tercatat `sent`, dan status `failed` bisa di-`resend`.
2. Pastikan file `database/pulih_v2.sql` sinkron dengan 5 tabel migrasi + data awal siap impor ke phpMyAdmin (XAMPP).

ATURAN KETAT:
- HANYA ubah `tests/` dan `database/pulih_v2.sql`.
- Jangan jalankan `git commit` atau `git push`.
- Jalankan `php artisan test --compact` dan `vendor/bin/pint --dirty`, pastikan seluruh test PASS 100%.
```

---

## BAGIAN B — PROMPT FRONTEND (4 Prompt Satuan)

### Prompt FE-1 — Design System (Sesuai Referensi) & Layout Navigasi Website Responsif
- **Branch:** `fe/1-design-system-and-nav`
- **Commit:** `feat(fe): setup design tokens and responsive hamburger website layout`

```markdown
Baca `PRD_PULIH_v2.0.md` (terutama Bagian 10) dan lihat gambar referensi di `docs/ui-reference-patient.jpg`. Kamu adalah Senior Frontend Engineer (HTML, CSS, JS, Bootstrap 5, Vite, Laravel Blade).

TUGAS SATUAN (FE-1):
1. Setup design tokens di `resources/css/app.css` mengadaptasi referensi visual:
   - Latar halaman: `#F4F7FF` / `#EEF2FF`, kartu putih `#FFFFFF` (`border-radius: 20px–24px`, soft shadow), kartu daftar `#F1F5FF`.
   - Gradien primer: `#4F46E5` → `#3B82F6`; badge lembut pink `#FCE7F3`/`#EC4899` & indigo `#E0E7FF`/`#4F46E5`.
   - Tipografi ramah lansia (`Plus Jakarta Sans` / `Atkinson Hyperlegible`), teks utama `#1A1D3B`, teks sekunder `#64748B`, body minimal `16px`, target sentuh ≥ `44px`.
2. Buat layout master portal pasien (`resources/views/layouts/patient.blade.php`) khusus WEBSITE:
   - **Mobile (`< 992px`):** Top Header dengan **tombol Menu Hamburger (`☰`) di kiri atas** membuka **Bootstrap 5 Offcanvas Drawer** (Beranda, Jadwal Kontrol, Riwayat Kontrol, Profil, Keluar) + avatar/inisial di kanan atas. **DILARANG pakai Bottom Navigation Bar!**
   - **Desktop (`≥ 992px`):** Top Navbar Horizontal (Logo PULIH di kiri, menu Beranda / Jadwal Kontrol / Riwayat Kontrol di tengah, profil & tombol Keluar di kanan) dengan kontainer `max-width: 1200px`.

ATURAN KETAT:
- HANYA ubah `resources/css/`, `resources/js/`, `resources/views/layouts/patient.blade.php`, `vite.config.js`, `package.json`. Jangan sentuh `app/`, `database/`, atau `routes/`.
- Jangan jalankan `git commit` atau `git push`.
- Jalankan `npm run build` dan pastikan tidak ada error.
```

---

### Prompt FE-2 — Halaman Login Pasien & Beranda Pasien
- **Branch:** `fe/2-patient-login-dashboard`
- **Commit:** `feat(fe): build patient login and responsive dashboard views`

```markdown
Baca `PRD_PULIH_v2.0.md` (Bagian 10) dan lihat `docs/ui-reference-patient.jpg` (khususnya Layar 1 kiri & gaya kartu bersih Layar 3). Kamu adalah Senior Frontend Engineer untuk PULIH v2.1.

TUGAS SATUAN (FE-2):
1. Buat halaman **Login Pasien** (`route('patient.login')` → submit ke `route('patient.login.submit')`):
   - Kartu putih membulat di tengah layar dengan 2 input jelas: **Nama Lengkap** (`nama_lengkap`) dan **Tanggal Lahir** (`tanggal_lahir`), plus tombol biru-indigo penuh **Masuk**.
   - Tanpa link/tombol menuju panel admin, tanpa form daftar mandiri, tampilkan pesan error validasi dengan ramah.
2. Buat halaman **Beranda Pasien** (`route('patient.dashboard')`) memakai layout `layouts.patient`:
   - Sapaan personal `"Halo, {{ $patient->nama_lengkap }}!"` + subjudul ramah.
   - Search bar rounded (`Cari jadwal atau riwayat kontrol...`) + filter pill horizontal (`• Semua`, `Jadwal Kontrol`, `Riwayat Kontrol`).
   - **Kartu Sorotan Jadwal Terdekat** (gradien biru-indigo `#4F46E5` → `#3B82F6` sesuai referensi Layar 1): di mobile tersusun/swipe rapi, di desktop tampil dalam **grid 2–3 kolom**.
   - Bagian bawah **Riwayat & Jadwal Terbaru**: daftar kartu lembut (`#F1F5FF` / `#FFFFFF`) dengan badge ikon di kiri, nama poli + tanggal/jam di tengah, dan tautan ke detail (`route('patient.schedules.show', ...)`).
   - Catatan info halus bahwa pengingat resmi dikirim ke email pasien.

ATURAN KETAT:
- **DILARANG** menambah Bottom Navigation Bar atau tombol `+` melayang.
- HANYA ubah file di `resources/views/` (portal pasien), `resources/css/`, `resources/js/`. Jangan ubah Backend.
- Jangan jalankan `git commit` atau `git push`.
- Jalankan `npm run build` dan pastikan bebas error.
```

---

### Prompt FE-3 — Halaman Jadwal Kontrol (Kalender), Riwayat & Detail Kontrol
- **Branch:** `fe/3-patient-schedule-history`
- **Commit:** `feat(fe): build patient weekly calendar schedule, history, and detail pages`

```markdown
Baca `PRD_PULIH_v2.0.md` (Bagian 10) dan lihat `docs/ui-reference-patient.jpg` (Layar 2 tengah & Layar 3 kanan). Kamu adalah Senior Frontend Engineer untuk PULIH v2.1.

TUGAS SATUAN (FE-3):
1. Buat halaman **Jadwal Kontrol** (`route('patient.schedules.index')`) memakai `layouts.patient`:
   - Header bulan & tahun tebal (mis. `Desember 2026`) + navigasi minggu.
   - **Strip Kalender Mingguan** dalam kontainer pill biru-indigo (`#4F46E5` → `#3B82F6`) dengan **tanggal aktif berbentuk kapsul putih menonjol** dan indikator titik untuk tanggal yang ada jadwalnya.
   - Daftar kartu jadwal kontrol putih mengambang dengan badge ikon di kiri, nama poli/layanan, jam kontrol, dan klik menuju detail.
   - **Responsif:** Mobile 1 kolom vertikal; **Desktop (`≥ 992px`) 2 kolom** (kalender di kolom kiri, daftar kartu jadwal di kolom kanan).
   - **DILARANG** ada tombol `+` (pasien *read-only*).
2. Buat halaman **Riwayat Kontrol** (`route('patient.history.index')`):
   - Kolom pencarian + daftar kartu riwayat selesai (`completed`) dengan badge status hijau lembut dan tombol lihat detail.
3. Buat halaman **Detail Jadwal / Riwayat Kontrol** (`route('patient.schedules.show')`):
   - Adaptasi gaya bersih Layar 3 referensi (*read-only*): tombol kembali, judul poli/layanan, tanggal, jam kontrol, chip kategori layanan, catatan petugas administrasi, dan info status pengiriman email reminder terkait.

ATURAN KETAT:
- **DILARANG** menambah Bottom Navigation Bar atau tombol `+`.
- HANYA ubah file di `resources/views/` (portal pasien), `resources/css/`, `resources/js/`. Jangan ubah Backend.
- Jangan jalankan `git commit` atau `git push`.
- Jalankan `npm run build` dan pastikan bebas error.
```

---

### Prompt FE-4 — UI Panel Administrasi Faskes (Selaras Design System)
- **Branch:** `fe/4-admin-panel-ui`
- **Commit:** `feat(fe): build responsive admin panel views aligned with pulih design system`

```markdown
Baca `PRD_PULIH_v2.0.md` (Bagian 6, 7, 10.5). Kamu adalah Senior Frontend Engineer untuk PULIH v2.1.

TUGAS SATUAN (FE-4):
Bangun layout & seluruh halaman **Panel Admin** yang selaras dengan design system PULIH (palet `#4F46E5`–`#3B82F6`, latar `#F4F7FF`, kartu membulat bersih, responsif Bootstrap 5 dengan sidebar di desktop & hamburger offcanvas di mobile):
1. **Login Admin (`route('admin.login')`):** Tombol **Masuk dengan Google** (`route('admin.google.redirect')`) + keterangan tegas hanya email resmi layanan kesehatan (email umum ditolak), serta panel simulator lokal jika mode lokal aktif.
2. **Dashboard Admin (`route('admin.dashboard')`):** Kartu ringkasan jumlah pasien, jadwal mendatang, dan status email reminder + tabel singkat terbaru.
3. **Data & Registrasi Awal Pasien (`route('admin.patients.index')`):** Form input data lengkap pasien (Nama Lengkap, Tanggal Lahir, NIK, Email, No. HP, Alamat, Catatan) dengan badge informasi *"Akun pasien otomatis dibuat & aktif setelah disimpan"*, plus tabel pencarian daftar pasien.
4. **Kelola Jadwal & Riwayat (`route('admin.schedules.index')`):** Form tambah jadwal kontrol + daftar jadwal dengan tombol **Tandai Selesai** (`route('admin.schedules.complete')`).
5. **Kirim Reminder Email (`route('admin.reminders.index')`):** Form pilih pasien/jadwal, template pesan cepat, input subjek & isi reminder (`route('admin.reminders.send')`), serta tabel riwayat pengiriman dengan badge `Terkirim`/`Gagal` dan tombol **Kirim Ulang** (`route('admin.reminders.resend')`).

ATURAN KETAT:
- HANYA ubah file di `resources/views/` (panel admin), `resources/css/`, `resources/js/`. Jangan ubah Backend.
- Jangan jalankan `git commit` atau `git push`.
- Jalankan `npm run build` dan pastikan bebas error.
```
