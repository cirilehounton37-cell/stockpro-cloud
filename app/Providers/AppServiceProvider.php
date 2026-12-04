<?php

namespace App\Providers;

use App\Support\TenantContext;
use Illuminate\Support\Facades\Gate;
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
        // L'administrateur d'entreprise a tous les droits au sein de sa propre entreprise.
        // Le Super Administrateur n'hérite jamais automatiquement des droits métier privés.
        Gate::before(function ($user, $ability) {
            if ($user->isSuperAdmin()) {
                return null;
            }

            $companyId = TenantContext::id();
            if ($companyId !== null && (int) $user->company_id === $companyId && $user->hasRole('admin')) {
                return true;
            }

            return null;
        });
    }
}