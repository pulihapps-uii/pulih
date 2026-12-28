<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ReadsSearchTerm;
use App\Http\Controllers\Concerns\RendersPage;
use App\Http\Requests\Admin\StorePatientRequest;
use App\Http\Requests\Admin\UpdatePatientRequest;
use App\Models\Patient;
use App\Models\PatientAccount;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PatientController
{
    use ReadsSearchTerm, RendersPage;

    public function index(Request $request): View|JsonResponse
    {
        $search = $this->searchTerm($request);
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $patients = Patient::query()
            ->with(['account', 'controlSchedules' => fn ($query) => $query->upcoming()])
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

    public function update(UpdatePatientRequest $request, Patient $patient): RedirectResponse
    {
        $data = $request->validated();
        $patient->update($data);

        $redirect = redirect()->route('admin.patients.index')
            ->with('success', "Data {$patient->nama_lengkap} diperbarui.");

        return $this->hasSameNameAndBirthDate($data['nama_lengkap'], $data['tanggal_lahir'], $patient->id)
            ? $redirect->with('warning', 'Ada pasien lain dengan nama dan tanggal lahir yang sama. Keduanya belum bisa login ke portal.')
            : $redirect;
    }

    /** Aktifkan atau nonaktifkan akun portal. Data dan riwayat pasien tetap tersimpan. */
    public function account(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([PatientAccount::STATUS_ACTIVE, PatientAccount::STATUS_INACTIVE])],
        ]);

        // Pasien lama yang belum punya akun ikut dibuatkan.
        $account = $patient->account()->firstOrNew();
        $account->fill(['status' => $data['status']]);
        $account->dibuat_otomatis_pada ??= now();
        $account->save();

        $label = $data['status'] === PatientAccount::STATUS_ACTIVE ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.patients.index')
            ->with('success', "Akun {$patient->nama_lengkap} {$label}.");
    }

    /** Hanya untuk pasien tanpa jadwal dan reminder, mis. salah daftar. Akunnya ikut terhapus (cascade). */
    public function destroy(Patient $patient): RedirectResponse
    {
        if ($patient->controlSchedules()->exists() || $patient->emailReminders()->exists()) {
            return redirect()->route('admin.patients.index')
                ->with('error', "{$patient->nama_lengkap} sudah punya jadwal atau reminder, jadi tidak bisa dihapus. Nonaktifkan akunnya saja.");
        }

        $patient->delete();

        return redirect()->route('admin.patients.index')
            ->with('success', "Pasien {$patient->nama_lengkap} dihapus.");
    }

    private function hasSameNameAndBirthDate(string $name, string $birthDate, ?int $exceptId = null): bool
    {
        return Patient::query()
            ->when($exceptId, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->whereDate('tanggal_lahir', $birthDate)
            ->pluck('nama_lengkap')
            ->contains(fn (string $existing) => Str::lower(Str::squish($existing)) === Str::lower($name));
    }
}
