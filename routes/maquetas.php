<?php

use App\Services\FlujosAnuales;
use App\Support\OfertasEconomicas;
use App\Support\ReglasEconomicas;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/*
| MAQUETAS TEMPORALES
| Sirven para ver el diseño con los datos del Bloque A mientras Miriam
| programa los controladores. Cuando sus rutas reales existan, se borra
| este archivo y su línea en routes/web.php.
*/

$bloqueA = function (): Collection {
    $alternativa = fn (array $datos, array $cotizaciones) => (object) ($datos + [
        'cotizaciones' => collect($cotizaciones)->map(fn ($c) => (object) ($c + ['archivo_url' => null])),
    ]);

    return collect([
        $alternativa([
            'id' => 1,
            'codigo' => 'A',
            'nombre' => 'Prensa térmica para camisas con DTF',
            'descripcion' => 'Prensa plana para aplicar transferencias DTF compradas a terceros a las 110 camisas de cada jornada.',
            'vida_util' => 5,
            'porcentaje_salvamento' => 10,
            'costos_anuales' => 30,
            'ingresos_anuales' => 330,
        ], [
            ['id' => 1, 'codigo' => 'A1', 'proveedor' => 'Soluciones Centroamérica, San Miguel', 'descripcion' => 'Prensa térmica plana Colormaker de 32 × 45 cm', 'monto' => 450.00, 'tipo_fuente' => 'captura', 'fecha' => '2026-11-23', 'condicion' => 'Precio en conversación de WhatsApp facilitada por la ASEIS; confirmar garantía y vigencia'],
            ['id' => 2, 'codigo' => 'A2', 'proveedor' => 'ACOSA, San Miguel', 'descripcion' => 'Prensa plana SB05 de 38 × 38 cm', 'monto' => 395.00, 'tipo_fuente' => 'catalogo', 'fecha' => null, 'condicion' => 'Precio de catálogo anterior; verificar existencia y precio actual'],
        ]),
        $alternativa([
            'id' => 2,
            'codigo' => 'B',
            'nombre' => 'Equipo para sublimación multiproducto',
            'descripcion' => 'Prensa térmica y equipo de sublimación para tazas, termos, lapiceros, gorras y camisas.',
            'vida_util' => 5,
            'porcentaje_salvamento' => 10,
            'costos_anuales' => 90,
            'ingresos_anuales' => 330,
        ], [
            ['id' => 3, 'codigo' => 'B1', 'proveedor' => 'Soluciones Centroamérica, San Miguel', 'descripcion' => 'Combo sublimación 10 en 1 con Epson F170, papel A4 y cinta térmica', 'monto' => 1119.00, 'tipo_fuente' => 'captura', 'fecha' => null, 'condicion' => 'Promoción anunciada para octubre de 2026; requiere reconfirmación'],
            ['id' => 4, 'codigo' => 'B2', 'proveedor' => 'Varios proveedores', 'descripcion' => 'Prensa 8 en 1 (ACOSA $454.99), Epson F170 (Valdés $367.25), prensa de lapiceros (TodoTransfer $299.99) y horno (Sublimaster $349.99)', 'monto' => 1472.22, 'tipo_fuente' => 'catalogo', 'fecha' => null, 'condicion' => 'Precios publicados; no incluyen fletes ni insumos'],
        ]),
    ]);
};

Route::prefix('maqueta')->name('maqueta.')->group(function () use ($bloqueA) {
    Route::get('/alternativas', fn () => view('alternativas.index', ['alternativas' => $bloqueA()]))
        ->can('alternativas.ver')->can('cotizaciones.ver')->name('alternativas');

    Route::get('/alternativas/nueva', fn () => view('alternativas.form', ['alternativa' => null]))
        ->can('alternativas.crear')->name('alternativas.nueva');

    Route::get('/alternativas/{codigo}', function (string $codigo) use ($bloqueA) {
        $alternativa = $bloqueA()->firstWhere('codigo', strtoupper($codigo));
        abort_unless($alternativa, 404);

        return view('alternativas.show', ['alternativa' => $alternativa]);
    })->can('alternativas.ver')->can('cotizaciones.ver')->name('alternativas.ver');

    Route::get('/alternativas/{codigo}/editar', function (string $codigo) use ($bloqueA) {
        $alternativa = $bloqueA()->firstWhere('codigo', strtoupper($codigo));
        abort_unless($alternativa, 404);

        return view('alternativas.form', ['alternativa' => $alternativa]);
    })->can('alternativas.editar')->name('alternativas.editar');
});


