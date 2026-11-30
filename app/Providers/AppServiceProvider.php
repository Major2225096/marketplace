<?php

namespace App\Providers;

use App\Payments\Contracts\PaymentGateway;
use App\Payments\StripeGateway;
use App\Services\Marketplace\CartService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Stripe\StripeClient;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, fn () => new StripeGateway(
            new StripeClient([
                'api_key' => (string) config('services.stripe.secret'),
                'max_network_retries' => 2, // safe because every write sends an idempotency key
            ]),
            config('services.stripe.webhook_secret'),
            config('services.stripe.accounts_api', 'v2'),
        ));

        $this->app->scoped(CartService::class, fn ($app) => new CartService($app['session.store']));
    }

    public function boot(): void
    {
        // @money(1234) -> $12.34  (amounts are always integer cents)
        Blade::directive('money', fn (string $expr) => "<?php echo \\App\\Support\\Money::format({$expr}); ?>");

        View::composer('components.layouts.store', function ($view) {
            $view->with('cartCount', app(CartService::class)->count());
        });
    }
}
