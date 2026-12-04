<?php

namespace App\Providers;

use App\Models\Business;
use App\Models\Order;
use App\Observers\BusinessObserver;
use App\Observers\OrderObserver;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\StripePaymentGateway;
use App\View\Composers\DashboardComposer;
use App\View\Composers\NavbarComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Stripe\StripeClient;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, fn () => new StripePaymentGateway(
            new StripeClient(['api_key' => config('services.stripe.secret') ?: null]),
            config('services.stripe.webhook_secret'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Business::observe(BusinessObserver::class);
        Order::observe(OrderObserver::class);

        View::composer('components.site.navbar', NavbarComposer::class);
        View::composer('components.layouts.dashboard', DashboardComposer::class);

        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }
}
