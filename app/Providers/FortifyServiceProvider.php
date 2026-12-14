<?php

namespace App\Providers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));

        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::query()->with('role')->where('email', $request->string('email')->lower()->toString())->first();

            if (! $user || ! Hash::check($request->input('password'), $user->password)) {
                return null;
            }

            if (! $user->is_active || ! in_array($user->role?->name, [Role::SuperAdmin, Role::Admin, Role::Operator], true)) {
                return null;
            }

            return $user;
        });
    }
}
