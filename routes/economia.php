<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Economia\MatematicaFinancieraController;
use App\Http\Controllers\Economia\AlternativaController;
use App\Http\Controllers\Economia\CotizacionController;
use App\Http\Controllers\Economia\EvaluacionEconomicaController;
use App\Http\Controllers\Economia\DepreciacionController;
use App\Http\Controllers\Economia\ImpuestosController;
use App\Http\Controllers\Economia\ReemplazoController;

Route::prefix('economia')->name('economia.')->group(function () {

    Route::get('/matematica', [MatematicaFinancieraController::class, 'index'])
        ->can('matematica.ver')->name('matematica');

    Route::post('/matematica/calcular', [MatematicaFinancieraController::class, 'calcular'])
        ->can('matematica.ver')->can('matematica.calcular')->name('matematica.calcular');

    // Estos módulos cargan alternativas y cotizaciones y calculan en la misma petición GET.
    Route::middleware(['can:alternativas.ver', 'can:cotizaciones.ver'])->group(function () {
        Route::get('/evaluacion', [EvaluacionEconomicaController::class, 'index'])
            ->can('evaluacion.ver')->can('evaluacion.calcular')->name('evaluacion');
        Route::get('/evaluacion/exportar', [EvaluacionEconomicaController::class, 'exportar'])
            ->can('evaluacion.ver')->can('evaluacion.calcular')->name('evaluacion.exportar');
        Route::get('/depreciacion', [DepreciacionController::class, 'index'])
            ->can('depreciacion.ver')->can('depreciacion.calcular')->name('depreciacion');
        Route::get('/impuestos', [ImpuestosController::class, 'index'])
            ->can('impuestos.ver')->can('impuestos.calcular')->name('impuestos');
        Route::get('/reemplazo', [ReemplazoController::class, 'index'])
            ->can('reemplazo.ver')->can('reemplazo.calcular')->name('reemplazo');
    });
});

Route::resource('alternativas', AlternativaController::class)
    ->middlewareFor(['index', 'show'], ['can:alternativas.ver', 'can:cotizaciones.ver'])
    ->middlewareFor(['create', 'store'], 'can:alternativas.crear')
    ->middlewareFor(['edit', 'update'], 'can:alternativas.editar')
    ->middlewareFor('destroy', ['can:alternativas.eliminar', 'can:cotizaciones.eliminar']);

Route::post('/alternativas/{alternativa}/cotizaciones', [
    CotizacionController::class, 'store'
])->can('cotizaciones.crear')->name('alternativas.cotizaciones.store');

Route::get('/cotizaciones/{cotizacion}/editar', [CotizacionController::class, 'edit'])
    ->can('cotizaciones.ver')->can('cotizaciones.editar')->name('cotizaciones.edit');

Route::match(['put', 'patch'], '/cotizaciones/{cotizacion}', [CotizacionController::class, 'update'])
    ->can('cotizaciones.editar')->name('cotizaciones.update');

Route::get('/storage/evidencias/cotizaciones/{archivo}', [CotizacionController::class, 'evidencia'])
    ->can('cotizaciones.ver')->name('cotizaciones.evidencia');

Route::delete('/cotizaciones/{cotizacion}', [
    CotizacionController::class, 'destroy'
])->can('cotizaciones.eliminar')->name('cotizaciones.destroy');
