<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\ShowsLoginPage;
use App\Http\Requests\PatientLoginRequest;
use App\Models\Patient;
use App\Models\PatientAccount;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientAuthController
{
    use ShowsLoginPage;

    public function showLogin(Request $request): View|Response
    {
        return $this->loginPage($request, 'patient.auth.login');
    }

    public function login(PatientLoginRequest $request): RedirectResponse
    {
        $name = Str::lower($request->validated('nama_lengkap'));

        // Tanggal lahir adalah satu-satunya "rahasia", jadi percobaan tebakan harus dibatasi.
        // Kunci => [percobaan gagal maksimal, lama hitungan dalam detik].
        $limits = [
            'patient-login:'.sha1($name.'|'.$request->ip()) => [5, 60],
            'patient-login-ip:'.$request->ip() => [30, 60],
            // Tanpa IP, supaya batas per nama tidak bisa dilewati dengan berganti IP.
            'patient-login-name:'.sha1($name) => [20, 60],
            // Harian, karena 20 per menit masih cukup untuk menebak tanggal lahir seseorang dalam sehari.
            'patient-login-name-day:'.sha1($name) => [50, 86400],
        ];

        foreach ($limits as $key => [$maxAttempts]) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $seconds = RateLimiter::availableIn($key);
                $wait = $seconds > 60 ? ceil($seconds / 3600).' jam, atau hubungi petugas administrasi' : $seconds.' detik';

                throw ValidationException::withMessages([
                    'nama_lengkap' => "Terlalu banyak percobaan. Silakan coba lagi dalam {$wait}.",
                ]);
            }
        }

        $matches = $this->matchingPatients($name, $request->validated('tanggal_lahir'));

        if ($matches->count() !== 1) {
            foreach ($limits as $key => [, $decaySeconds]) {
                RateLimiter::hit($key, $decaySeconds);
            }

            // Nama dan tanggal lahir kembar: jangan menebak, agar data pasien lain tidak terbuka (BR-05).
            if ($matches->count() > 1) {
                Log::warning('Login pasien ditolak karena data kembar.', ['id_pasien' => $matches->modelKeys()]);
            }

            throw ValidationException::withMessages([
                'nama_lengkap' => $matches->isEmpty()
                    ? 'Nama atau tanggal lahir tidak cocok, atau akun Anda belum aktif. Periksa kembali atau hubungi petugas administrasi.'
                    : 'Akun Anda belum bisa dibuka otomatis. Silakan hubungi petugas administrasi.',
            ]);
        }

        $patient = $matches->first();

        RateLimiter::clear(array_key_first($limits));
        Auth::guard('patient')->login($patient);
        $request->session()->regenerate();
        $patient->account->update(['terakhir_login_pada' => now()]);

        return redirect()->intended('/');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('patient')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('patient.login');
    }

    /**
     * Pasien berakun aktif yang cocok. Nama dibandingkan di PHP agar huruf besar/kecil
     * dan spasi ganda diperlakukan sama di database mana pun.
     *
     * @return Collection<int, Patient>
     */
    private function matchingPatients(string $name, string $birthDate): Collection
    {
        return Patient::query()
            // Rentang satu hari: tetap memakai index dan berlaku untuk MySQL maupun SQLite.
            ->where('tanggal_lahir', '>=', $birthDate)
            ->where('tanggal_lahir', '<', Date::parse($birthDate)->addDay()->toDateString())
            ->whereRelation('account', 'status', PatientAccount::STATUS_ACTIVE)
            ->get()
            ->filter(fn (Patient $patient) => Str::lower(Str::squish($patient->nama_lengkap)) === $name)
            ->values();
    }
}
