<?php

namespace App\Providers;

use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\CooperativeSetting;
use App\Models\JurnalDetail;
use App\Models\JurnalUmum;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use App\Models\User;
use App\Observers\ActivityLogObserver;
use App\Services\CooperativeIdentity;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CooperativeIdentity::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([Anggota::class, Simpanan::class, Pinjaman::class, Angsuran::class, JurnalUmum::class, JurnalDetail::class, User::class, CooperativeSetting::class] as $model) {
            $model::observe(ActivityLogObserver::class);
        }

        // Identitas koperasi untuk semua view; dibaca sekali per request.
        View::composer('*', function ($view): void {
            $view->with('cooperativeSettings', app(CooperativeIdentity::class)->current());
        });

        Paginator::defaultView('vendor.pagination.default');
        Paginator::defaultSimpleView('vendor.pagination.default');

        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }
}
