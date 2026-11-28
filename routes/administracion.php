<?php

use App\Http\Controllers\AdministracionController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->controller(AdministracionController::class)
    ->where(['usuario' => '[0-9]+', 'rol' => '[0-9]+', 'permiso' => '[0-9]+'])
    ->group(function () {
        Route::get('usuarios', 'usuarios')->can('usuarios.ver');
        Route::get('roles', 'roles')->can('roles.ver');
        Route::get('permisos', 'permisos')->can('permisos.ver');

        Route::put('usuarios/{usuario}/roles/{rol}', 'asignarRol')->can('usuarios.asignar_roles');
        Route::delete('usuarios/{usuario}/roles/{rol}', 'retirarRol')->can('usuarios.retirar_roles');
        Route::put('roles/{rol}/permisos/{permiso}', 'asignarPermiso')->can('roles.asignar_permisos');
        Route::delete('roles/{rol}/permisos/{permiso}', 'retirarPermiso')->can('roles.retirar_permisos');
    });
