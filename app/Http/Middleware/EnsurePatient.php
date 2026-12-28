<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\PatientAccount;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePatient
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('patient');
        $patient = $guard->user();

        // Status diperiksa ulang tiap request, sehingga akun yang dinonaktifkan langsung keluar.
        if ($patient && $patient->account()->where('status', PatientAccount::STATUS_ACTIVE)->exists()) {
            Auth::shouldUse('patient');

            return $next($request);
        }

        if ($patient) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->guest(route('patient.login'));
    }
}
