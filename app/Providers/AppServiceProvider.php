<?php

namespace App\Providers;

use App\Models\CashBox;
use App\Models\CompanyProfile;
use App\Models\Product;
use App\Models\Sale;
use App\Policies\CashBoxPolicy;
use App\Policies\ProductPolicy;
use App\Policies\SalesPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        Sale::class => SalesPolicy::class,
        Product::class => ProductPolicy::class,
        CashBox::class => CashBoxPolicy::class,
    ];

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
        Gate::policy(Sale::class, SalesPolicy::class);

        Gate::before(function ($user, $ability, array $arguments) {
            if ($ability === 'update'
                && isset($arguments[0])
                && ($arguments[0] instanceof Sale || $arguments[0] instanceof CashBox)) {
                return null;
            }

            return $user->isAdministrator() ? true : null;
        });
        $this->registerPolicies();

        View::composer(['layouts.app', 'layouts.guest'], function ($view) {
            try {
                $companyProfile = Schema::hasTable('businesses')
                    ? CompanyProfile::query()->first()
                    : null;
            } catch (\Throwable) {
                $companyProfile = null;
            }

            $view->with('companyProfile', $companyProfile);
        });
    }

    /**
     * Register the application's policies.
     */
    protected function registerPolicies(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }
}
