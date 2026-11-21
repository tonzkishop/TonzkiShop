<?php

namespace App\Providers;

use App\Models\Sale;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('access-shop', fn (User $user): bool => $user->is_active && array_key_exists($user->role, User::ROLES));
        Gate::define('manage-shop', fn (User $user): bool => $user->is_active && $user->isAdmin());
        Gate::define('create-user', fn (User $user): bool => $user->can('manage-shop'));
        Gate::define('view-sale', fn (User $user, Sale $sale): bool => $user->can('access-shop')
            && ($user->isAdmin() || $sale->created_by === $user->id));

        // @money($amount) / @money($amount, 0) — formatted in pesos (App\Support\Money)
        Blade::directive('money', fn (string $expression) => "<?php echo e(\App\Support\Money::format({$expression})); ?>");

        // @currency — just the symbol, e.g. for JS-rendered totals
        Blade::directive('currency', fn () => '<?php echo e(\App\Support\Money::symbol()); ?>');

        // Header bell alerts (only rendered for signed-in pages)
        View::composer('layouts.header', fn ($view) => $view->with('notifications', app(NotificationService::class)->all(auth()->user())));
    }
}
