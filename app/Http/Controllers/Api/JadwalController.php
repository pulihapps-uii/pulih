<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreScheduleRequest;
use App\Http\Requests\Admin\UpdateScheduleRequest;
use App\Models\ControlSchedule;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    /** GET /api/jadwal (15 per halaman) atau /api/jadwal?id=1 (satu). */
    public function index(Request $request): JsonResponse
    {
        $this->peran($request);

        if (! $request->has('id')) {
            return response()->json(ControlSchedule::query()->orderBy('id')->paginate(15));
        }

        return response()->json(['data' => $this->jadwal($request)]);
    }

    /** POST /api/jadwal, hanya token admin. */
    public function store(Request $request): JsonResponse
    {
        abort_unless($this->peran($request) === 'admin', 403, 'Akses ditolak');
        abort_unless(is_array(json_decode($request->getContent(), true)), 400, 'JSON tidak valid');

        // Dibuat di sini, bukan lewat parameter method, supaya token dan JSON diperiksa lebih dulu.
        // Validasinya langsung berjalan saat objeknya dibuat.
        $data = app(StoreScheduleRequest::class)->validated();

        $jadwal = ControlSchedule::query()->create([
            ...$data,
            'id_admin' => Patient::query()->findOrFail($data['id_pasien'])->id_admin,
            'status' => ControlSchedule::STATUS_SCHEDULED,
        ]);

        return response()->json(['data' => $jadwal], 201);
    }

    /** PUT /api/jadwal?id=1, hanya token admin dan hanya untuk jadwal yang masih terjadwal. */
    public function update(Request $request): JsonResponse
    {
        abort_unless($this->peran($request) === 'admin', 403, 'Akses ditolak');
        $jadwal = $this->jadwal($request);
        abort_unless($jadwal->status === ControlSchedule::STATUS_SCHEDULED, 409, 'Hanya jadwal yang masih terjadwal yang bisa diubah.');
        abort_unless(is_array(json_decode($request->getContent(), true)), 400, 'JSON tidak valid');

        // Form request mencari jadwalnya di parameter route, padahal di API id-nya ada di query.
        $request->route()->setParameter('schedule', $jadwal);
        $data = app(UpdateScheduleRequest::class)->validated();
        // Sama seperti form ubah: catatan yang tidak dikirim atau kosong berarti dihapus.
        $data['catatan'] ??= null;
        $jadwal->update($data);

        return response()->json(['data' => $jadwal]);
    }

    /** DELETE /api/jadwal?id=1, hanya token admin. */
    public function destroy(Request $request): JsonResponse
    {
        abort_unless($this->peran($request) === 'admin', 403, 'Akses ditolak');
        $jadwal = $this->jadwal($request);
        abort_if($jadwal->status === ControlSchedule::STATUS_COMPLETED, 409, 'Jadwal yang sudah selesai adalah riwayat pasien, jadi tidak bisa dihapus.');

        // Menghapusnya membuat reminder kehilangan jadwal, padahal yang gagal masih bisa dikirim ulang.
        abort_if($jadwal->emailReminders()->exists(), 409, 'Jadwal yang sudah punya reminder tidak bisa dihapus. Batalkan lewat panel admin.');

        $jadwal->delete();

        return response()->json(['message' => 'Jadwal dihapus.']);
    }

    /** Jadwal sesuai ?id=. */
    private function jadwal(Request $request): ControlSchedule
    {
        $id = $request->query('id');
        abort_unless(is_string($id) && ctype_digit($id), 400, 'ID harus angka');

        $jadwal = ControlSchedule::find($id);
        abort_if($jadwal === null, 404, 'Data tidak ada');

        return $jadwal;
    }

    private function peran(Request $request): string
    {
        $token = (string) $request->bearerToken();
        abort_if($token === '', 401, 'Token tidak ada');

        foreach (['admin', 'baca'] as $peran) {
            $asli = (string) config("services.api.token_{$peran}");

            if ($asli !== '' && hash_equals($asli, $token)) {
                return $peran;
            }
        }

        abort(401, 'Token tidak valid');
    }
}
