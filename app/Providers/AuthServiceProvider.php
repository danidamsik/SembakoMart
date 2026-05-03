<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::before(function (User $user): bool|null {
            if (! $user->is_active) {
                return false;
            }

            return $user->isSuperAdmin() ? true : null;
        });

        foreach ($this->roleAbilities() as $ability => $roles) {
            Gate::define($ability, fn (User $user): bool => $user->hasRole($roles));
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function roleAbilities(): array
    {
        return [
            'view-dashboard' => [
                User::ROLE_CASHIER,
                User::ROLE_EMPLOYEE,
            ],
            'manage-users' => [],
            'manage-settings' => [],
            'view-products' => [
                User::ROLE_CASHIER,
                User::ROLE_EMPLOYEE,
            ],
            'manage-products' => [],
            'view-categories' => [
                User::ROLE_CASHIER,
                User::ROLE_EMPLOYEE,
            ],
            'manage-categories' => [],
            'view-units' => [
                User::ROLE_CASHIER,
                User::ROLE_EMPLOYEE,
            ],
            'manage-units' => [],
            'view-suppliers' => [
                User::ROLE_CASHIER,
                User::ROLE_EMPLOYEE,
            ],
            'manage-suppliers' => [],
            'create-draft-purchases' => [
                User::ROLE_CASHIER,
            ],
            'view-purchases' => [
                User::ROLE_CASHIER,
            ],
            'complete-purchases' => [],
            'view-stock' => [
                User::ROLE_CASHIER,
                User::ROLE_EMPLOYEE,
            ],
            'adjust-stock' => [],
            'create-sales' => [
                User::ROLE_CASHIER,
            ],
            'view-own-sales' => [
                User::ROLE_CASHIER,
            ],
            'manage-expenses' => [],
            'view-reports' => [],
            'export-reports' => [],
        ];
    }
}
