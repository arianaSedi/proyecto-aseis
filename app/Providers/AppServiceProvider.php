<?php

namespace App\Providers;

use App\Models\Permiso;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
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
        // SessionGuard emite Login al validar la contraseña o una cookie de recuerdo.
        Event::listen(Login::class, function (Login $login) {
            if ($login->guard === 'web') {
                session()->put('version_acceso', $login->user->version_acceso);
            }
        });

        foreach (array_keys(Permiso::CATALOGO) as $codigo) {
            Gate::define($codigo, fn (User $user) => $user->tienePermiso($codigo));
        }
    }
}
