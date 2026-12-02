<?php

use App\Http\Controllers\InicioController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\RecuperacionController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;

Route::get('/', InicioController::class)->name('inicio');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [SesionController::class, 'store'])->name('login.store');
    Route::controller(RecuperacionController::class)->group(function () {
        Route::view('/olvide-mi-contrasena', 'auth.solicitar')->name('password.request');
        Route::post('/olvide-mi-contrasena', 'solicitar')->middleware('throttle:5,1,solicitud-clave')->name('password.email');
        Route::view('/restablecer-contrasena', 'auth.enlace')->name('password.reset');
        Route::middleware('throttle:15,1,uso-enlace')->group(function () {
            Route::post('/restablecer-contrasena/abrir', 'abrir')->name('password.open');
            Route::post('/restablecer-contrasena', 'restablecer')->name('password.update');
        });
    });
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
