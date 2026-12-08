<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use Illuminate\Support\Facades\URL;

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
        $proto = request()->header('x-forwarded-proto') ?? request()->server('HTTP_X_FORWARDED_PROTO');
        $host = request()->getHost();
        
        if (
            $proto === 'https' ||
            request()->header('x-forwarded-ssl') === 'on' ||
            (!str_contains($host, 'localhost') && !str_starts_with($host, '127.0.0.1') && !str_starts_with($host, '10.') && !str_starts_with($host, '192.168.'))
        ) {
            URL::forceScheme('https');
        }
    }
}
