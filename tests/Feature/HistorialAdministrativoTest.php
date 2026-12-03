<?php

namespace Tests\Feature;

use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HistorialAdministrativoTest extends TestCase
{
    private User $fernando;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararBaseAislada();
        $this->withoutVite();
        $this->seed(RbacSeeder::class);
        $this->fernando = User::factory()->create(['name' => 'Fernando']);
        $this->fernando->asignarRol(Role::where('codigo', Role::ADMINISTRADOR)->sole());
        $this->actingAs($this->fernando);
    }

    private function anotar(string $referencia, array $datos = []): void
    {
        DB::table('historial')->insert($datos + [
            'fecha' => '2026-12-02 01:00:00',
            'actor_id' => $this->fernando->id, 'actor_nombre' => $this->fernando->name,
            'entidad' => 'cotizaciones', 'registro_id' => 7, 'referencia' => $referencia,
            'campo' => 'monto', 'anterior' => '10.00', 'nuevo' => '12.00',
        ]);
    }

    public function test_la_ficha_de_ana_muestra_sus_cambios_de_rol_y_el_filtro_de_fernando_muestra_sus_acciones(): void
    {
        $ana = User::factory()->create(['name' => 'Ana']);
        $rol = Role::where('codigo', 'encargado_registro')->sole();
        $ficha = route('panel.usuario', $ana);
        $this->post(route('panel.asignar', $ana), ['role_id' => $rol->id])->assertRedirect($ficha);
        $this->delete(route('panel.retirar', [$ana, $rol]))->assertRedirect($ficha);
        $this->anotar('Oferta con el mismo ID', ['registro_id' => $ana->id]);
        $this->anotar('Oferta editada por Ana', ['actor_id' => $ana->id, 'actor_nombre' => $ana->name]);

        $url = route('panel.historial', ['entidad' => 'users', 'registro_id' => $ana->id]);
        $this->get($ficha)->assertOk()->assertSeeText('Ver historial')->assertSee('href="'.e($url).'"', false);
        $pagina = $this->get($url)->assertOk()->assertSeeText('Realizado por')->assertSeeText('Registro afectado')
            ->assertSeeText('Rol encargado_registro')->assertSeeText('Ana')->assertDontSeeText('Oferta con el mismo ID');
        $roles = $pagina->viewData('cambios')->getCollection();
        $this->assertSame(['Sin asignar', 'Asignado'], $roles->pluck('nuevo')->all());
        $this->assertSame(['Fernando', 'Fernando'], $roles->pluck('actor_nombre')->all());

        $porActor = $this->get(route('panel.historial', ['actor_id' => $this->fernando->id]))->assertOk();
        $this->assertSame(['Oferta con el mismo ID', 'Ana', 'Ana'], $porActor->viewData('cambios')->pluck('referencia')->all());
    }

    public function test_combina_los_cinco_filtros_y_distingue_entidades_con_el_mismo_id(): void
    {
        $ana = User::factory()->create(['name' => 'Ana']);
        $this->anotar('Coincidencia');
        $this->anotar('Distinto actor', ['actor_id' => $ana->id, 'actor_nombre' => $ana->name]);
        $this->anotar('Distinta entidad', ['entidad' => 'users']);
        $this->anotar('Distinto ID', ['registro_id' => 8]);
        $this->anotar('Antes del periodo', ['fecha' => '2026-12-01 05:59:59']);
        $this->anotar('Después del periodo', ['fecha' => '2026-12-03 06:00:00']);

        $pagina = $this->get(route('panel.historial', [
            'desde' => '2026-12-01', 'hasta' => '2026-12-02', 'actor_id' => $this->fernando->id,
            'entidad' => 'cotizaciones', 'registro_id' => 7,
        ]))->assertOk()->assertSeeText('Cotización #7');
        $this->assertSame(['Coincidencia'], $pagina->viewData('cambios')->pluck('referencia')->all());
    }

    public function test_los_limites_incluyen_el_dia_salvadoreno_completo_y_funcionan_por_separado(): void
    {
        $this->anotar('Anterior', ['fecha' => '2026-12-01 05:59:59']);
        $this->anotar('Inicio', ['fecha' => '2026-12-01 06:00:00']);
        $this->anotar('Final', ['fecha' => '2026-12-02 05:59:59']);
        $this->anotar('Siguiente', ['fecha' => '2026-12-02 06:00:00']);

        $dia = '2026-12-01';
        $pagina = $this->get(route('panel.historial', ['desde' => $dia, 'hasta' => $dia]))->assertOk()
            ->assertSeeText('01/12/2026 00:00:00')->assertSeeText('01/12/2026 23:59:59');
        $this->assertSame(['Final', 'Inicio'], $pagina->viewData('cambios')->pluck('referencia')->all());
        $desde = $this->get(route('panel.historial', ['desde' => $dia]))->assertOk();
        $this->assertSame(['Siguiente', 'Final', 'Inicio'], $desde->viewData('cambios')->pluck('referencia')->all());
        $hasta = $this->get(route('panel.historial', ['hasta' => $dia]))->assertOk();
        $this->assertSame(['Final', 'Inicio', 'Anterior'], $hasta->viewData('cambios')->pluck('referencia')->all());
    }

    public function test_la_segunda_pagina_conserva_los_filtros_y_el_orden_por_id(): void
    {
        $this->anotar('Primera', ['fecha' => '2026-12-02 05:59:59']);
        foreach (range(2, 26) as $numero) {
            $this->anotar("Movimiento $numero");
        }
        $this->anotar('Fuera del filtro', ['registro_id' => 8]);
        $filtros = [
            'desde' => '2026-12-01', 'hasta' => '2026-12-01', 'actor_id' => $this->fernando->id,
            'entidad' => 'cotizaciones', 'registro_id' => 7,
        ];
        $primera = $this->get(route('panel.historial', $filtros))->assertOk()->assertDontSeeText('Primera');
        $cambios = $primera->viewData('cambios');
        $this->assertCount(25, $cambios);
        $this->assertSame('Movimiento 26', $cambios->first()->referencia);
        $siguiente = $cambios->nextPageUrl();
        $primera->assertSee('href="'.e($siguiente).'"', false);
        parse_str(parse_url($siguiente, PHP_URL_QUERY), $parametros);
        $this->assertEquals($filtros + ['page' => 2], $parametros);
        $segunda = $this->get($siguiente)->assertOk()->assertSeeText('Primera');
        $this->assertSame(['Primera'], $segunda->viewData('cambios')->pluck('referencia')->all());
    }

    public function test_valida_fechas_y_exige_una_entidad_conocida_para_buscar_por_id(): void
    {
        $url = route('panel.historial');
        $this->get(route('panel.historial', ['desde' => '2026-12-02', 'hasta' => '2026-12-01']))
            ->assertRedirect($url)->assertSessionHasErrors('hasta');
        $this->get($url)->assertOk()->assertSeeText('La fecha hasta debe ser igual o posterior a la fecha desde.');
        $this->get(route('panel.historial', ['desde' => '2026-02-30', 'hasta' => 'ayer']))
            ->assertSessionHasErrors(['desde', 'hasta']);
        $this->get(route('panel.historial', ['registro_id' => 7]))->assertSessionHasErrors('entidad');
        $this->get($url)->assertOk()->assertSeeText('Selecciona el tipo de registro afectado para buscar por ID.');
        $this->get(route('panel.historial', ['entidad' => 'usuarios', 'registro_id' => -1, 'actor_id' => 'Ana']))
            ->assertSessionHasErrors(['entidad', 'registro_id', 'actor_id']);
    }

    public function test_distingue_un_historial_vacio_de_una_busqueda_sin_coincidencias(): void
    {
        $this->get(route('panel.historial'))->assertOk()->assertSeeText('Todavía no hay cambios registrados.');
        $this->anotar('Oferta registrada');
        $this->get(route('panel.historial', ['entidad' => 'roles']))->assertOk()
            ->assertSeeText('No hay cambios que coincidan con los filtros.')->assertSeeText('Limpiar filtros')
            ->assertDontSeeText('Todavía no hay cambios registrados.');
        $this->get(route('panel.historial'))->assertOk()->assertSeeText('Oferta registrada');
    }

    public function test_sin_historial_ver_puede_ver_la_ficha_pero_no_el_enlace_ni_la_url_directa(): void
    {
        $lector = User::factory()->create();
        $rol = Role::create(['codigo' => 'lector_usuarios', 'nombre' => 'Lector de usuarios']);
        $rol->asignarPermiso(Permiso::where('codigo', 'usuarios.ver')->sole());
        $lector->asignarRol($rol);
        $url = route('panel.historial', ['entidad' => 'users', 'registro_id' => $this->fernando->id]);
        $this->actingAs($lector)->get(route('panel.usuario', $this->fernando))->assertOk()
            ->assertDontSeeText('Ver historial')->assertDontSee(e($url), false);
        $this->get($url)->assertForbidden();
        $this->get(route('panel.historial'))->assertForbidden();
    }
}
