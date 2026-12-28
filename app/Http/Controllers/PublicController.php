<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

/** Halaman informasi puskesmas, bisa dibuka tanpa login. */
class PublicController
{
    use RendersPage;

    public function home(): View|JsonResponse
    {
        return $this->page('public.home', []);
    }

    public function profile(): View|JsonResponse
    {
        return $this->page('public.profile', []);
    }

    public function services(): View|JsonResponse
    {
        return $this->page('public.services', []);
    }

    public function news(): View|JsonResponse
    {
        return $this->page('public.news', []);
    }

    public function contact(): View|JsonResponse
    {
        return $this->page('public.contact', []);
    }
}
