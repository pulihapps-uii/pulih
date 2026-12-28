# pulih
## API Jadwal Kontrol (hanya lokal)

Alamat dasar: `http://localhost:8000/api/jadwal` (jalankan `php artisan serve`).
Header: `Authorization: Bearer <token>`, isi token dari `.env` (`API_TOKEN_ADMIN`, `API_TOKEN_BACA`).

| Metode | Alamat | Fungsi | Berhasil |
|---|---|---|---|
| GET | `/api/jadwal` | semua jadwal | 200 |
| GET | `/api/jadwal?id=1` | satu jadwal | 200 |
| POST | `/api/jadwal` | tambah (token admin) | 201 |

Body POST:

    {"id_pasien": 1, "id_admin": 1, "tanggal_kontrol": "2027-01-10", "waktu_kontrol": "09:00", "poli_layanan": "Poli Umum"}

Validasi: `id_pasien` dan `id_admin` harus ada; `tanggal_kontrol` YYYY-MM-DD; `waktu_kontrol` HH:MM;
`poli_layanan` wajib, maksimal 100 karakter; `status` (opsional) scheduled/completed/cancelled; `catatan` opsional.

Kode status: 200, 201, 400, 401, 403, 404, 405, 422, 500.
