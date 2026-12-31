<?php

declare(strict_types=1);

namespace App\Providers;

use App\Mail\Transport\EmailJsTransport;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Mail::extend('emailjs', fn () => new EmailJsTransport(config('services.emailjs')));

        // Proyek ini memakai Bootstrap, sedangkan bawaan Laravel tampilan Tailwind.
        Paginator::useBootstrapFive();
    }
}
