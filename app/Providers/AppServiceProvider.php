<?php

namespace App\Providers;

use App\Services\CabangContextService;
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
        View::composer(['layouts.admin', 'admin.*'], function ($view) {
            $data = $view->getData();
            $needsCurrentCabang = ! array_key_exists('currentCabang', $data);
            $needsDaftarCabang = ! array_key_exists('daftarCabang', $data);
            $needsViewRole = ! array_key_exists('viewRole', $data);

            if (! $needsCurrentCabang && ! $needsDaftarCabang && ! $needsViewRole) {
                return;
            }

            $context = app(CabangContextService::class)->getContext();

            if ($needsCurrentCabang) {
                $view->with('currentCabang', $context['currentCabang']);
            }
            if ($needsDaftarCabang) {
                $view->with('daftarCabang', $context['daftarCabang']);
            }
            if ($needsViewRole) {
                $view->with('viewRole', $context['viewRole']);
            }
        });
    }
}
