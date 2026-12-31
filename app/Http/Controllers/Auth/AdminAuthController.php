<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\ShowsLoginPage;
use App\Models\Admin;
use App\Services\HealthcareEmailPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class AdminAuthController
{
    use ShowsLoginPage;

    private const REJECTED_EMAIL = 'Email ini bukan email resmi layanan kesehatan. Gunakan akun Google faskes Anda, bukan email umum seperti Gmail atau Yahoo.';

    private const GOOGLE_FAILED = 'Login Google gagal atau dibatalkan. Silakan coba lagi.';

    public function __construct(private readonly HealthcareEmailPolicy $policy) {}

    public function showLogin(Request $request): View|Response|RedirectResponse
    {
        // Admin yang masih login tidak perlu melihat tombol Google lagi (refresh / tombol back).
        $admin = Auth::guard('admin')->user();

        if ($admin && $this->policy->allows($admin->email)) {
            return redirect()->route('admin.dashboard');
        }

        return $this->loginPage($request, 'admin.auth.login', [
            'simulator' => $this->simulatorEnabled($request),
        ]);
    }

    public function redirect(Request $request): SymfonyRedirectResponse
    {
        if ($this->simulatorEnabled($request)) {
            return $this->simulateLogin($request);
        }

        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            return $this->reject('Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di .env.');
        }

        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return $this->reject(self::GOOGLE_FAILED);
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return $this->reject(self::GOOGLE_FAILED);
        }

        $email = Str::lower(trim((string) $google->getEmail()));
        $verified = filter_var($google->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOL);

        if (! $verified || ! $this->policy->allows($email)) {
            return $this->reject(self::REJECTED_EMAIL);
        }

        // Cocokkan google_id dulu, lalu email (untuk admin yang sudah terdaftar sebelum pernah login Google).
        $admin = Admin::query()->firstWhere('google_id', $google->getId())
            ?? Admin::query()->firstWhere('email', $email)
            ?? new Admin;

        $admin->fill([
            'google_id' => $google->getId(),
            'nama' => $google->getName() ?: Str::before($email, '@'),
            'email' => $email,
            'avatar' => $google->getAvatar(),
        ])->save();

        return $this->login($request, $admin);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    /**
     * Pengganti Google untuk localhost. Email diambil dari ?email=, atau admin pertama di database.
     * Aturan domain tetap berlaku sehingga penolakan email umum bisa diuji.
     */
    private function simulateLogin(Request $request): RedirectResponse
    {
        $email = Str::lower(trim($request->string('email')->value()));

        if ($email === '') {
            $domain = $this->policy->allowedDomains()[0] ?? null;

            $email = Admin::query()->orderBy('id')->pluck('email')
                ->first(fn (string $candidate) => $this->policy->allows($candidate))
                ?? ($domain ? "admin@{$domain}" : '');
        }

        if (! $this->policy->allows($email)) {
            return $this->reject(self::REJECTED_EMAIL);
        }

        // google_id asli milik admin yang sudah ada tidak boleh tertimpa nilai simulasi.
        $admin = Admin::query()->firstOrCreate(['email' => $email], [
            'google_id' => 'simulator-'.sha1($email),
            'nama' => Str::headline(Str::before($email, '@')),
        ]);

        return $this->login($request, $admin);
    }

    private function login(Request $request, Admin $admin): RedirectResponse
    {
        Auth::guard('admin')->login($admin);
        $request->session()->regenerate();

        return redirect('/admin');
    }

    private function reject(string $message): RedirectResponse
    {
        return redirect()->route('admin.login')->withErrors(['email' => $message]);
    }

    private function simulatorEnabled(Request $request): bool
    {
        return config('pulih.local_oauth_simulator')
            && app()->environment('local', 'testing')
            && IpUtils::checkIp((string) $request->ip(), ['127.0.0.0/8', '::1']);
    }
}
