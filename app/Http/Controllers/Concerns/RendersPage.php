<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

trait RendersPage
{
    /**
     * Tampilkan view buatan frontend. Selama view belum ada, di localhost data dikirim
     * sebagai JSON agar backend bisa diperiksa. Di server, view yang hilang tetap error.
     *
     * @param  array<string, mixed>  $data
     */
    protected function page(string $view, array $data): View|JsonResponse
    {
        if (! view()->exists($view) && app()->environment('local', 'testing')) {
            return response()->json(['view' => $view, 'data' => $data], options: JSON_PRETTY_PRINT);
        }

        return view($view, $data);
    }
}
