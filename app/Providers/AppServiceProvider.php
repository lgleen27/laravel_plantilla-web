<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Http\Middleware\TrustProxies;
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
        $this->configureTrustProxies();

        View::composer('*', function ($view): void {
            if (array_key_exists('siteSettings', $view->getData())) {
                return;
            }

            $req = app()->bound('request') ? request() : null;
            if ($req && $req->attributes->has('__site_settings')) {
                $view->with('siteSettings', $req->attributes->get('__site_settings'));
                return;
            }

            try {
                $siteSettings = Setting::allCached();
            } catch (\Throwable $e) {
                $siteSettings = [];
            }

            if ($req) {
                $req->attributes->set('__site_settings', $siteSettings);
            }

            $view->with('siteSettings', $siteSettings);
        });
    }

    /**
     * Configura los proxies de confianza a partir de config('app.trust_proxies').
     */
    protected function configureTrustProxies(): void
    {
        $value = config('app.trust_proxies');

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if ($normalized === '' || $normalized === 'false' || $normalized === '0') {
                return;
            }

            if ($normalized === 'true' || $normalized === '1' || $normalized === '*') {
                TrustProxies::at('*');

                return;
            }

            $proxies = array_values(array_filter(array_map('trim', explode(',', $value))));

            if ($proxies !== []) {
                TrustProxies::at($proxies);
            }

            return;
        }

        if ($value === null || $value === false || $value === 0) {
            return;
        }

        if ($value === true || $value === 1) {
            TrustProxies::at('*');

            return;
        }

        if (is_array($value) && $value !== []) {
            TrustProxies::at($value);
        }
    }
}