<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ReadsSearchTerm;
use App\Http\Controllers\Concerns\RendersPage;
use App\Http\Requests\Admin\StorePatientRequest;
use App\Models\Patient;
use App\Models\PatientAccount;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PatientController
{
    use ReadsSearchTerm, RendersPage;

    public function index(Request $request): View|JsonResponse
    {
        $search = $this->searchTerm($request);
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $patients = Patient::query()
            ->with('account')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->whereRaw("nama_lengkap like ? escape '!'", [$like])
                ->orWhereRaw("nik like ? escape '!'", [$like])
                ->orWhereRaw("email like ? escape '!'", [$like])))
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return $this->page('admin.patients.index', compact('patients', 'search'));
    }

    public function store(StorePatientRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $hasTwin = $this->hasSameNameAndBirthDate($data['nama_lengkap'], $data['tanggal_lahir']);

        // Pasien dan akunnya harus tersimpan bersama, atau tidak sama sekali (BR-02, FR-03).
        $patient = DB::transaction(function () use ($data, $request) {
            $patient = Patient::query()->create([...$data, 'id_admin' => $request->user('admin')->id]);

            $patient->account()->create([
                'status' => PatientAccount::STATUS_ACTIVE,
                'dibuat_otomatis_pada' => now(),
            ]);

            return $patient;
        });

        $redirect = redirect()->route('admin.patients.index')
            ->with('success', "Pasien {$patient->nama_lengkap} tersimpan dan akunnya sudah aktif.");

        // Login pasien menolak data kembar, jadi petugas perlu tahu sekarang.
        return $hasTwin
            ? $redirect->with('warning', 'Ada pasien lain dengan nama dan tanggal lahir yang sama. Keduanya belum bisa login ke portal.')
            : $redirect;
    }

    private function hasSameNameAndBirthDate(string $name, string $birthDate): bool
    {
        return Patient::query()
            ->whereDate('tanggal_lahir', $birthDate)
            ->pluck('nama_lengkap')
            ->contains(fn (string $existing) => Str::lower(Str::squish($existing)) === Str::lower($name));
    }
}
