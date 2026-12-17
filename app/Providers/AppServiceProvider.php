<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Tenant;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Tenant::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Password::defaults(fn () => Password::min(8)->letters()->numbers());
        Gate::define('manage-company', fn (User $user) => $user->isOwnerOf(app(Tenant::class)->id()));
        Blade::directive('money', fn ($expression) => "<?php echo e(\\App\\Support\\Decimal::money($expression)); ?>");
    }
}
