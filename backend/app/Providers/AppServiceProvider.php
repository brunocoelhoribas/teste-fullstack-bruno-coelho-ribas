<?php

declare(strict_types=1);


namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use App\Events\OrderStatusChanged;
use App\Listeners\SendOrderStatusChangedWebhook;
use Illuminate\Support\Facades\Event;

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
        Event::listen(OrderStatusChanged::class, SendOrderStatusChangedWebhook::class);
    }
}
