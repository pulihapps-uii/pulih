<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ControlSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    /** GET /api/jadwal (semua) atau /api/jadwal?id=1 (satu). */
    public function index(Request $request): JsonResponse
    {
        $this->peran($request);

        if (! $request->has('id')) {
            return response()->json(['data' => ControlSchedule::all()]);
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

        $data = $request->validate([
            'id_pasien' => ['required', 'integer', 'exists:patients,id'],
            'id_admin' => ['required', 'integer', 'exists:admins,id'],
            'tanggal_kontrol' => ['required', 'date_format:Y-m-d'],
            'waktu_kontrol' => ['required', 'date_format:H:i'],
            'poli_layanan' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string'],
            'status' => ['sometimes', 'in:scheduled,completed,cancelled'],
        ]);

        return response()->json(['data' => ControlSchedule::create($data)], 201);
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