/*
| Evaluación económica (maqueta): calcula VPN, TIR, CAUE, B/C y recuperación
| de cada cotización con los supuestos de su alternativa.
| Cuando Miriam tenga su controlador de evaluación, esto se borra.
*/
Route::get('/maqueta/evaluacion', function (Request $request) use ($bloqueA) {
    $parametros = ReglasEconomicas::validar($request, ['tmar' => 'nullable|numeric|decimal:0,4|min:0|max:1000']);
    $tmar = (float) ($parametros['tmar'] ?? 10) / 100;

    $resultados = $bloqueA()->flatMap(function ($alternativa) use ($tmar) {
        return $alternativa->cotizaciones->map(function ($c) use ($alternativa, $tmar) {
            $salvamento = $c->monto * $alternativa->porcentaje_salvamento / 100;

            return (object) ([
                'codigo' => $c->codigo,
                'alternativa' => $alternativa->codigo,
                'nombre' => $c->descripcion,
                'proveedor' => $c->proveedor,
                'inversion' => $c->monto,
                'salvamento' => $salvamento,
                'vida_util' => $alternativa->vida_util,
                'costos_anuales' => $alternativa->costos_anuales,
                'ingresos_anuales' => $alternativa->ingresos_anuales,
            ] + FlujosAnuales::evaluar($c->monto, $alternativa->vida_util, $salvamento, $alternativa->ingresos_anuales, $alternativa->costos_anuales, $tmar));
        });
    })->values();

    return view('evaluacion.index', [
        'tmar' => $tmar,
        'fuenteTmar' => $request->filled('tmar') ? 'Introducida por el usuario' : 'Predeterminada de la maqueta',
        'resultados' => $resultados,
    ]);
})->middleware(['can:alternativas.ver', 'can:cotizaciones.ver', 'can:evaluacion.ver', 'can:evaluacion.calcular'])
    ->name('maqueta.evaluacion');


$depreciar = function (float $costo, float $salvamento, int $n): array {
    $base = $costo - $salvamento;
    $sda = $n * ($n + 1) / 2;
    $tablas = ['linea_recta' => [], 'suma_digitos' => []];

    foreach (['linea_recta', 'suma_digitos'] as $metodo) {
        $acumulada = 0.0;
        for ($t = 1; $t <= $n; $t++) {
            $d = $metodo === 'linea_recta' ? $base / $n : ($n - $t + 1) / $sda * $base;
            $acumulada += $d;
            $tablas[$metodo][] = [
                'anio' => $t,
                'fraccion' => $metodo === 'suma_digitos' ? ($n - $t + 1) . '/' . $sda : null,
                'depreciacion' => $d,
                'acumulada' => $acumulada,
                'valor_libros' => $costo - $acumulada,
            ];
        }
    }

    return $tablas;
};

Route::get('/maqueta/depreciacion', function (Request $request) use ($bloqueA, $depreciar) {
    $cotizaciones = $bloqueA()->flatMap(fn ($a) => $a->cotizaciones->map(fn ($c) => (object) [
        'alternativa' => $a->codigo,
        'codigo' => $c->codigo,
        'nombre' => $c->descripcion,
        'proveedor' => $c->proveedor,
        'inversion' => $c->monto,
        'salvamento' => $c->monto * $a->porcentaje_salvamento / 100,
        'vida_util' => $a->vida_util,
    ]))->values();

    $seleccionada = OfertasEconomicas::seleccionar($request, $cotizaciones);
    if (! $seleccionada) {
        return OfertasEconomicas::sinSeleccion($request);
    }

    return view('depreciacion.index', [
        'cotizaciones' => $cotizaciones,
        'seleccionada' => $seleccionada,
        'tablas' => $depreciar($seleccionada->inversion, $seleccionada->salvamento, $seleccionada->vida_util),
    ]);
})->middleware(['can:alternativas.ver', 'can:cotizaciones.ver', 'can:depreciacion.ver', 'can:depreciacion.calcular'])
    ->name('maqueta.depreciacion');
