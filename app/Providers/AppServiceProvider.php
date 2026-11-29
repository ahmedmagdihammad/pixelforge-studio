<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Pixelforge\PixelforgeClient;
use App\Services\Pixelforge\WebhookSignature;
use App\Services\Pricing;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PixelforgeClient::class, fn () => new PixelforgeClient(
            config('services.pixelforge.base_url'),
            config('services.pixelforge.api_key'),
        ));

        $this->app->singleton(WebhookSignature::class, fn () => new WebhookSignature(
            (string) config('services.pixelforge.webhook_secret'),
            (int) config('services.pixelforge.webhook_tolerance_seconds'),
        ));

        $this->app->singleton(Pricing::class, fn () => new Pricing(
            (int) config('services.pixelforge.markup_percent'),
        ));
    }

    public function boot(): void
    {
        // Hosted behind a TLS-terminating proxy (Render, Back4app). Some proxies don't send
        // X-Forwarded-Proto, so in production force https for every generated URL.
        if ($this->app->isProduction()) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // The operator report is meant for Pixelforge's reviewers. We don't know which email
        // they'll register with, so while ADMIN_EMAILS is empty every signed-in user passes;
        // list real operator emails there and the gate closes again.
        Gate::define('admin', function (User $user) {
            $allowed = config('app.admin_emails');

            return $allowed === [] || in_array(strtolower($user->email), $allowed, true);
        });
    }
}
