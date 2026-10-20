<?php

namespace App\Providers;

use App\Services\NotificationService;
use Illuminate\Support\Facades\Blade;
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
        // @money($amount) / @money($amount, 0) — formatted in pesos (App\Support\Money)
        Blade::directive('money', fn (string $expression) => "<?php echo e(\App\Support\Money::format({$expression})); ?>");

        // @currency — just the symbol, e.g. for JS-rendered totals
        Blade::directive('currency', fn () => '<?php echo e(\App\Support\Money::symbol()); ?>');

        // Header bell alerts (only rendered for signed-in pages)
        View::composer('layouts.header', fn ($view) => $view->with('notifications', app(NotificationService::class)->all()));
    }
}
