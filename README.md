# pulih
## API Jadwal Kontrol (hanya lokal dan testing)

Alamat dasar: `http://localhost:8000/api/jadwal` (jalankan `php artisan serve`).
Header: `Authorization: Bearer <token>`, isi token dari `.env` (`API_TOKEN_ADMIN`, `API_TOKEN_BACA`).
Untuk POST tambahkan `Content-Type: application/json`.
Route ini tidak aktif di production. Batasnya 60 permintaan per menit per IP.

| Metode | Alamat | Fungsi | Berhasil |
|---|---|---|---|
| GET | `/api/jadwal` | semua jadwal, 15 per halaman (`?page=2` untuk berikutnya) | 200 |
| GET | `/api/jadwal?id=1` | satu jadwal | 200 |
| POST | `/api/jadwal` | tambah (token admin) | 201 |

Body POST:

    {"id_pasien": 1, "tanggal_kontrol": "2027-01-10", "waktu_kontrol": "09:00", "poli_layanan": "Poli Umum"}

Validasi sama dengan form admin:

- `id_pasien` harus ada.
- `tanggal_kontrol` berformat YYYY-MM-DD dan `waktu_kontrol` HH:MM. Waktunya belum lewat.
- Pasien belum punya jadwal terjadwal di tanggal dan jam yang sama.
- `poli_layanan` wajib, maksimal 100 karakter.
- `catatan` opsional, maksimal 2000 karakter.

`id_admin` diambil dari data pasien dan status selalu `scheduled`. Keduanya diabaikan bila dikirim.

Kode status: 200, 201, 400, 401, 403, 404, 405, 422, 429, 500.
