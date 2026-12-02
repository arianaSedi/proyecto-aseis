<?php

use App\Http\Controllers\InicioController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;

Route::get('/', InicioController::class)->name('inicio');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [SesionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SesionController::class, 'destroy'])->name('logout');
    Route::get('/perfil', [PerfilController::class, 'mostrar'])->name('perfil.mostrar');
    Route::patch('/perfil/contrasena', [PerfilController::class, 'cambiarContrasena'])
        ->middleware('throttle:6,1')->name('perfil.contrasena');

    require __DIR__.'/economia.php';
    require __DIR__.'/contabilidad.php';
    require __DIR__.'/maquetas.php';
    require __DIR__.'/administracion.php';
});
