<?php

use App\Http\Controllers\AdministracionController;
use App\Http\Controllers\ImpactoRolController;
use App\Http\Controllers\PanelAdministracionController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/panel')->name('panel.')->where(['usuario' => '[0-9]+', 'rol' => '[0-9]+'])->group(function () {
    Route::controller(PanelAdministracionController::class)->group(function () {
        Route::get('/', 'inicio')->name('inicio');
        Route::get('historial', 'historial')->can('historial.ver')->name('historial');
        Route::get('usuarios', 'usuarios')->can('usuarios.ver')->name('usuarios');
        Route::view('usuarios/crear', 'admin.crear')->can('usuarios.crear')->name('crear');
        Route::post('usuarios/codigo', 'enviarCodigoAlta')->can('usuarios.crear')
            ->middleware('throttle:5,10,alta-codigo')->block(120, 10)->name('enviar-codigo');
        Route::post('usuarios/cancelar', 'cancelarAlta')->can('usuarios.crear')
            ->block(120, 10)->name('cancelar-alta');
        Route::post('usuarios', 'crear')->can('usuarios.crear')->block(120, 10)->name('guardar');
        Route::get('usuarios/{usuario}', 'usuario')->can('usuarios.ver')->name('usuario');
        Route::patch('usuarios/{usuario}/estado', 'cambiarEstado')->can('usuarios.gestionar_estado')->name('estado');
        Route::post('usuarios/{usuario}/roles', 'asignar')->can('usuarios.asignar_roles')->name('asignar');
        Route::delete('usuarios/{usuario}/roles/{rol}', 'retirar')->can('usuarios.retirar_roles')->name('retirar');
        Route::get('roles', 'roles')->can('roles.ver')->name('roles');
        Route::get('roles/{rol}', 'rol')->can('roles.ver')->name('rol');
        Route::get('permisos', 'permisos')->can('permisos.ver')->name('permisos');
    });
    Route::controller(ImpactoRolController::class)->middleware('can:roles.ver')->group(function () {
        Route::post('roles/{rol}/impacto', 'preparar')->name('preparar');
        Route::get('roles/{rol}/impacto', 'mostrar')->name('impacto');
        Route::post('roles/{rol}/confirmar', 'confirmar')->name('confirmar');
        Route::delete('roles/{rol}/impacto', 'cancelar')->name('cancelar');
    });
});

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
