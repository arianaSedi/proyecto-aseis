<?php

namespace Tests\Feature;

use App\Models\Alternativa;
use App\Models\Cotizacion;
use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\BloqueASeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AutorizacionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $conexion = DB::connection();
        $this->assertContains(
            [$conexion->getDriverName(), $conexion->getDatabaseName()],
            [['sqlite', ':memory:'], ['mysql', 'aseis_rbac_testing']],
            'La suite requiere una base de pruebas aislada.'
        );
        $this->artisan('migrate')->assertSuccessful();
        $conexion->beginTransaction();
        $this->beforeApplicationDestroyed(fn () => $conexion->rollBack());
        $this->seed([RbacSeeder::class, BloqueASeeder::class]);
        $this->withoutVite();
    }

    private function rol(string $codigo): Role
    {
        return Role::where('codigo', $codigo)->firstOrFail();
    }

    private function usuarioCon(string ...$roles): User
    {
        $usuario = User::factory()->create();
        foreach ($roles as $codigo) {
            $usuario->asignarRol($this->rol($codigo));
        }

        return $usuario;
    }

    public function test_invitado_y_usuario_sin_roles_no_acceden_a_operaciones_protegidas(): void
    {
        $usuario = $this->usuarioCon();
        $a = Alternativa::firstOrFail()->id;
        $c = Cotizacion::firstOrFail()->id;
        $r = $this->rol(Role::ADMINISTRADOR)->id;
        $p = Permiso::firstOrFail()->id;
        $rutas = [
            ['GET', '/alternativas'], ['GET', "/alternativas/$a"], ['GET', '/alternativas/create'],
            ['GET', "/alternativas/$a/edit"], ['POST', '/alternativas'], ['PUT', "/alternativas/$a"],
            ['DELETE', "/alternativas/$a"], ['POST', "/alternativas/$a/cotizaciones"],
            ['PATCH', "/cotizaciones/$c"], ['DELETE', "/cotizaciones/$c"],
            ['GET', '/storage/evidencias/cotizaciones/prueba.pdf'],
            ['GET', '/economia/matematica'], ['POST', '/economia/matematica/calcular'],
            ['GET', '/economia/evaluacion'], ['GET', '/economia/depreciacion'],
            ['GET', '/economia/impuestos'], ['GET', '/economia/reemplazo'],
            ['GET', '/maqueta/alternativas'], ['GET', '/maqueta/alternativas/A'],
            ['GET', '/maqueta/alternativas/nueva'], ['GET', '/maqueta/alternativas/A/editar'],
            ['GET', '/maqueta/evaluacion'], ['GET', '/maqueta/depreciacion'],
            ['GET', '/admin/usuarios'], ['GET', '/admin/roles'], ['GET', '/admin/permisos'],
            ['PUT', "/admin/usuarios/{$usuario->id}/roles/$r"], ['DELETE', "/admin/usuarios/{$usuario->id}/roles/$r"],
            ['PUT', "/admin/roles/$r/permisos/$p"], ['DELETE', "/admin/roles/$r/permisos/$p"],
        ];

        $this->get('/')->assertOk();
        foreach ($rutas as [$metodo, $uri]) {
            $this->call($metodo, $uri)->assertUnauthorized();
        }
        $this->actingAs($usuario);
        foreach ($rutas as [$metodo, $uri]) {
            $this->call($metodo, $uri)->assertForbidden();
        }
        $this->assertDatabaseCount('role_user', 0);
    }

    public function test_peticion_sin_sesion_recibe_401_y_la_escritura_con_sesion_conserva_csrf(): void
    {
        // Activa la verificación CSRF que Laravel omite durante las pruebas HTTP.
        $this->app->instance('env', 'local');
        $this->post('/alternativas')->assertUnauthorized();
        $this->getJson('/alternativas')->assertUnauthorized();
        $this->actingAs($this->usuarioCon('encargado_registro'))->post('/alternativas')->assertStatus(419);
    }

    public function test_registro_crea_y_edita_cotizaciones_pero_no_puede_eliminar(): void
    {
        $this->actingAs($this->usuarioCon('encargado_registro'));
        $a = Alternativa::firstOrFail();
        $this->get("/alternativas/{$a->id}/edit")->assertOk();
        $this->post("/alternativas/{$a->id}/cotizaciones", [
            'codigo' => ' c1 ', 'proveedor' => 'Taller', 'descripcion' => 'Equipo',
            'monto' => 100, 'tipo_fuente' => 'catalogo',
        ])->assertRedirect(route('alternativas.show', $a));
        $c = Cotizacion::where('codigo', 'C1')->firstOrFail();
        $this->patch("/cotizaciones/{$c->id}", ['monto' => 125, 'codigo' => 'c1'])
            ->assertRedirect(route('alternativas.show', $a));
        $this->assertSame('125.00', $c->fresh()->monto);
        $this->patchJson("/cotizaciones/{$c->id}", ['codigo' => 'A1', 'monto' => -1])
            ->assertUnprocessable()->assertJsonValidationErrors(['codigo', 'monto']);
        $this->delete("/cotizaciones/{$c->id}")->assertForbidden();
        $this->delete("/alternativas/{$a->id}")->assertForbidden();
        $this->get('/economia/matematica')->assertForbidden();
        $this->assertDatabaseHas('cotizaciones', ['id' => $c->id, 'proveedor' => 'Taller']);
    }

    public function test_evaluador_consulta_y_calcula_pero_no_modifica_datos(): void
    {
        $this->actingAs($this->usuarioCon('evaluador_economico'));
        $a = Alternativa::firstOrFail();
        $c = Cotizacion::where('codigo', 'A1')->firstOrFail();
        $this->get('/alternativas')->assertOk();
        $this->get("/alternativas/{$a->id}")->assertOk()->assertSee($c->proveedor);
        $this->get('/economia/matematica')->assertOk();
        $this->post('/economia/matematica/calcular', [
            'operacion' => 'simple', 'capital' => 100, 'tasa' => 10, 'periodos' => 2,
        ])->assertOk()->assertViewHas('resultado', 20);
        $this->get('/economia/evaluacion?tmar=5')->assertOk()->assertViewHas('resultados');
        $this->get('/economia/depreciacion')->assertOk()->assertViewHas('tablas');
        $this->get('/economia/impuestos?json=1')->assertOk()->assertJsonStructure(['tabla', 'indicadores']);
        $this->get('/economia/reemplazo?json=1')->assertOk()->assertJsonStructure(['vidaEconomica', 'caueMinimo']);
        $this->get('/maqueta/evaluacion')->assertOk();
        $this->get('/maqueta/depreciacion')->assertOk();
        $this->get('/maqueta/alternativas/A/editar')->assertForbidden();
        $this->post('/alternativas')->assertForbidden();
        $this->put("/alternativas/{$a->id}")->assertForbidden();
        $this->post("/alternativas/{$a->id}/cotizaciones")->assertForbidden();
        $this->patch("/cotizaciones/{$c->id}", ['monto' => 1])->assertForbidden();
        $this->delete("/cotizaciones/{$c->id}")->assertForbidden();
        $this->assertSame('450.00', $c->fresh()->monto);
    }

    public function test_flujos_combinados_comprueban_cada_permiso(): void
    {
        $this->actingAs($this->usuarioCon('evaluador_economico'));
        $rol = $this->rol('evaluador_economico');
        $rol->permisos()->detach(Permiso::where('codigo', 'evaluacion.calcular')->firstOrFail()->id);
        $this->get('/economia/evaluacion')->assertForbidden();
        $this->get('/maqueta/evaluacion')->assertForbidden();
        $this->get('/economia/depreciacion')->assertOk();
        $rol->permisos()->detach(Permiso::where('codigo', 'cotizaciones.ver')->firstOrFail()->id);
        $this->get('/alternativas')->assertForbidden();
        $this->get('/alternativas/'.Alternativa::firstOrFail()->id)->assertForbidden();
        $this->get('/maqueta/alternativas/A')->assertForbidden();
        $this->get('/economia/depreciacion')->assertForbidden();
    }

    public function test_administrador_consulta_y_modifica_asignaciones_con_efecto_inmediato(): void
    {
        $admin = $this->usuarioCon(Role::ADMINISTRADOR);
        $usuario = $this->usuarioCon();
        $rol = $this->rol('encargado_registro');
        $permiso = Permiso::where('codigo', 'matematica.ver')->firstOrFail();
        $asignacion = "/admin/usuarios/{$usuario->id}/roles/{$rol->id}";
        $concesion = "/admin/roles/{$rol->id}/permisos/{$permiso->id}";
        $this->actingAs($admin);
        $this->getJson('/admin/usuarios')->assertOk()->assertJsonFragment(['email' => $usuario->email])
            ->assertJsonMissingPath('data.0.password');
        $this->getJson('/admin/roles')->assertOk()->assertJsonFragment(['codigo' => $rol->codigo]);
        $this->getJson('/admin/permisos')->assertOk()->assertJsonFragment(['codigo' => $permiso->codigo]);
        $this->putJson($asignacion)->assertNoContent();
        $this->putJson($asignacion)->assertNoContent();
        $this->actingAs($usuario)->get('/alternativas')->assertOk();
        $this->get('/economia/matematica')->assertForbidden();
        $this->actingAs($admin)->putJson($concesion)->assertNoContent();
        $this->putJson($concesion)->assertNoContent();
        $this->actingAs($usuario)->get('/economia/matematica')->assertOk();
        $this->actingAs($admin)->deleteJson($concesion)->assertNoContent();
        $this->actingAs($usuario)->get('/economia/matematica')->assertForbidden();
        $this->actingAs($admin)->deleteJson($asignacion)->assertNoContent();
        $this->actingAs($usuario)->get('/alternativas')->assertForbidden();
    }

    public function test_cuenta_de_registro_no_puede_otorgarse_roles_ni_cambiar_sus_permisos(): void
    {
        $usuario = $this->usuarioCon('encargado_registro');
        $this->actingAs($usuario);
        $admin = $this->rol(Role::ADMINISTRADOR);
        $rol = $this->rol('encargado_registro');
        $permiso = Permiso::where('codigo', 'usuarios.asignar_roles')->firstOrFail();
        $this->putJson("/admin/usuarios/{$usuario->id}/roles/{$admin->id}")->assertForbidden();
        $this->deleteJson("/admin/usuarios/{$usuario->id}/roles/{$rol->id}")->assertForbidden();
        $this->putJson("/admin/roles/{$rol->id}/permisos/{$permiso->id}")->assertForbidden();
        $this->deleteJson("/admin/roles/{$admin->id}/permisos/{$permiso->id}")->assertForbidden();
        $this->assertFalse($usuario->can($permiso->codigo));
        $this->assertSame([$rol->id], $usuario->roles()->pluck('roles.id')->all());
    }

    public function test_varios_roles_suman_permisos_y_al_retirar_uno_sobreviven_los_compartidos(): void
    {
        $usuario = $this->usuarioCon('encargado_registro', 'evaluador_economico');
        $this->actingAs($usuario);
        $this->get('/alternativas/create')->assertOk();
        $this->get('/economia/matematica')->assertOk();
        $usuario->roles()->detach($this->rol('encargado_registro')->id);
        $this->get('/alternativas/create')->assertForbidden();
        $this->get('/alternativas')->assertOk();
        $this->get('/economia/matematica')->assertOk();
        $usuario->roles()->detach($this->rol('evaluador_economico')->id);
        $this->get('/alternativas')->assertForbidden();
    }

    public function test_administracion_rechaza_identificadores_invalidos_o_inexistentes(): void
    {
        $admin = $this->usuarioCon(Role::ADMINISTRADOR);
        $this->actingAs($admin);
        $rol = $this->rol(Role::ADMINISTRADOR);
        $this->putJson("/admin/usuarios/{$admin->id}/roles/texto")->assertNotFound();
        $this->putJson("/admin/usuarios/0/roles/{$rol->id}")->assertNotFound();
        $this->putJson("/admin/roles/{$rol->id}/permisos/0")->assertNotFound();
        $this->deleteJson('/admin/roles/0/permisos/0')->assertNotFound();
        $this->assertDatabaseCount('role_user', 1);
    }

    public function test_seeder_repetible_respeta_revocaciones_y_concesiones_posteriores(): void
    {
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('role_user', 0);
        $admin = $this->rol(Role::ADMINISTRADOR);
        $registro = $this->rol('encargado_registro');
        $this->assertEqualsCanonicalizing(array_keys(Permiso::CATALOGO), $admin->permisos()->pluck('codigo')->all());
        $registro->permisos()->detach();
        $adicional = Permiso::where('codigo', 'matematica.ver')->firstOrFail();
        $registro->asignarPermiso($adicional);
        $retirado = Permiso::where('codigo', 'roles.asignar_permisos')->firstOrFail();
        $admin->permisos()->detach($retirado->id);
        $cantidad = DB::table('permiso_role')->count();
        $this->seed(RbacSeeder::class);
        $this->seed(RbacSeeder::class);
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('permisos', count(Permiso::CATALOGO));
        $this->assertDatabaseCount('permiso_role', $cantidad);
        $this->assertSame([$adicional->id], $registro->permisos()->pluck('permisos.id')->all());
        $this->assertDatabaseMissing('permiso_role', ['role_id' => $admin->id, 'permiso_id' => $retirado->id]);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_borrar_rol_limpia_ambas_asignaciones_y_conserva_cuenta_y_catalogo(): void
    {
        $usuario = $this->usuarioCon('encargado_registro');
        $rol = $this->rol('encargado_registro');
        $this->assertTrue($rol->usuarios()->whereKey($usuario->id)->exists());
        $this->assertTrue($rol->permisos()->firstOrFail()->roles()->whereKey($rol->id)->exists());
        $rol->delete();
        $this->assertDatabaseMissing('role_user', ['role_id' => $rol->id]);
        $this->assertDatabaseMissing('permiso_role', ['role_id' => $rol->id]);
        $this->assertDatabaseHas('users', ['id' => $usuario->id]);
        $this->assertDatabaseCount('permisos', count(Permiso::CATALOGO));
    }

    public function test_artisan_otorga_administracion_solo_a_la_cuenta_indicada(): void
    {
        $primero = $this->usuarioCon();
        $elegido = $this->usuarioCon();
        $this->artisan('aseis:otorgar-admin', ['email' => 'ausente@example.com'])->assertFailed();
        $this->artisan('aseis:otorgar-admin', ['email' => $elegido->email])->assertSuccessful();
        $this->artisan('aseis:otorgar-admin', ['email' => $elegido->email])->assertSuccessful();
        $this->assertDatabaseCount('role_user', 1);
        $this->assertFalse($primero->can('usuarios.asignar_roles'));
        $this->assertTrue($elegido->can('usuarios.asignar_roles'));
    }

    public function test_evidencia_anterior_y_reemplazo_privado_requieren_permiso_de_consulta(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $c = Cotizacion::firstOrFail();
        $anterior = 'evidencias/cotizaciones/anterior.pdf';
        Storage::disk('public')->put($anterior, 'Evidencia anterior');
        $c->update(['archivo' => $anterior]);
        $this->get($c->archivo_url)->assertUnauthorized();
        $this->actingAs($this->usuarioCon('encargado_registro'))->get($c->archivo_url)->assertOk();
        $this->patch("/cotizaciones/{$c->id}", ['monto' => 140])->assertRedirect();
        Storage::disk('public')->assertExists($anterior);
        $this->patch("/cotizaciones/{$c->id}", [
            'archivo' => UploadedFile::fake()->create('nueva.pdf', 1, 'application/pdf'),
        ])->assertRedirect();
        $c->refresh();
        Storage::disk('public')->assertMissing($anterior);
        Storage::disk('local')->assertExists($c->archivo);
        Storage::disk('public')->assertMissing($c->archivo);
        $this->get($c->archivo_url)->assertOk();
        $this->actingAs($this->usuarioCon())->get($c->archivo_url)->assertForbidden();
        $this->actingAs($this->usuarioCon(Role::ADMINISTRADOR))->delete("/cotizaciones/{$c->id}")->assertRedirect();
        Storage::disk('local')->assertMissing($c->archivo);
        $this->get($c->archivo_url)->assertNotFound();
    }
}
