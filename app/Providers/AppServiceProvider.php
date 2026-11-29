<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Pagination memakai tampilan Bootstrap 5
        Paginator::useBootstrapFive();

        // Nama hari/bulan Carbon dalam Bahasa Indonesia
        Carbon::setLocale(config('app.locale', 'id'));
    }
}
