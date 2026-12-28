<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreScheduleRequest;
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

        $id = $request->query('id');
        abort_unless(is_string($id) && ctype_digit($id), 400, 'ID harus angka');

        $jadwal = ControlSchedule::find($id);
        abort_if($jadwal === null, 404, 'Data tidak ada');

        return response()->json(['data' => $jadwal]);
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
