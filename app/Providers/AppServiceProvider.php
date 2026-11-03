<?php

namespace App\Providers;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        // One rule for registration, "Change password" and spotting weak old passwords at sign-in.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Behind a hosting proxy (Render and similar) the visitor's IP and HTTPS come in X-Forwarded-* headers.
        // Only trust them when TRUSTED_PROXIES is set, or anyone could fake their IP to dodge the login limit.
        if ($proxies = config('archiveit.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Production on an https:// APP_URL: every generated link and form uses https.
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
