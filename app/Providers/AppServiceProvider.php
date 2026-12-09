<?php

namespace App\Providers;

use App\Services\CabangContextService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('login', function (Request $request) {
            $identifier = mb_strtolower((string) $request->input('identifier', $request->input('login', '')));

            return [
                Limit::perMinute(10)->by($request->ip()),
                Limit::perMinute(5)->by($identifier.'|'.$request->ip()),
            ];
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('web', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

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
