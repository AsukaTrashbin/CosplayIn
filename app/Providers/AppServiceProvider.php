<?php

namespace App\Providers;

use App\Services\Payment\MockPaymentGateway;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\Tls\TlsPaymentClient;
use App\Services\Payment\TlsPaymentGateway;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TlsPaymentClient::class, fn () => new TlsPaymentClient());

        $this->app->bind(PaymentGateway::class, function ($app) {
            return match (config('cosplayin.payment.gateway')) {
                'tls' => new TlsPaymentGateway($app->make(TlsPaymentClient::class)),
                'mock' => new MockPaymentGateway(),
                default => new MockPaymentGateway(),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
    }
}
