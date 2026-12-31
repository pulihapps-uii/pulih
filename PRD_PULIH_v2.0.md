# Product Requirements Document (PRD)

# PULIH (v2.1 — Revisi Ulang & Spesifikasi UI/UX Website Responsif)

**Website Pengingat Email, Jadwal, dan Riwayat Kontrol Pasien PTM**

| Informasi          | Detail                                                                                                                                      |
| ------------------ | ------------------------------------------------------------------------------------------------------------------------------------------- |
| Nama produk        | **PULIH**                                                                                                                                   |
| Jenis produk       | Website pengingat (reminder via email), jadwal kontrol, dan riwayat kontrol pasien Penyakit Tidak Menular (PTM)                             |
| Versi dokumen      | **2.1** (Penulisan ulang PRD lengkap dengan spesifikasi referensi tampilan UI/UX portal pasien & adaptasi responsif mobile–desktop website) |
| Tanggal dokumen    | 16 Desember 2026                                                                                                                            |
| Status             | Revisi aktif untuk pengerjaan proyek Desember 2026                                                                                          |
| Tim                | Tim affh iyh                                                                                                                                |
| Project Manager    | Didar Muktafa Billah                                                                                                                        |
| Stack              | HTML, CSS, JavaScript, Bootstrap, Vite, Laravel (PHP), MySQL (phpMyAdmin / XAMPP)                                                           |
| Referensi UI       | [ui-reference-patient.jpg](docs/ui-reference-patient.jpg)                                                                                   |
| Dokumen sebelumnya | [PRD_PULIH_v1.2.md](file:///Users/didarmuktafabillah/Documents/EXPOsmt3/PULIH/PRD_PULIH_v1.2.md) (v1.4)                                     |

> **Ringkasan Prinsip Utama PULIH (v2.1):**
> 1. **Platform Website (Bukan Aplikasi Mobile Native):** Navigasi pada tampilan **mobile** wajib menggunakan **menu hamburger di bagian atas (header/off-canvas)** — **bukan** bottom navigation bar di bawah layar. Pada tampilan **desktop**, tata letak dan navigasi menyesuaikan layar lebar secara responsif.
> 2. **Registrasi Awal oleh Administrasi (Akun Otomatis):** Pasien tidak mendaftar mandiri. Petugas administrasi mencatat data pasien saat kontrol awal (Nama Lengkap, Tanggal Lahir, NIK, Email, No. HP, Alamat, dll.) dan sistem **secara otomatis membuat akun pasien** (`active`).
> 3. **Login Pasien Super Sederhana:** Pasien masuk ke website **hanya menggunakan Nama Lengkap dan Tanggal Lahir** (tanpa kata sandi/PIN).
> 4. **Login Admin via Google OAuth Faskes:** Admin masuk menggunakan **Akun Google (*Sign in with Google*)**, dibatasi **hanya email resmi layanan kesehatan** (email umum seperti `@gmail.com` ditolak).
> 5. **Reminder Khusus via Email & Portal Web Read-Only:** Admin menulis reminder di website dan mengirimkannya ke **email pasien**. Pasien **hanya menerima reminder melalui email**, sedangkan website digunakan pasien untuk **melihat Jadwal Kontrol** dan **melihat Riwayat Kontrol**. Sejak versi 2.2, pasien juga dapat **mengajukan** ganti atau batal jadwal; jadwal baru berubah setelah disetujui Admin.
> 6. **Referensi Desain Portal Pasien:** Tampilan portal pasien mengadaptasi estetika modern bersih dari [referensi UI terlampir](docs/ui-reference-patient.jpg) (kartu membulat, palet biru-indigo lembut, strip kalender mingguan) yang disesuaikan ulang untuk **website responsif ramah lansia**.

---

## 1. Ringkasan Produk

**PULIH** adalah **website** layanan kesehatan yang membantu petugas administrasi fasilitas kesehatan dalam mencatat registrasi awal pasien Penyakit Tidak Menular (PTM), mengelola jadwal serta riwayat kontrol, dan mengirimkan **pengingat (reminder) langsung ke email pasien**.

Alur kerja dirancang ringan bagi petugas administrasi dan sangat mudah digunakan oleh pasien (khususnya lansia):
- **Admin (Petugas Administrasi)** login menggunakan **Akun Google khusus email resmi layanan kesehatan**, menginput data pasien saat registrasi/kontrol awal sehingga **akun pasien terbuat otomatis**, mencatat jadwal serta riwayat kontrol, lalu menulis dan mengirim **reminder dari website ke email pasien**.
- **Pasien** menerima **reminder khusus melalui email**, dan dapat login ke website **hanya menggunakan Nama Lengkap dan Tanggal Lahir** untuk memantau **Jadwal Kontrol** mendatang serta **Riwayat Kontrol** sebelumnya melalui antarmuka website modern yang bersih, responsif, dan mudah dibaca di HP maupun desktop.

### 1.1 Masalah yang Diselesaikan

1. **Pasien pelupa melewatkan jadwal kontrol:** Pasien PTM (terutama lansia) sering lupa jadwal kontrol karena tidak menerima pengingat langsung di email dan tidak memiliki portal sederhana untuk melihat jadwal/riwayat kontrolnya.
2. **Hambatan login yang rumit:** Pasien kesulitan mengingat username dan kata sandi rumit; login cukup memakai **Nama Lengkap** dan **Tanggal Lahir**.
3. **Proses administrasi & pengiriman pengingat manual:** Petugas membutuhkan satu sistem web untuk mencatat pasien awal (sekaligus otomatis membuatkan akun), mencatat jadwal/riwayat kontrol, dan mengirim reminder email dengan status pengiriman yang terpantau.

### 1.2 Tujuan Produk

1. Mengotomatisasi pembuatan akun pasien segera setelah petugas administrasi mencatat data registrasi awal.
2. Menjamin pengiriman reminder jadwal kontrol dari web langsung ke **email pasien** dengan pencatatan status (`sent` / `failed`).
3. Menghadirkan **portal website pasien** yang bersih, responsif (mobile dengan navigasi hamburger atas, desktop dengan layout layar lebar), dan ramah lansia sesuai referensi visual yang ditentukan.
4. Menyelesaikan pengembangan dan pengujian tepat waktu pada **Desember 2026** dengan stack **HTML, CSS, JavaScript, Bootstrap, Vite, Laravel (PHP), dan MySQL (phpMyAdmin / XAMPP)**.

### 1.3 Indikator Keberhasilan (KPI)

| ID     | KPI                               | Target     | Cara Ukur                                                                                                    |
| ------ | --------------------------------- | ---------- | ------------------------------------------------------------------------------------------------------------ |
| KPI-01 | Reminder email berhasil terkirim  | ≥95%       | `reminder berstatus sent / total reminder yang dikirim × 100%`                                               |
| KPI-02 | Efisiensi registrasi & kirim info | ≤2 menit   | Waktu Admin dari input data pasien awal (akun otomatis terbuat) hingga mengirim email reminder               |
| KPI-03 | Kemudahan akses portal pasien     | 100% jelas | Pasien berhasil login hanya dengan Nama Lengkap & Tanggal Lahir dan menemukan jadwal/riwayat di mobile & desktop |

---

## 2. Pemangku Kepentingan

| Peran                   | Nama / Pihak              | Tanggung Jawab                                                                                                          |
| ----------------------- | ------------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| Project Manager (PM)    | Didar Muktafa Billah      | Perencanaan, koordinasi, pengendalian ruang lingkup & kualitas akhir.                                                   |
| System Analyst (SA)     | Keysha Indira Satya Putri | Analisis kebutuhan administrasi, alur pasien/admin, dokumentasi PRD & ERD.                                              |
| Backend Developer (BE)  | Farel Putra Ragil Wiyono  | Laravel (PHP), Google OAuth (Laravel Socialite), pembuatan akun otomatis, email reminder, MySQL (phpMyAdmin / XAMPP).   |
| Frontend Developer (FE) | Didar Muktafa Billah      | HTML, CSS, JavaScript, Bootstrap, Vite, implementasi UI portal pasien sesuai referensi (mobile hamburger & desktop).    |
| Quality Assurance (QA)  | Rizka Nabila Nuraini      | Pengujian registrasi awal, login Google Admin, login Pasien, jadwal/riwayat, email reminder, serta responsivitas UI.    |
| Pengguna Akhir          | Admin & Pasien PTM        | Mengelola data, jadwal, riwayat, & kirim email reminder (Admin); lihat jadwal, riwayat, & terima email (Pasien).        |

---

## 3. Ruang Lingkup

### 3.1 In Scope (Versi 2.1)

- **Login Admin (Google OAuth — Khusus Email Layanan Kesehatan):** Admin masuk ke panel administrasi menggunakan tombol **Masuk dengan Google (*Sign in with Google*)**, dibatasi hanya untuk domain/email resmi layanan kesehatan (email umum seperti `@gmail.com` otomatis ditolak).
- **Registrasi Awal Pasien oleh Administrasi (Pembuatan Akun Otomatis):** Admin mencatat data pasien saat kontrol awal (Nama Lengkap, Tanggal Lahir, NIK, Email, No. HP, Alamat, dan catatan administrasi). Begitu data disimpan, sistem **otomatis membuat akun pasien** (`active`).
- **Kelola Jadwal & Riwayat Kontrol oleh Admin:** Admin menambah/mengubah jadwal kontrol mendatang dan menandai jadwal yang sudah dilaksanakan (`completed`) agar masuk ke Riwayat Kontrol pasien.
- **Kirim Reminder dari Web ke Email Pasien:** Admin mengisi subjek & pesan reminder pada website lalu mengirimkannya langsung ke **email pasien** melalui SMTP/Laravel Mail, beserta riwayat status pengiriman (`sent` / `failed`) dan fitur **Kirim Ulang**.
- **Login Pasien Sederhana:** Pasien masuk ke portal website **hanya menggunakan Nama Lengkap dan Tanggal Lahir**.
- **Portal Website Pasien (Responsif Mobile & Desktop):**
  - Mengadaptasi gaya visual dari [referensi tampilan pasien](docs/ui-reference-patient.jpg) ke dalam antarmuka **website** (*read-only*): **Beranda Ringkasan**, **Jadwal Kontrol** (dilengkapi kalender mingguan), **Riwayat Kontrol**, dan **Detail Jadwal/Riwayat**.
  - **Mobile Website:** Menggunakan **menu hamburger di kiri atas (drawer/off-canvas)**, tanpa bottom navigation bar.
  - **Desktop Website:** Layout adaptif layar lebar dengan **navbar horizontal / sidebar** dan grid multi-kolom.
- **Penerimaan Reminder Khusus via Email:** Pasien hanya menerima pengingat melalui email pribadinya.

### 3.2 Out of Scope (Tidak Dikerjakan)

- ❌ **Pendaftaran / registrasi mandiri oleh pasien** (seluruh registrasi dilakukan di meja administrasi).
- ❌ **Pengiriman reminder via Telegram, WhatsApp, SMS, push notification, atau kotak masuk notifikasi terpisah di dalam web** (reminder pasien 100% melalui email).
- ❌ **Bottom Navigation Bar** bergaya aplikasi mobile native dan **tombol tambah (`+`) / booking jadwal mandiri** oleh pasien.
- ❌ **Nomor antrean** dan estimasi jam kedatangan.
- ❌ **Peran Dokter**, input hasil lab klinis mendalam, keputusan medis (`kontrol` / `rujuk`), dan **surat rujukan BPJS**.
- ❌ Pemisahan jalur BPJS / non-BPJS, pembayaran, telekonsultasi, laporan analitik kompleks, dan integrasi sistem faskes eksternal.

---

## 4. Peran dan Hak Akses

Hanya terdapat **2 peran** dalam sistem:

| Aktivitas                                                                 | Pasien | Admin |
| ------------------------------------------------------------------------- | :----: | :---: |
| Login menggunakan Akun Google (khusus email resmi layanan kesehatan)      |   —    |   ✓   |
| Mencatat data registrasi awal pasien (akun pasien terbuat otomatis)       |   —    |   ✓   |
| Melihat dan mencari daftar data pasien                                    |   —    |   ✓   |
| Menambah & memperbarui jadwal kontrol serta riwayat kontrol pasien        |   —    |   ✓   |
| Menulis isi reminder di website dan mengirimkannya ke email pasien        |   —    |   ✓   |
| Melihat status pengiriman reminder email (`sent` / `failed`) & kirim ulang |   —    |   ✓   |
| Login ke website hanya menggunakan Nama Lengkap dan Tanggal Lahir         |   ✓    |   —   |
| Melihat beranda ringkasan, jadwal kontrol, & detail jadwal miliknya di web |   ✓    |   —   |
| Melihat riwayat kontrol miliknya di web                                   |   ✓    |   —   |
| Menerima reminder pengingat melalui Email                                 |   ✓    |   —   |

---

## 5. Alur Bisnis End-to-End

Alur sistem terdiri dari 5 langkah utama:

1. **Login Admin:** Petugas administrasi login ke website menggunakan **Akun Google (*Sign in with Google*)** dengan **email resmi layanan kesehatan** (email umum ditolak).
2. **Registrasi Awal Pasien & Pembuatan Akun Otomatis:** Saat pasien datang untuk kontrol awal, petugas administrasi menginput data lengkap pasien (Nama Lengkap, Tanggal Lahir, NIK, Email, No. HP, Alamat, dll.) ke website. Saat disimpan, **sistem otomatis membuat akun pasien** berstatus `active`.
3. **Pencatatan Jadwal & Riwayat Kontrol:** Admin menambahkan jadwal kontrol berikutnya bagi pasien dan memperbarui status kontrol yang telah selesai menjadi riwayat kontrol.
4. **Pengiriman Reminder dari Web ke Email Pasien:** Admin memilih pasien, menuliskan isi reminder di website, lalu menekan **Kirim Reminder**. Sistem mengirimkannya langsung ke **email pasien** dan menyimpan status pengiriman (`sent` / `failed`) di MySQL.
5. **Akses Pasien (Email & Portal Website):**
   - Pasien **menerima reminder hanya lewat email**.
   - Pasien membuka website (baik di HP maupun desktop), **login hanya menggunakan Nama Lengkap dan Tanggal Lahir**, lalu melihat **Jadwal Kontrol** dan **Riwayat Kontrol** miliknya.

```mermaid
flowchart LR
    A1[Admin Login via Google<br/>Khusus Email Layanan Kesehatan] --> A2[Input Registrasi Awal Pasien<br/>Nama, Tgl Lahir, NIK, Email, dll.]
    A2 --> S1[Sistem Otomatis Membuat<br/>Akun Pasien Active]
    A2 --> A3[Admin Kelola Jadwal &<br/>Riwayat Kontrol]
    A3 --> A4[Admin Tulis Reminder di Web<br/>& Kirim]
    A4 --> S2[Sistem Kirim ke Email Pasien<br/>Status: Sent / Failed]
    S2 --> P1[Pasien Menerima Reminder<br/>Hanya lewat Email]
    S1 --> P2[Pasien Login Website<br/>Nama Lengkap + Tgl Lahir]
    A3 --> P3[Portal Web Pasien Responsif<br/>Lihat Jadwal & Riwayat Kontrol]
    P2 --> P3
```

### 5.1 Status Entitas Minimum

| Entitas                  | Status                                | Catatan                                                                                  |
| ------------------------ | ------------------------------------- | ---------------------------------------------------------------------------------------- |
| Akun Pasien              | `active`, `inactive`                  | Dibuat otomatis dan langsung `active` begitu Admin menyimpan data registrasi awal pasien. |
| Jadwal & Riwayat Kontrol | `scheduled`, `completed`, `cancelled` | `scheduled` tampil di **Jadwal Kontrol**; `completed` tampil di **Riwayat Kontrol**.      |
| Email Reminder           | `queued`, `sent`, `failed`            | Mencatat status pengiriman reminder dari web Admin ke alamat email pasien.               |

---

## 6. Kebutuhan Fungsional (Functional Requirements)

### 6.1 Ringkasan Fitur Inti

| No  | Fitur                                       | Deskripsi                                                                                                                | Aktor         | Prioritas |
| :-: | :------------------------------------------ | :----------------------------------------------------------------------------------------------------------------------- | :------------ | :-------: |
| 1   | **Login Admin (Google OAuth Faskes)**       | Admin masuk menggunakan Akun Google yang dibatasi khusus email resmi layanan kesehatan (menolak email umum).             | Admin         | Must      |
| 2   | **Registrasi Awal & Akun Pasien Otomatis**  | Admin mencatat data pasien saat kontrol awal (Nama, Tgl Lahir, NIK, Email, dll.) dan sistem otomatis membuat akun pasien. | Admin, Sistem | Must      |
| 3   | **Kelola Jadwal & Riwayat Kontrol**         | Admin menambahkan jadwal kontrol berikutnya dan menandai kontrol yang sudah selesai sebagai riwayat.                     | Admin         | Must      |
| 4   | **Kirim Reminder dari Web ke Email Pasien** | Admin menulis isi reminder di web lalu mengirimkannya langsung ke email pasien, beserta status kirim & kirim ulang.      | Admin, Sistem | Must      |
| 5   | **Login Pasien Sederhana**                  | Pasien masuk ke website hanya dengan memasukkan **Nama Lengkap** dan **Tanggal Lahir**.                                  | Pasien        | Must      |
| 6   | **Portal Web Pasien (Jadwal & Riwayat)**    | Pasien melihat beranda, jadwal kontrol (dengan strip kalender), riwayat kontrol, dan detailnya di mobile & desktop.      | Pasien        | Must      |

### 6.2 Daftar Kebutuhan Fungsional (FR)

| ID    | Modul / Fitur                         | Kebutuhan Sistem                                                                                                                                                              | Aktor         | Prioritas |
| ----- | ------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------- | :-------: |
| FR-01 | **Login Admin (Google OAuth Faskes)** | Admin login menggunakan **Akun Google (Google OAuth / Laravel Socialite)** dengan validasi ketat: hanya email resmi layanan kesehatan yang diizinkan; email umum (`@gmail.com`) ditolak. | Admin         | Must      |
| FR-02 | **Registrasi Awal Pasien oleh Admin** | Admin dapat menginput data pasien saat kontrol awal: Nama Lengkap, Tanggal Lahir, NIK, Email, No. HP, Alamat, dan catatan administrasi lainnya.                               | Admin         | Must      |
| FR-03 | **Pembuatan Akun Pasien Otomatis**    | Saat Admin menyimpan data registrasi pasien, sistem otomatis membuat entri akun pasien (`active`) tanpa pendaftaran mandiri oleh pasien.                                      | Sistem        | Must      |
| FR-04 | **Kelola Jadwal & Riwayat Kontrol**   | Admin dapat menambah, mengubah, dan menandai selesai (`completed`) jadwal kontrol pasien beserta catatan kontrol ringkas.                                                     | Admin         | Must      |
| FR-05 | **Tulis & Kirim Reminder ke Email**   | Admin memilih pasien, menulis subjek & isi pesan reminder di web (tersedia template cepat), lalu mengirimkannya ke email pasien via Laravel Mail (SMTP).                      | Admin, Sistem | Must      |
| FR-06 | **Status & Kirim Ulang Reminder**     | Admin melihat riwayat pengiriman reminder email beserta status (`sent` / `failed`), waktu kirim, dan tombol **Kirim Ulang** jika gagal.                                       | Admin         | Must      |
| FR-07 | **Login Pasien (Nama & Tgl Lahir)**   | Pasien login ke website hanya dengan memasukkan **Nama Lengkap** dan **Tanggal Lahir** yang cocok dengan data registrasi administrasi.                                        | Pasien        | Must      |
| FR-08 | **Beranda & Pencarian Pasien**        | Pasien melihat sapaan personal, kartu sorotan jadwal kontrol terdekat, pencarian jadwal/riwayat, serta filter kategori cepat (`Semua`, `Jadwal`, `Riwayat`).                  | Pasien        | Must      |
| FR-09 | **Lihat Jadwal Kontrol & Kalender**   | Pasien melihat jadwal kontrol mendatang melalui **strip kalender mingguan/bulanan** dan daftar kartu jadwal (tanggal, jam, poli/layanan, catatan) secara *read-only*.         | Pasien        | Must      |
| FR-10 | **Lihat Riwayat & Detail Kontrol**    | Pasien melihat daftar riwayat kontrol sebelumnya (`completed`) serta membuka detail masing-masing jadwal/riwayat kontrol.                                                     | Pasien        | Must      |
| FR-11 | **Navigasi Website Responsif**        | Pada mobile (`< 992px`), portal pasien menyediakan **menu hamburger di header atas (drawer)** tanpa bottom nav; pada desktop (`≥ 992px`), navigasi menyesuaikan layar lebar.  | Pasien        | Must      |
| FR-12 | **Terima Reminder via Email**         | Pasien menerima isi reminder yang dikirim Admin langsung di kotak masuk email miliknya dengan format rapi dan mudah dibaca.                                                   | Pasien        | Must      |
| FR-13 | **Ajukan Ganti / Batal Jadwal** | Pasien mengajukan ganti tanggal dan jam atau pembatalan dari detail jadwal, melihat statusnya, dan dapat menariknya. | Pasien | Should |
| FR-14 | **Putuskan Permintaan Jadwal** | Admin menyetujui atau menolak permintaan; bila disetujui, jadwal otomatis diperbarui dan pasien diberi tahu lewat email. | Admin | Should |

### 6.3 Aturan Bisnis Kritis

- **BR-01:** Login Admin menggunakan **Sign in with Google (Google OAuth)** dan **hanya** diizinkan bagi email resmi layanan kesehatan; akun Google dengan email umum/pribadi (seperti `@gmail.com`) wajib ditolak.
- **BR-02:** Pasien tidak mendaftar sendiri; akun pasien dibuat **secara otomatis** oleh sistem saat petugas administrasi menyimpan data registrasi awal pasien.
- **BR-03:** Login pasien **hanya** menggunakan kombinasi **Nama Lengkap** dan **Tanggal Lahir** yang sesuai dengan data registrasi administrasi yang berstatus `active`.
- **BR-04:** Pasien **hanya menerima reminder melalui email**. Isi reminder dibuat Admin melalui website dan dikirim langsung ke alamat email pasien yang tercatat.
- **BR-05:** Pasien hanya dapat melihat jadwal kontrol dan riwayat kontrol miliknya sendiri, tanpa akses ke data pasien lain. Pasien tidak dapat mengubah jadwal secara langsung; pasien hanya dapat mengajukan permintaan ganti atau batal (BR-08).
- **BR-06:** Isi reminder email wajib singkat, sopan, jelas, dan **tidak memuat data medis sensitif** (seperti diagnosis detail atau hasil laboratorium).
- **BR-07:** Setiap pengiriman email reminder wajib tercatat di database lengkap dengan Admin pengirim, Pasien penerima, email tujuan, waktu kirim, dan status pengirimannya.
- **BR-08:** Permintaan ganti atau batal jadwal dari pasien **tidak mengubah jadwal sebelum disetujui Admin**. Hanya untuk jadwal terjadwal yang belum lewat, maksimal satu permintaan menunggu per jadwal, dan dapat ditarik selama belum diputuskan. Tanggal baru tidak boleh sudah lewat atau bentrok dengan jadwal lain pasien itu. Keputusan diberitahukan lewat email tanpa memuat alasan pasien maupun catatan petugas.

---

## 7. User Stories dan Acceptance Criteria

### US-01 — Login Admin dengan Akun Google Layanan Kesehatan (Admin)
**Sebagai** Admin (petugas administrasi), **saya ingin** login menggunakan Akun Google resmi layanan kesehatan **agar** proses masuk cepat, aman, dan tertutup dari email umum.

**Acceptance criteria:**
- Halaman login Admin menyediakan tombol **Masuk dengan Google** (*Sign in with Google*).
- Sistem memvalidasi bahwa email Google yang dipakai berasal dari domain/akun resmi layanan kesehatan.
- Akun Google dengan email umum/pribadi (misalnya `@gmail.com`) ditolak dengan pesan kesalahan yang jelas.

### US-02 — Registrasi Awal Pasien & Pembuatan Akun Otomatis (Admin)
**Sebagai** Admin, **saya ingin** mencatat seluruh data pasien saat kontrol awal di web dan sistem otomatis membuatkan akun pasien **agar** pasien tidak perlu mendaftar sendiri.

**Acceptance criteria:**
- Admin mengisi Nama Lengkap, Tanggal Lahir, NIK, Email, No. HP, Alamat, dan catatan tambahan.
- Sistem memvalidasi format NIK, email, serta mencegah duplikasi NIK.
- Saat disimpan, data pasien masuk ke MySQL dan **akun pasien otomatis dibuat (`active`)**.

### US-03 — Kelola Jadwal & Riwayat Kontrol Pasien (Admin)
**Sebagai** Admin, **saya ingin** mencatat jadwal kontrol dan memperbarui status kontrol pasien **agar** jadwal mendatang dan riwayat kontrol langsung muncul di portal pasien.

**Acceptance criteria:**
- Admin dapat menambahkan jadwal kontrol baru (tanggal, waktu, poli/layanan, catatan).
- Admin dapat menandai jadwal sebagai `completed` sehingga berpindah ke **Riwayat Kontrol** pasien.

### US-04 — Kirim Reminder dari Web ke Email Pasien & Pantau Status (Admin)
**Sebagai** Admin, **saya ingin** menulis isi reminder di website dan mengirimkannya ke email pasien **agar** pasien menerima pengingat di email dan saya bisa memantau statusnya.

**Acceptance criteria:**
- Admin memilih pasien (dapat dikaitkan dengan jadwal kontrol), mengisi subjek dan isi reminder, lalu menekan **Kirim Reminder**.
- Sistem mengirim email melalui SMTP/Laravel Mail dan mencatat status `sent` atau `failed`.
- Riwayat pengiriman menampilkan tombol **Kirim Ulang** apabila statusnya `failed`.

### US-05 — Login Pasien dengan Nama Lengkap & Tanggal Lahir (Pasien)
**Sebagai** Pasien, **saya ingin** login ke website hanya dengan Nama Lengkap dan Tanggal Lahir **agar** saya tidak kesulitan mengingat username atau password.

**Acceptance criteria:**
- Form login pasien hanya memiliki 2 input: **Nama Lengkap** dan **Tanggal Lahir**, dengan tombol utama biru-indigo.
- Jika cocok dengan data registrasi aktif, pasien diarahkan ke **Beranda Pasien**.
- Jika tidak cocok, sistem menampilkan pesan kesalahan dengan bahasa yang jelas dan ramah.

### US-06 — Melihat Jadwal & Riwayat Kontrol di Website Responsif (Pasien)
**Sebagai** Pasien, **saya ingin** melihat jadwal kontrol mendatang dan riwayat kontrol sebelumnya dengan tampilan bersih di HP maupun komputer **agar** informasi mudah saya baca tanpa bingung navigasi.

**Acceptance criteria:**
- Di **mobile**, navigasi menggunakan **menu hamburger di kiri atas** (membuka drawer menu) dan **tidak** menampilkan bottom navigation bar.
- Di **desktop**, navigasi menyesuaikan layar lebar (navbar horizontal / sidebar) dengan grid kartu multi-kolom yang proporsional.
- Halaman **Beranda** menampilkan sapaan, kartu sorotan jadwal terdekat (gradien biru-indigo), pencarian/filter, dan daftar ringkas terbaru.
- Halaman **Jadwal Kontrol** menampilkan strip kalender mingguan dan daftar kartu jadwal (*read-only*, tanpa tombol `+`).
- Halaman **Riwayat Kontrol** menampilkan daftar kontrol selesai beserta tampilan detail ketika kartu diklik.

### US-07 — Menerima Reminder lewat Email (Pasien)
**Sebagai** Pasien, **saya ingin** menerima pengingat jadwal kontrol langsung di email saya **agar** saya selalu ingat waktu kontrol tanpa harus membuka website terus-menerus.

**Acceptance criteria:**
- Reminder yang ditulis Admin di web masuk ke kotak masuk email pasien dengan tampilan rapi, mencantumkan nama pasien, jadwal/isi pengingat, dan identitas faskes.

---

## 8. Kebutuhan Nonfungsional

| ID     | Kategori            | Kebutuhan / Kriteria                                                                                                                               |
| ------ | ------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| NFR-01 | Keamanan Dasar      | Autentikasi Admin via Google OAuth (khusus email faskes, tolak email umum), proteksi CSRF Laravel, validasi server-side, dan isolasi data pasien.  |
| NFR-02 | Responsif Website   | Mobile-first responsif dengan Bootstrap 5: mobile (`< 992px`) memakai menu hamburger atas (off-canvas), desktop (`≥ 992px`) memakai layout lebar.  |
| NFR-03 | Ramah Lansia        | Kontras teks tinggi (`#1A1D3B` di atas latar putih/lavender lembut), ukuran teks dasar ≥ `16px`, target sentuh tombol ≥ `44px`, bahasa sederhana.  |
| NFR-04 | Kinerja             | Aset CSS/JS dikompilasi ringan via Vite, waktu muat halaman ≤ 3 detik, dan pengiriman email reminder tertangani rapi tanpa membuat UI macet.       |
| NFR-05 | Kemudahan Perawatan | Kode Laravel bersih dan skema database ringkas (5 tabel inti di MySQL / phpMyAdmin XAMPP) agar mudah dikembangkan & diuji.                         |

---

## 9. Kebutuhan Data (5 Tabel Inti — MySQL / phpMyAdmin XAMPP)

Skema database menggunakan **MySQL** yang dikelola melalui **phpMyAdmin (XAMPP)** dengan **5 tabel inti**:

| Tabel               | Isi Utama                                                                                                                                                                     |
| ------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `admins`            | `id` (PK), `google_id` (UK), `nama`, `email` (UK — email Google resmi layanan kesehatan), `avatar`, `created_at`, `updated_at`                                                |
| `patients`          | `id` (PK), `id_admin` (FK → `admins.id`), `nik` (UK), `nama_lengkap`, `tanggal_lahir`, `email` (UK), `no_hp`, `alamat`, `catatan_admin`, `created_at`, `updated_at`           |
| `patient_accounts`  | `id` (PK), `id_pasien` (FK, UK → `patients.id`), `status` (`active`/`inactive`), `dibuat_otomatis_pada`, `terakhir_login_pada`                                                |
| `control_schedules` | `id` (PK), `id_pasien` (FK → `patients.id`), `id_admin` (FK → `admins.id`), `tanggal_kontrol`, `waktu_kontrol`, `poli_layanan`, `catatan`, `status` (`scheduled`/`completed`/`cancelled`), `created_at`, `updated_at` |
| `email_reminders`   | `id` (PK), `id_admin` (FK → `admins.id`), `id_pasien` (FK → `patients.id`), `id_jadwal` (FK nullable → `control_schedules.id`), `subjek`, `isi_pesan`, `email_tujuan`, `status_kirim` (`queued`/`sent`/`failed`), `dikirim_pada`, `created_at` |

---

## 10. Spesifikasi Desain UI/UX & Referensi Tampilan Website

### 10.1 Referensi Visual Portal Pasien

Tampilan sisi pengguna (**Pasien**) mengacu pada gaya desain berikut dan diadaptasi khusus untuk **website responsif** (bukan aplikasi mobile native):

![Referensi Tampilan Portal Pasien](docs/ui-reference-patient.jpg)

### 10.2 Sistem Desain Visual (Design Tokens)

| Elemen          | Spesifikasi Adaptasi dari Referensi                                                                                       |
| --------------- | ------------------------------------------------------------------------------------------------------------------------- |
| Latar Halaman   | Soft Ice Lavender (`#F4F7FF` / `#EEF2FF`) agar nyaman dipandang dan tidak menyilaukan mata.                               |
| Permukaan Kartu | Putih bersih (`#FFFFFF`) dengan *border-radius* membulat (`20px–24px`) dan bayangan halus; kartu daftar sekunder `#F1F5FF`. |
| Warna Primer    | Gradien Royal Indigo – Electric Blue (`#4F46E5` → `#3B82F6`) untuk kartu sorotan jadwal terdekat, strip kalender, dan CTA. |
| Aksen Badge     | Soft Blush Pink (`#FCE7F3`, ikon `#EC4899`) & Soft Indigo (`#E0E7FF`, ikon `#4F46E5`) untuk badge ikon di sisi kiri kartu. |
| Warna Teks      | Deep Navy (`#1A1D3B`) untuk judul & angka utama (kontras tinggi), Slate Gray (`#64748B`) untuk teks pendukung.            |
| Tipografi       | Sans-serif bersih dan ramah lansia (`Plus Jakarta Sans` atau `Atkinson Hyperlegible`), ukuran body minimal `16px`.        |

### 10.3 Aturan Navigasi & Adaptasi Responsif (Mobile vs Desktop)

Karena PULIH adalah **website**, navigasi tidak mengikuti pola *bottom tab bar* aplikasi native yang ada di bagian bawah gambar referensi:

| Breakpoint | Pola Navigasi | Tata Letak Konten (Layout) |
| ---------- | ------------- | -------------------------- |
| **Mobile Website** (`< 992px`) | **Top Header Bar** dengan **tombol Menu Hamburger (`☰`) di kiri atas** (membuka *Bootstrap Offcanvas Drawer* berisi: *Beranda*, *Jadwal Kontrol*, *Riwayat Kontrol*, *Profil*, dan *Keluar*) + avatar/inisial pasien di kanan atas. **Bottom navigation bar dihapus total.** | Layout 1 kolom yang lega: sapaan di atas, search bar rounded + filter pill, kartu sorotan jadwal (bisa *swipe* horizontal atau tersusun vertikal), strip kalender mingguan penuh, dan daftar kartu jadwal/riwayat di bawahnya. |
| **Desktop Website** (`≥ 992px`) | **Top Navbar Horizontal** (Logo **PULIH** di kiri, tautan menu *Beranda*, *Jadwal Kontrol*, *Riwayat Kontrol* di tengah, info profil pasien & tombol *Keluar* di kanan) **atau** **Sidebar kiri tetap** (lebar ~240px) dengan konten utama terpusat (`max-width: 1200px`). | Pemanfaatan layar lebar yang proporsional:<br>• **Beranda:** Header sapaan + search bar sejajar di atas; **kartu sorotan jadwal terdekat tampil dalam grid 2–3 kolom**; daftar riwayat terbaru tampil lebar dengan informasi lengkap.<br>• **Jadwal Kontrol:** Layout **2 kolom** — kolom kiri berisi header bulan & **kalender mingguan/bulanan bergaya pill biru-indigo**, kolom kanan berisi **daftar kartu jadwal kontrol** pada tanggal/minggu terpilih.<br>• **Detail Jadwal/Riwayat:** Ditampilkan dalam kartu terpusat rapi atau modal/panel detail di sisi kanan. |

### 10.4 Pemetaan Layar Referensi ke Halaman Website Pasien

| Referensi pada Gambar | Adaptasi Menjadi Halaman Website PULIH | Elemen yang Dipertahankan | Elemen yang Disesuaikan / Dihapus |
| --------------------- | -------------------------------------- | ------------------------- | --------------------------------- |
| **Layar 1 (Kiri)** — *Hello, John!* | **Beranda Pasien (`/`)** | Header sapaan (`Halo, [Nama]!`), kolom pencarian membulat, filter pill berkategori (`• Jadwal`, `Riwayat`), **kartu gradien biru-indigo** untuk sorotan jadwal terdekat, dan daftar kartu lembut di bagian bawah (*Riwayat Terbaru*). | **Hapus bottom navigation bar**; aktifkan **hamburger menu kiri atas** di mobile & navbar/sidebar di desktop. |
| **Layar 2 (Tengah)** — *Sep 2020 & Tasks* | **Halaman Jadwal Kontrol (`/jadwal`)** | Judul bulan & tahun tebal (`Desember 2026`), **strip kalender mingguan biru-indigo** dengan indikator tanggal aktif berkapsul putih, dan kartu-kartu jadwal putih mengambang dengan badge ikon + jam kontrol. | **Hapus tombol melayang `+`** (pasien *read-only*, tidak membuat jadwal/booking). Di desktop dibuat 2 kolom (kalender kiri, daftar jadwal kanan). |
| **Layar 3 (Kanan)** — *New Task* | **Adaptasi menjadi Detail Jadwal/Riwayat & Halaman Login Pasien** | Gaya kartu bersih membulat, tipografi label & nilai yang lega, chip kategori layanan (mis. *Poli Penyakit Dalam*, *Cek Tensi*, *Kontrol PTM*), serta tombol biru-indigo penuh. | Diubah dari form pembuatan tugas menjadi:<br>1. **Detail Jadwal / Riwayat Kontrol** (*read-only* lengkap dengan catatan faskes & status email reminder).<br>2. **Halaman Login Pasien** (hanya 2 input: **Nama Lengkap** & **Tanggal Lahir** + tombol **Masuk**). |

### 10.5 Daftar Halaman Minimum (Pasien & Admin)

| Peran  | Halaman / Kanal Minimum                                                                                                                                                                                                                       |
| ------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Pasien | 1. **Login Pasien** (2 input: Nama Lengkap & Tanggal Lahir)<br>2. **Beranda Pasien** (sapaan, kartu sorotan jadwal terdekat, pencarian/filter, ringkasan riwayat)<br>3. **Jadwal Kontrol** (kalender mingguan biru-indigo + daftar jadwal mendatang)<br>4. **Riwayat Kontrol & Detail** (daftar kontrol selesai + tampilan detail catatan)<br>5. **Email Pasien** (kanal tunggal untuk menerima reminder dari Admin) |
| Admin  | 1. **Login Admin** (tombol *Sign in with Google* khusus email resmi layanan kesehatan)<br>2. **Data & Registrasi Awal Pasien** (form input data lengkap pasien + pembuatan akun otomatis)<br>3. **Kelola Jadwal & Riwayat Kontrol** (tambah/edit jadwal & tandai selesai)<br>4. **Kirim Reminder Email** (form isi reminder di web + riwayat status pengiriman `sent`/`failed` & kirim ulang) |

---

## 11. Rancangan Teknis Ringkas

- **Frontend:** HTML, CSS, JavaScript, **Bootstrap 5**, **Vite**, Laravel Blade — menerapkan sistem desain referensi (palet `#4F46E5`–`#3B82F6`, latar `#F4F7FF`, kartu membulat, *Bootstrap Offcanvas* untuk menu hamburger mobile, serta grid responsif desktop).
- **Backend:** **Laravel (PHP)** — autentikasi Admin via **Google OAuth (Laravel Socialite)** dengan validasi domain email layanan kesehatan, registrasi awal pasien + auto-create akun, autentikasi Pasien (Nama Lengkap + Tanggal Lahir), CRUD jadwal & riwayat kontrol, serta pengiriman reminder via **Laravel Mail (SMTP)**.
- **Database:** **MySQL** yang dikelola menggunakan **phpMyAdmin dengan XAMPP** (5 tabel inti: `admins`, `patients`, `patient_accounts`, `control_schedules`, `email_reminders`).

```mermaid
flowchart TD
    A[Browser Admin — Desktop/Mobile<br/>HTML, CSS, JS, Bootstrap, Vite] --> C[Laravel Backend PHP]
    B[Browser Pasien — Mobile Hamburger / Desktop<br/>Lihat Jadwal & Riwayat Kontrol] --> C
    C --> D[(MySQL via phpMyAdmin / XAMPP<br/>5 Tabel Inti)]
    C --> E[Google OAuth 2.0<br/>Khusus Email Layanan Kesehatan]
    C --> F[Laravel Mail / SMTP]
    F --> G[Email Pasien<br/>Menerima Reminder]
```

---

## 12. Jadwal Pengerjaan Ringkas (Desember 2026)

| Tahap                         | Target Waktu        | Output Utama                                                                                                                                       |
| ----------------------------- | ------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| Finalisasi PRD v2.1 & Setup   | 8–16 Desember 2026  | Pengesahan PRD v2.1 (termasuk spesifikasi UI/UX referensi & navigasi responsif), setup Laravel + Vite + Bootstrap + MySQL (XAMPP).                 |
| Implementasi Backend          | 11–16 Desember 2026 | Migrasi 5 tabel, login Google OAuth Admin (khusus email faskes), registrasi pasien + auto-create akun, login pasien, CRUD jadwal/riwayat, email.   |
| Implementasi Frontend & UI/UX | 16–18 Desember 2026 | Implementasi portal pasien sesuai referensi visual (hamburger mobile + adaptasi desktop), serta penyelarasan UI panel Admin.                       |
| Testing & Finalisasi          | 19–20 Desember 2026 | Uji end-to-end seluruh fitur, uji pengiriman email reminder, uji responsivitas mobile/desktop, perbaikan bug, siap demo.                           |

---

## 13. Riwayat Perubahan

| Versi   | Tanggal              | Perubahan                                                                                                                                                                                                                                            |
| ------- | -------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1.0–1.4 | Okt–Nov 2026         | Versi awal hingga 8 fitur inti lengkap (booking, jadwal kontrol, antrean, kehadiran, riwayat medis, rujukan).                                                                                                                                        |
| 2.0     | 8 Desember 2026      | Penyederhanaan awal (pivot MVP) berfokus pada alur notifikasi pasien.                                                                                                                                                                                |
| 2.0 Rev | 10 Desember 2026     | Penyesuaian alur: registrasi awal oleh Administrasi (akun otomatis), login Admin via Google OAuth khusus email faskes, login Pasien (Nama & Tgl Lahir), reminder khusus via Email, lihat Jadwal & Riwayat di web, stack Laravel + Bootstrap + Vite + MySQL (XAMPP). |
| **2.1** | **16 Desember 2026** | **Penulisan ulang PRD lengkap & penambahan Spesifikasi UI/UX Website Responsif:** Melampirkan gambar referensi tampilan portal pasien ([ui-reference-patient.jpg](docs/ui-reference-patient.jpg)), mendefinisikan sistem desain (palet biru-indigo & kartu membulat), pemetaan layar ke halaman pasien (*read-only* tanpa tombol `+`), serta aturan tegas navigasi website: **menu hamburger di atas (off-canvas) pada tampilan mobile** (menghapus *bottom navigation bar*) dan **tata letak adaptif layar lebar pada tampilan desktop**. |
| **2.2** | **31 Desember 2026** | Pasien dapat mengajukan ganti atau batal jadwal dengan persetujuan Admin (FR-13, FR-14, BR-08; BR-05 direvisi). |
