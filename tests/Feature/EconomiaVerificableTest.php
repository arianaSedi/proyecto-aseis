<?php

namespace Tests\Feature;

use App\Models\Alternativa;
use App\Models\Cotizacion;
use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EconomiaVerificableTest extends TestCase
{
    private User $actor;
    private Alternativa $alternativa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararBaseAislada();
        $this->withoutVite();
        $this->seed(RbacSeeder::class);
        $this->actor = User::factory()->create();
        $this->actor->asignarRol(Role::where('codigo', Role::ADMINISTRADOR)->sole());
        $this->actingAs($this->actor);
        Storage::fake('local');
        Storage::fake('public');
        $this->alternativa = Alternativa::create([
            'codigo' => 'ALT', 'nombre' => 'Alternativa de prueba', 'vida_util' => 1,
            'porcentaje_salvamento' => 0, 'costos_anuales' => 0, 'ingresos_anuales' => 110,
        ]);
    }

    private function datos(string $codigo): array
    {
        return ['codigo' => $codigo, 'proveedor' => "O'Brien", 'descripcion' => 'Equipo <local>',
            'monto' => '100.00', 'tipo_fuente' => 'estimacion'];
    }

    public function test_indicadores_busqueda_y_archivo_con_precio_corregido(): void
    {
        $this->get('/')->assertSee('Todavía no hay cotizaciones registradas.')->assertDontSee('ACOSA');
        $this->post(route('alternativas.cotizaciones.store', $this->alternativa), $this->datos('REAL') + [
            'archivo' => UploadedFile::fake()->create('prueba.pdf', 1, 'application/pdf'),
            'alternativa_id' => 9999,
        ])->assertSessionHasNoErrors();
        $c = Cotizacion::where('codigo', 'REAL')->sole();
        $this->assertEquals($this->alternativa->id, $c->alternativa_id);
        $this->get($c->archivo_url)->assertOk();
        $this->get('/')->assertSee('$100.00')->assertSee("O'Brien");
        $this->alternativa->cotizaciones()->create(array_replace($this->datos('OTRA'), ['proveedor' => 'Proveedor diferente']));
        $this->get(route('alternativas.index', ['proveedor' => "O'Brien"]))->assertSee("O'Brien")->assertDontSee('Proveedor diferente');
        $this->get(route('alternativas.show', $this->alternativa))->assertSee('Equipo <local>')->assertDontSee('Equipo <local>', false);

        $this->patch(route('cotizaciones.update', $c), ['monto' => '123.45'])->assertSessionHasNoErrors();
        $this->assertSame($c->archivo, $c->fresh()->archivo);
        Storage::disk('local')->assertExists($c->archivo);
        $this->assertDatabaseHas('historial', ['actor_id' => $this->actor->id, 'registro_id' => $c->id,
            'entidad' => 'cotizaciones', 'campo' => 'monto', 'anterior' => '100.00', 'nuevo' => '123.45']);
        $this->get(route('panel.historial'))->assertOk()->assertSee('REAL')->assertSee('123.45')->assertSee($this->actor->name)
            ->assertDontSee($c->archivo)->assertDontSee('password');
        $sinAcceso = User::factory()->create();
        $this->actingAs($sinAcceso)->get(route('panel.historial'))->assertForbidden();
        $this->get('/')->assertDontSee("O'Brien")->assertDontSee('123.45');
        $this->get($c->archivo_url)->assertForbidden();
    }

    public function test_codigos_explicitos_y_estados_vacios_en_tres_modulos(): void
    {
        foreach (['depreciacion', 'impuestos', 'reemplazo'] as $modulo) {
            $this->get(route('economia.'.$modulo), ['Accept' => 'text/html'])->assertOk()->assertSee('Todavía no hay cotizaciones');
        }
        $this->alternativa->cotizaciones()->create($this->datos('PRIMERA'));
        $this->alternativa->cotizaciones()->create(array_replace($this->datos('SEGUNDA'), ['monto' => '240.12']));
        foreach (['depreciacion', 'impuestos', 'reemplazo'] as $modulo) {
            $url = route('economia.'.$modulo);
            foreach (['desconocida', '', '0'] as $codigo) {
                $this->get($url.'?cotizacion='.$codigo, ['Accept' => 'text/html'])
                    ->assertUnprocessable()->assertSee('La cotización solicitada no existe')->assertDontSee('PRIMERA');
            }
            $this->get($url.'?cotizacion=segunda', ['Accept' => 'text/html'])
                ->assertOk()->assertSee('Alternativa ALT')->assertSee('SEGUNDA')->assertSee('$240.12');
        }
        $this->get(route('economia.reemplazo', ['tmar' => -1]), ['Accept' => 'text/html'])
            ->assertUnprocessable()->assertSee('El mínimo para TMAR')->assertDontSee('CAUE mínimo');
        $this->alternativa->cotizaciones()->create($this->datos('01'));
        $this->getJson(route('economia.impuestos', ['cotizacion' => '1']))
            ->assertUnprocessable()->assertJsonPath('seleccionada', null);
    }

    public function test_indicadores_con_resultados_de_referencia_independientes(): void
    {
        $this->alternativa->cotizaciones()->create($this->datos('FLUJO'));
        // Un pago al año: -100 + 110/1.10 = 0. A tasa cero: -100 + 110 = 10.
        $pagina = $this->get(route('economia.evaluacion'))->assertOk()->assertSee('Predeterminada');
        $r = $pagina->viewData('resultados')->sole();
        $this->assertSame([-100.0, 110.0], $r->flujos);
        $this->assertSame(0.0, $r->vpn);
        $this->assertEqualsWithDelta(0.10, $r->tir, 1e-9);
        $this->assertEqualsWithDelta(1.0, $r->bc, 1e-9);
        $this->assertEqualsWithDelta(0.0, $r->caue, 1e-9);
        $detalle = $this->get(route('alternativas.show', $this->alternativa));
        $enlace = route('economia.evaluacion', ['cotizacion' => 'FLUJO']);
        $detalle->assertSee($enlace);
        $this->get($enlace)->assertOk()->assertSee('Evaluación individual de la cotización FLUJO');
        $this->get(route('economia.evaluacion', ['cotizacion' => 'FALTA']))->assertUnprocessable();
        $cero = $this->get(route('economia.evaluacion', ['tmar' => '0']))->assertSee('Introducida por el usuario');
        $this->assertEquals(10, $cero->viewData('resultados')->sole()->vpn);
        $this->getJson(route('economia.impuestos', ['impuesto' => 20, 'tmar' => 0]))
            ->assertOk()->assertJsonPath('tabla.0.impuesto', 2)->assertJsonPath('tabla.0.fne', 108)
            ->assertJsonPath('indicadores.vpn', 8)->assertJsonPath('fuenteImpuesto', 'Introducida por el usuario');
        $this->getJson(route('economia.reemplazo', ['tmar' => 0]))->assertOk()
            ->assertJsonPath('vidaEconomica', 1)->assertJsonPath('caueMinimo', 30);
        $this->alternativa->update(['ingresos_anuales' => 0]);
        $r = $this->get(route('economia.evaluacion'))->assertSee('Indeterminada')->viewData('resultados')->sole();
        $this->assertNull($r->tir);
        $this->assertEquals(-100, $r->vpn);
    }

    public function test_validaciones_al_crear_y_editar_preservan_el_registro(): void
    {
        $c = $this->alternativa->cotizaciones()->create($this->datos('UNICA'));
        $otra = $this->alternativa->cotizaciones()->create($this->datos('SEGUNDA'));
        $alta = route('alternativas.cotizaciones.store', $this->alternativa);
        $this->postJson($alta, $this->datos('unica'))->assertUnprocessable()->assertJsonValidationErrors('codigo');
        $this->patchJson(route('cotizaciones.update', $otra), ['codigo' => 'unica'])->assertUnprocessable()->assertJsonValidationErrors('codigo');
        $this->patch(route('cotizaciones.update', $c), ['codigo' => 'unica'])->assertSessionHasNoErrors();
        foreach (['0', '-1', '12.345', '1000000000000.00', '1e3'] as $monto) {
            $this->patchJson(route('cotizaciones.update', $c), compact('monto'))->assertUnprocessable()->assertJsonValidationErrors('monto');
        }
        $this->postJson($alta, array_replace($this->datos('X'), ['fecha' => '2026-02-31', 'tipo_fuente' => 'otra']))
            ->assertUnprocessable()->assertJsonValidationErrors(['fecha', 'tipo_fuente']);
        $this->postJson('/alternativas/999999999/cotizaciones', $this->datos('X'))->assertNotFound();
        $a = $this->alternativa->only($this->alternativa->getFillable());
        $this->postJson(route('alternativas.store'), $a)->assertUnprocessable()->assertJsonValidationErrors('codigo');
        $this->putJson(route('alternativas.update', $this->alternativa), array_replace($a, [
            'vida_util' => 0, 'porcentaje_salvamento' => '100.0001', 'costos_anuales' => '-1.00', 'ingresos_anuales' => '1.001',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['vida_util', 'porcentaje_salvamento', 'costos_anuales', 'ingresos_anuales']);
        $this->put(route('alternativas.update', $this->alternativa), array_replace($a, ['ingresos_anuales' => '111.11']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('historial', ['registro_id' => $this->alternativa->id, 'campo' => 'ingresos_anuales', 'anterior' => '110.00', 'nuevo' => '111.11']);
        $segunda = Alternativa::create(array_replace($a, ['codigo' => 'OTRA']));
        $this->putJson(route('alternativas.update', $segunda), $a)->assertUnprocessable()->assertJsonValidationErrors('codigo');
        $this->assertSame('OTRA', $segunda->fresh()->codigo);
        $this->assertSame('100.00', $c->fresh()->monto);
    }

    public function test_edicion_fallida_despues_de_recibir_archivo_revierte_precio_archivo_e_historial(): void
    {
        $ruta = 'evidencias/cotizaciones/anterior.pdf';
        Storage::disk('local')->put($ruta, 'evidencia de prueba anterior');
        $c = $this->alternativa->cotizaciones()->create($this->datos('ARCHIVO') + ['archivo' => $ruta]);
        $url = route('cotizaciones.update', $c);
        $this->patchJson($url, ['archivo' => UploadedFile::fake()->create('otro.txt', 1, 'text/plain')])
            ->assertUnprocessable()->assertJsonValidationErrors('archivo');
        $this->patchJson($url, ['archivo' => UploadedFile::fake()->create('grande.pdf', 10241, 'application/pdf')])
            ->assertUnprocessable()->assertJsonValidationErrors('archivo');

        $this->call('POST', $url, [], [], [], ['CONTENT_LENGTH' => '67108864', 'HTTP_ACCEPT' => 'application/json'])
            ->assertStatus(413)->assertJsonPath('message', 'La carga supera el tamaño permitido. Adjunta una evidencia de hasta 10 MB.');

        Cotizacion::saving(function () {
            throw ValidationException::withMessages(['monto' => 'Fallo simulado al guardar.']);
        });
        $this->patchJson($url, ['monto' => '200', 'archivo' => UploadedFile::fake()->create('nueva.pdf', 1, 'application/pdf')])
            ->assertUnprocessable()->assertJsonValidationErrors('monto');
        $this->assertSame('100.00', $c->fresh()->monto);
        $this->assertSame($ruta, $c->fresh()->archivo);
        $this->assertSame([$ruta], Storage::disk('local')->allFiles());
        $this->assertSame('evidencia de prueba anterior', Storage::disk('local')->get($ruta));
        $this->assertDatabaseMissing('historial', ['entidad' => 'cotizaciones', 'registro_id' => $c->id]);
    }

    public function test_historial_de_acceso_solo_por_cambios_efectivos_y_confirmados(): void
    {
        $usuario = User::factory()->create();
        $rol = Role::where('codigo', 'encargado_registro')->sole();
        $ruta = "/admin/usuarios/{$usuario->id}/roles/{$rol->id}";
        $this->putJson($ruta)->assertNoContent();
        $this->putJson($ruta)->assertNoContent();
        $this->deleteJson($ruta)->assertNoContent();
        $historial = DB::table('historial')->where('actor_id', $this->actor->id);
        $this->assertSame(['Asignado', 'Sin asignar'], $historial->orderBy('id')->pluck('nuevo')->all());
        $admin = Role::where('codigo', Role::ADMINISTRADOR)->sole();
        $permiso = Permiso::where('codigo', 'roles.ver')->sole();
        $this->deleteJson("/admin/roles/{$admin->id}/permisos/{$permiso->id}")->assertUnprocessable();
        $this->assertEquals(2, $historial->count());
    }

    public function test_instalacion_existente_recibe_historial_sin_restablecer_permisos_retirados(): void
    {
        Permiso::where('codigo', 'historial.ver')->sole()->delete();
        $migracion = require database_path('migrations/2026_11_30_000001_create_historial_table.php');
        $migracion->up();
        $permiso = Permiso::where('codigo', 'historial.ver')->sole();
        $this->assertSame(['administrador'], $permiso->roles()->pluck('codigo')->all());
        $this->assertTrue($this->actor->can('historial.ver'));
        $permiso->roles()->detach();
        $migracion->up();
        $this->assertFalse($this->actor->can('historial.ver'));
    }

    public function test_postgresql_rechaza_valores_fuera_de_rango_incluso_sin_formulario(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Las restricciones CHECK se verifican en PostgreSQL.');
        }
        $c = $this->alternativa->cotizaciones()->create($this->datos('RANGO'));
        foreach ([
            ['cotizaciones', $c->id, ['monto' => 0]],
            ['alternativas', $this->alternativa->id, ['vida_util' => 101]],
            ['alternativas', $this->alternativa->id, ['porcentaje_salvamento' => 101]],
            ['alternativas', $this->alternativa->id, ['costos_anuales' => -1]],
            ['alternativas', $this->alternativa->id, ['ingresos_anuales' => -1]],
        ] as [$tabla, $id, $valores]) {
            try {
                DB::transaction(fn () => DB::table($tabla)->where('id', $id)->update($valores));
                $this->fail("PostgreSQL aceptó un valor fuera de rango en $tabla.");
            } catch (QueryException $e) {
                $this->assertSame('23514', $e->errorInfo[0]); // Violación de CHECK.
            }
        }
    }
}
