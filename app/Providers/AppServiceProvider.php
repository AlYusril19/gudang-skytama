<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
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
        // Tema Sneat memakai Bootstrap 5, bukan Tailwind (default paginator Laravel).
        Paginator::useBootstrapFive();

        // v1.10 diskusi: alias pendek di kolom komentar.komentar_type. Sengaja morphMap (bukan enforce),
        // supaya morph lain (token Sanctum: App\Models\User) tetap tersimpan dengan nama kelas.
        Relation::morphMap(\App\Support\Diskusi::petaMorph());
    }
}
