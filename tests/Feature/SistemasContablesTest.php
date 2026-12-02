<?php

namespace Tests\Feature;

use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use App\Services\ReportesContables;
use Database\Seeders\RbacSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SistemasContablesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararBaseAislada();
        $this->seed(RbacSeeder::class);
    }

    public function test_lectura_y_escritura_respetan_los_permisos_de_cada_modulo(): void
    {
        $this->get('/contabilidad')->assertRedirectToRoute('login');
        $lector = User::factory()->create();
        $rol = Role::create(['codigo' => 'lector_costos_test', 'nombre' => 'Consulta costos']);
        $rol->permisos()->attach(Permiso::where('codigo', 'costos.ver')->sole()->id);
        $lector->asignarRol($rol);

        $this->actingAs($lector)->get('/')->assertSee('Costos por evento')->assertDontSee(route('contabilidad.index'));
        $this->get('/costos')->assertOk()->assertDontSee('Nuevo evento');
        $this->post('/costos/eventos')->assertForbidden();
        $this->get('/contabilidad')->assertForbidden();
        $this->post('/contabilidad/asientos')->assertForbidden();
    }

    public function test_partida_doble_evidencia_reintentos_y_reversion_conservan_el_diario(): void
    {
        $this->actingAs($this->administrador());
        Storage::fake('local');
        $this->get(route('contabilidad.crear'))->assertOk()->assertSee('Agregar partida');
        $datos = $this->asiento('2026-11-05', 'movimiento', [['1101', 'D', '100.10'], ['4101', 'H', '100.09']]);
        $this->post(route('contabilidad.guardar'), $datos)->assertSessionHasErrors('partidas');
        $this->assertDatabaseCount('contable_asientos', 0);

        $datos['partidas'][1]['importe'] = '100.10';
        $archivo = UploadedFile::fake()->create('comprobante.pdf', 5, 'application/pdf');
        $this->post(route('contabilidad.guardar'), $datos + ['evidencia' => $archivo])->assertRedirect();
        $id = DB::table('contable_asientos')->sole()->id;
        $this->post(route('contabilidad.guardar'), $datos)->assertRedirectToRoute('contabilidad.asiento', $id);
        $this->assertDatabaseCount('contable_asientos', 1);
        $this->assertDatabaseCount('contable_partidas', 2);
        $this->get(route('contabilidad.asiento', $id))->assertOk()->assertSee('$100.10');
        $this->get(route('contabilidad.evidencia', $id))->assertDownload('comprobante.pdf');

        $this->post(route('contabilidad.revertir', $id), ['fecha' => '2026-11-04', 'motivo' => 'Prueba'])->assertSessionHasErrors('fecha');
        $this->post(route('contabilidad.revertir', $id), ['fecha' => '2026-11-06', 'motivo' => 'Corrección'])->assertRedirect();
        $this->post(route('contabilidad.revertir', $id), ['fecha' => '2026-11-07', 'motivo' => 'Duplicada'])->assertSessionHasErrors('fecha');
        $this->assertDatabaseCount('contable_asientos', 2);
        $this->assertDatabaseCount('contable_partidas', 4);
        $hoja = app(ReportesContables::class)->hoja('2026-01-01', '2026-11-06');
        $this->assertSame(0, $hoja->firstWhere('codigo', '1101')->ajustado);
    }

    public function test_mayor_hoja_estados_y_costos_se_derivan_de_los_mismos_asientos(): void
    {
        $this->actingAs($this->administrador());
        $this->post(route('costos.guardar'), ['nombre' => 'Actividad de prueba', 'fecha' => '2026-11-02'])->assertRedirect();
        $evento = DB::table('contable_eventos')->sole()->id;
        $apertura = $this->asiento('2026-01-01', 'apertura', [
            ['1101', 'D', '1000'], ['1201', 'D', '200'], ['2101', 'H', '300'], ['3101', 'H', '900'],
        ]);
        $venta = $this->asiento('2026-11-02', 'movimiento', [['1101', 'D', '100.25'], ['4101', 'H', '100.25']]);
        $gasto = $this->asiento('2026-11-02', 'movimiento', [['5102', 'D', '30.15'], ['1101', 'H', '30.15']]);
        $ajuste = $this->asiento('2026-11-20', 'ajuste', [['5291', 'D', '10.10'], ['1291', 'H', '10.10']]);
        $this->post(route('contabilidad.guardar'), $apertura)->assertRedirect();
        foreach ([$venta, $gasto, $ajuste] as $datos) {
            $this->post(route('contabilidad.guardar'), $datos + ['evento_id' => $evento])->assertRedirect();
            $this->assertFalse(session()->has('errors'));
        }

        $periodo = ['desde' => '2026-11-01', 'hasta' => '2026-11-25'];
        $this->get(route('contabilidad.reporte', ['reporte' => 'mayor'] + $periodo))
            ->assertOk()->assertSee('$1,000.00')->assertSee('$1,070.10');
        $this->get(route('contabilidad.reporte', ['reporte' => 'hoja'] + $periodo))
            ->assertOk()->assertSee('Comprobación ajustada')->assertSee('$10.10');
        $this->get(route('contabilidad.reporte', ['reporte' => 'estados'] + $periodo))
            ->assertOk()->assertSee('$60.00')->assertSee('$1,260.00')->assertSee('$960.00');
        $this->get(route('costos.evento', ['evento' => $evento, 'hasta' => '2026-11-25']))
            ->assertOk()->assertSee('$100.25')->assertSee('$40.25')->assertSee('$60.00');
        $this->get(route('costos.evento', ['evento' => $evento, 'hasta' => '2026-11-10']))
            ->assertOk()->assertSee('$70.10')->assertDontSee('$40.25');
    }

    public function test_la_fuente_de_caja_se_importa_una_vez_y_se_concilia_sin_duplicar_importes(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bloque-b.json', json_encode([
            'corte' => '2026-11-25', 'saldo_inicial' => 20000, 'entradas' => 58, 'salidas' => 0, 'saldo_confirmado' => 20058,
            'inventario' => [], 'eventos' => [], 'notas' => [],
            'movimientos' => [['referencia' => 'B21', 'fecha' => '2026-11-05', 'fecha_aproximada' => false, 'concepto' => 'Intereses', 'centavos' => 58]],
        ], JSON_THROW_ON_ERROR));
        $this->artisan('aseis:importar-bloque-b')->assertSuccessful();
        $this->artisan('aseis:importar-bloque-b')->assertSuccessful();
        $this->assertDatabaseCount('contable_caja', 1);
        $this->assertDatabaseCount('contable_asientos', 0);

        $this->actingAs($this->administrador());
        $caja = DB::table('contable_caja')->sole();
        $this->get(route('contabilidad.caja'))->assertOk()->assertSee('$200.58')->assertSee('B21');
        $datos = $this->asiento('2026-11-05', 'movimiento', [['1101', 'D', '0.59'], ['4201', 'H', '0.59']]);
        $this->post(route('contabilidad.guardar'), $datos + ['caja_id' => $caja->id])->assertSessionHasErrors('caja_id');
        $datos['partidas'][0]['importe'] = $datos['partidas'][1]['importe'] = '0.58';
        $this->post(route('contabilidad.guardar'), $datos + ['caja_id' => $caja->id])->assertRedirect();
        $id = DB::table('contable_asientos')->sole()->id;
        $this->assertDatabaseHas('contable_caja', ['id' => $caja->id, 'asiento_id' => $id]);
        $this->get(route('contabilidad.caja'))->assertOk()->assertSee('1 de 1 vinculados');
    }

    public function test_cierre_bloquea_fechas_anteriores_y_conserva_el_estado_del_corte(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));
        $admin = $this->administrador();
        $this->actingAs($admin);
        $partidas = [['1102', 'D', '100.25'], ['4101', 'H', '100.25']];
        $venta = $this->asiento('2026-11-30', 'movimiento', $partidas);
        $this->post(route('contabilidad.guardar'), $venta)->assertSessionHasNoErrors();
        $asiento = DB::table('contable_asientos')->sole()->id;

        $this->post(route('contabilidad.cierres.cerrar'), ['mes' => '2026-12'])->assertSessionHasErrors('mes');
        $this->post(route('contabilidad.cierres.cerrar'), ['mes' => '2026-11', 'nota' => 'Caja y banco revisados'])
            ->assertSessionHasNoErrors()->assertRedirectToRoute('contabilidad.cierres');
        $this->assertDatabaseHas('contable_cierres', [
            'fecha_corte' => '2026-11-30',
            'cerrado_por' => $admin->id,
            'nota' => 'Caja y banco revisados',
        ]);

        $estados = route('contabilidad.reporte', ['reporte' => 'estados', 'desde' => '2026-11-01', 'hasta' => '2026-11-30']);
        $this->get(route('contabilidad.cierres'))->assertOk()->assertSee('2026-11-30')->assertSee($estados);
        $this->get(route('contabilidad.crear'))->assertOk()->assertSee('min="2026-12-01"', false);
        $this->post(route('contabilidad.guardar'), $venta)->assertRedirectToRoute('contabilidad.asiento', $asiento);
        foreach (['2026-10-31', '2026-11-30'] as $fecha) {
            $this->post(route('contabilidad.guardar'), $this->asiento($fecha, 'ajuste', $partidas))
                ->assertSessionHasErrors('fecha');
        }
        $revertir = route('contabilidad.revertir', $asiento);
        $this->post($revertir, ['fecha' => '2026-11-30', 'motivo' => 'Corrección del cobro'])->assertSessionHasErrors('fecha');
        $this->assertDatabaseCount('contable_asientos', 1);
        $this->get($estados)->assertOk()->assertSee('$100.25');

        $this->post($revertir, ['fecha' => '2026-12-01', 'motivo' => 'Corrección del cobro'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('contable_asientos', ['fecha' => '2026-12-01', 'reversion_de' => $asiento]);
        $this->get($estados)->assertOk()->assertSee('$100.25');
        $hoja = app(ReportesContables::class)->hoja('2026-11-01', '2026-12-31');
        $this->assertSame(0, $hoja->firstWhere('codigo', '1102')->ajustado);
    }

    public function test_reapertura_exige_permiso_y_motivo_y_respeta_el_cierre_anterior(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));
        $admin = $this->administrador();
        $this->actingAs($admin);
        foreach (['2026-10', '2026-11'] as $mes) {
            $this->post(route('contabilidad.cierres.cerrar'), ['mes' => $mes])->assertSessionHasNoErrors();
        }
        $cierres = DB::table('contable_cierres')->pluck('id', 'fecha_corte');
        $octubre = route('contabilidad.cierres.reabrir', $cierres['2026-10-31']);
        $noviembre = route('contabilidad.cierres.reabrir', $cierres['2026-11-30']);

        $operador = User::factory()->create();
        $rol = Role::create(['codigo' => 'operador_contable_test', 'nombre' => 'Registro contable']);
        $rol->permisos()->attach(Permiso::whereIn('codigo', ['contabilidad.ver', 'contabilidad.registrar'])->pluck('id'));
        $operador->asignarRol($rol);
        $this->actingAs($operador)->get(route('contabilidad.cierres'))->assertOk()->assertDontSee('Reabrir corte');
        $this->post(route('contabilidad.cierres.cerrar'), ['mes' => '2026-11'])->assertForbidden();
        $this->post($noviembre, ['motivo' => 'Revisión'])->assertForbidden();

        $this->actingAs($admin)->post($octubre, ['motivo' => 'Revisión'])->assertSessionHasErrors('motivo');
        $this->post($noviembre, ['motivo' => '  '])->assertSessionHasErrors('motivo');
        $this->post($noviembre, ['motivo' => 'Comprobante recibido después del corte'])
            ->assertSessionHasNoErrors()->assertRedirectToRoute('contabilidad.cierres');
        $this->assertDatabaseHas('contable_cierres', [
            'id' => $cierres['2026-11-30'],
            'reabierto_por' => $admin->id,
            'motivo_reapertura' => 'Comprobante recibido después del corte',
        ]);
        $this->get(route('contabilidad.cierres'))->assertOk()->assertSee('Comprobante recibido después del corte');

        $partidas = [['1102', 'D', '10'], ['4101', 'H', '10']];
        $this->post(route('contabilidad.guardar'), $this->asiento('2026-10-31', 'ajuste', $partidas))
            ->assertSessionHasErrors('fecha');
        $this->post(route('contabilidad.guardar'), $this->asiento('2026-11-01', 'ajuste', $partidas))
            ->assertSessionHasNoErrors();
        $this->post(route('contabilidad.cierres.cerrar'), ['mes' => '2026-11'])->assertSessionHasNoErrors();
        $this->post($noviembre, ['motivo' => 'Formulario anterior'])->assertSessionHasErrors('motivo');
        $this->assertDatabaseCount('contable_cierres', 3);
    }

    private function administrador(): User
    {
        $usuario = User::factory()->create();
        $usuario->asignarRol(Role::where('codigo', Role::ADMINISTRADOR)->sole());

        return $usuario;
    }

    private function asiento(string $fecha, string $tipo, array $partidas): array
    {
        return [
            'clave' => (string) Str::uuid(), 'fecha' => $fecha, 'tipo' => $tipo, 'concepto' => 'Operación de prueba',
            'partidas' => array_map(fn (array $partida) => [
                'cuenta_id' => DB::table('contable_cuentas')->where('codigo', $partida[0])->value('id'),
                'lado' => $partida[1], 'importe' => $partida[2],
            ], $partidas),
        ];
    }
}
