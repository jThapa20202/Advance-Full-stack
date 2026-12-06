<?php

namespace App\Providers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\Response as GateResponse;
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
        Gate::define('access-admin', fn (User $user): bool => $user->isAdmin());

        Gate::define('manage-student', function (User $user, Student $student): GateResponse {
            if ($user->isAdmin()) {
                return GateResponse::allow();
            }

            return GateResponse::deny('Only administrators can manage students.');
        });

        Gate::define('manage-course', function (User $user): GateResponse {
            if ($user->isAdmin()) {
                return GateResponse::allow();
            }

            return GateResponse::deny('Only administrators can manage courses.');
        });
    }
}
