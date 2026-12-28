# pulih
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

DELETE menghapus jadwal `scheduled` atau `cancelled`. Jadwal `completed` ditolak (409) karena riwayat pasien.

`id` yang kosong atau bukan angka dibalas 400, dan `id` yang tidak ada dibalas 404.

Kode status: 200, 201, 400, 401, 403, 404, 405, 409, 422, 429, 500.
