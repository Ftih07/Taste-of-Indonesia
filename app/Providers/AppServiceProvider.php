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
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;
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

        // Behind an HTTPS proxy or tunnel (cPanel, Tailscale Funnel) the request
        // reaches PHP as plain http; keep generated URLs on https. Only for
        // requests to the APP_URL host, so http://localhost keeps working.
        $appUrl = (string) config('app.url');
        if (! $this->app->runningInConsole()
            && str_starts_with($appUrl, 'https://')
            && request()->getHost() === parse_url($appUrl, PHP_URL_HOST)) {
            URL::forceScheme('https');
        }

        View::composer('components.site.navbar', NavbarComposer::class);
        View::composer('components.layouts.dashboard', DashboardComposer::class);

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject('Choose a new password for Taste of Indonesia')
            ->greeting('Hi '.($user->name && ! str_contains($user->name, '@') ? strtok($user->name, ' ') : 'there').',')
            ->line('Someone (hopefully you) asked to reset the password for your Taste of Indonesia account.')
            ->action('Choose a new password', route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]))
            ->line('The link works for '.config('auth.passwords.users.expire').' minutes. If you didn\'t ask for this, ignore this email: your password stays the same.')
            ->salutation('Terima kasih, the Taste of Indonesia team'));

        // Signed without scheme/host (route uses signed:relative), so links keep
        // working behind HTTPS proxies and tunnels that reach PHP as plain http.
        VerifyEmail::createUrlUsing(fn ($user) => url(URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire', 60)),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
            absolute: false,
        )));

        VerifyEmail::toMailUsing(fn ($user, string $url) => (new MailMessage)
            ->subject('Confirm your email for Taste of Indonesia')
            ->greeting('Hi '.($user->name && ! str_contains($user->name, '@') ? strtok($user->name, ' ') : 'there').',')
            ->line('Thanks for joining Taste of Indonesia. Confirm this is your email address so you can check out and list a business.')
            ->action('Confirm my email', $url)
            ->line('The link works for '.config('auth.verification.expire', 60).' minutes. If you didn\'t create an account, ignore this email.')
            ->salutation('Terima kasih, the Taste of Indonesia team'));
    }
}
