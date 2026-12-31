<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di belakang Cloudflare Tunnel, supaya URL tetap https.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Database mati (kode 2002): tampilkan halaman login dengan pesan, bukan error 500.
        $exceptions->render(function (QueryException $e, Request $request) {
            if ((int) $e->getCode() !== 2002 || $request->expectsJson()) {
                return null;
            }
            if ($request->routeIs('*.logout')) {
                $request->session()->invalidate();
            }

            return redirect()->route($request->is('admin*') ? 'admin.login' : 'patient.login')
                ->withInput()
                ->with('error', 'Data sedang tidak tersedia. Silakan coba beberapa saat lagi.');
        });
    })->create();
