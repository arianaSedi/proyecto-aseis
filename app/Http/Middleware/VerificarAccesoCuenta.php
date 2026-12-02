<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarAccesoCuenta
{
    public function handle(Request $request, Closure $next): Response
    {
        $cuenta = $request->user();
        // Las sesiones anteriores a la migración pertenecen a la versión inicial.
        $version = $request->session()->get('version_acceso', 0);
        if ($cuenta && (! $cuenta->activa || $cuenta->version_acceso !== $version)) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $next($request);
    }
}
