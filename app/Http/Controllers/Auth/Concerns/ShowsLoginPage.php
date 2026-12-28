<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth\Concerns;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

trait ShowsLoginPage
{
    /**
     * Tampilkan view login buatan frontend. Selama view belum ada, kirim teks polos
     * (termasuk pesan error) agar alur backend tetap bisa diuji.
     *
     * @param  array<string, mixed>  $data
     */
    protected function loginPage(Request $request, string $view, array $data = []): View|Response
    {
        if (view()->exists($view)) {
            return view($view, $data);
        }

        $lines = [
            "Tampilan '{$view}' belum dibuat (tugas frontend).",
            ...($request->session()->get('errors')?->all() ?? []),
        ];

        return response(implode("\n", $lines))->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
