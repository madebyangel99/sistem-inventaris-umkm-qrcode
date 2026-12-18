<?php

namespace App\Providers;

use App\Models\Barang;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            $restockAlertCount = 0;

            try {
                if (Schema::hasTable('barangs')) {
                    $restockAlertCount = Barang::needRestock()->count();
                }
            } catch (\Throwable) {
                $restockAlertCount = 0;
            }

            $view->with([
                'authUser' => $user,
                'userRole' => $user?->role ?? 'staf',
                'restockAlertCount' => $restockAlertCount,
            ]);
        });
    }
}
