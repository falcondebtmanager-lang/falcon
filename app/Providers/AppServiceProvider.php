<?php

namespace App\Providers;

use App\Models\User;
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
        Gate::define('manage-clients', fn (User $user) => $user->hasPermission('clients.manage'));
        Gate::define('manage-users', fn (User $user) => $user->hasPermission('users.manage'));
        Gate::define('view-audit', fn (User $user) => $user->hasPermission('audit.view'));
        Gate::define('upload', fn (User $user) => $user->canUpload());
        Gate::define('view-beneficiaries', fn (User $user) => true);
        Gate::define('manage-beneficiaries', fn (User $user) => $user->canUpload());
        Gate::define('act-on-cases', fn (User $user) => $user->hasPermission('cases.act'));
        Gate::define('record-payments', fn (User $user) => $user->hasPermission('finance.manage'));
        Gate::define('view-finance', fn (User $user) => $user->hasPermission('finance.view') || $user->hasPermission('finance.manage'));
        Gate::define('view-reports', fn (User $user) => $user->hasPermission('reports.view'));
        Gate::define('manage-tasks', fn (User $user) => $user->hasPermission('tasks.manage'));
        Gate::define('manage-documents', fn (User $user) => $user->hasPermission('docs.manage'));
        Gate::define('manage-communications', fn (User $user) => $user->hasPermission('comms.manage'));
        Gate::define('manage-legal', fn (User $user) => $user->hasPermission('legal.manage'));
        Gate::define('manage-field', fn (User $user) => $user->hasPermission('field.manage'));
        Gate::define('manage-assets', fn (User $user) => $user->hasPermission('assets.manage'));
        Gate::define('manage-settings', fn (User $user) => $user->hasPermission('settings.manage'));
        Gate::define('raise-data-requests', fn (User $user) => $user->hasPermission('data.requests') || $user->hasPermission('clients.manage'));
    }
}
