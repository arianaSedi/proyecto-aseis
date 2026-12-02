<?php

use App\Http\Controllers\Contabilidad\CierreContableController;
use App\Http\Controllers\Contabilidad\ContabilidadController;
use App\Http\Controllers\Contabilidad\CostosEventoController;
use App\Http\Controllers\Contabilidad\ReportesController;
use Illuminate\Support\Facades\Route;

Route::prefix('contabilidad')->name('contabilidad.')->can('contabilidad.ver')->group(function () {
    Route::get('/', [ContabilidadController::class, 'index'])->name('index');
    Route::get('/catalogo', [ContabilidadController::class, 'catalogo'])->name('catalogo');
    Route::get('/caja', [ReportesController::class, 'caja'])->name('caja');
    Route::get('/cierres', [CierreContableController::class, 'index'])->name('cierres');
    Route::get('/reportes/{reporte}', [ReportesController::class, 'mostrar'])
        ->whereIn('reporte', ['mayor', 'hoja', 'estados'])->name('reporte');
    Route::get('/asientos/{asiento}', [ContabilidadController::class, 'asiento'])->whereNumber('asiento')->name('asiento');
    Route::get('/asientos/{asiento}/evidencia', [ContabilidadController::class, 'evidencia'])->whereNumber('asiento')->name('evidencia');
    Route::middleware('can:contabilidad.registrar')->group(function () {
        Route::post('/catalogo', [ContabilidadController::class, 'guardarCuenta'])->name('cuentas.guardar');
        Route::get('/asientos/nuevo', [ContabilidadController::class, 'crear'])->name('crear');
        Route::post('/asientos', [ContabilidadController::class, 'guardar'])->name('guardar');
        Route::post('/asientos/{asiento}/revertir', [ContabilidadController::class, 'revertir'])
            ->whereNumber('asiento')->name('revertir');
    });
    Route::middleware('can:contabilidad.cerrar')->group(function () {
        Route::post('/cierres', [CierreContableController::class, 'cerrar'])->name('cierres.cerrar');
        Route::post('/cierres/{cierre}/reabrir', [CierreContableController::class, 'reabrir'])
            ->whereNumber('cierre')->name('cierres.reabrir');
    });
});

Route::prefix('costos')->name('costos.')->can('costos.ver')->group(function () {
    Route::get('/', [CostosEventoController::class, 'index'])->name('index');
    Route::post('/eventos', [CostosEventoController::class, 'guardar'])->can('costos.registrar')->name('guardar');
    Route::get('/eventos/{evento}', [CostosEventoController::class, 'evento'])->whereNumber('evento')->name('evento');
});
