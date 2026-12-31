<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\HealthcareEmailPolicy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function __construct(private readonly HealthcareEmailPolicy $policy) {}

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');
        $admin = $guard->user();

        // Domain diperiksa ulang tiap request, sehingga pencabutan domain langsung berlaku.
        if ($admin && $this->policy->allows($admin->email)) {
            Auth::shouldUse('admin');

            return $next($request);
        }

        if ($admin) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('admin.login');
    }
}
