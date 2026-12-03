<?php

namespace Tests\Feature;

use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PanelAdministracionTest extends TestCase
{
    private User $admin;
    private Role $rolAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararBaseAislada();
        $this->seed(RbacSeeder::class);
        $this->withoutVite();
        $this->rolAdmin = Role::where('codigo', Role::ADMINISTRADOR)->sole();
        $this->admin = User::factory()->create();
        $this->admin->asignarRol($this->rolAdmin);
    }

    private function permiso(string $codigo): Permiso
    {
        return Permiso::where('codigo', $codigo)->sole();
    }

    private function cuenta(): array
    {
        return ['name' => 'Elena Rivera', 'email' => 'elena@example.test', 'password' => 'Clave de prueba', 'password_confirmation' => 'Clave de prueba'];
    }

    private function codigoAlta(): array
    {
        config(['mail.default' => 'array']);
        $this->post(route('panel.enviar-codigo'), ['email' => $this->cuenta()['email']])
            ->assertRedirectToRoute('panel.crear')->assertSessionHasNoErrors();
        $correo = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        preg_match('/[0-9]{8}/', $correo->getTextBody(), $codigo);

        return ['codigo_verificacion' => $codigo[0]];
    }

    public function test_actualizacion_de_instalacion_existente_respeta_las_personalizaciones(): void
    {
        $this->permiso('usuarios.crear')->delete(); // Simula el catálogo de la etapa anterior.
        $retirado = $this->permiso('matematica.ver');
        $this->rolAdmin->permisos()->detach($retirado->id);
        $migracion = require database_path('migrations/2026_11_29_000000_agregar_permiso_crear_usuarios.php');
        $migracion->up();
        $this->assertTrue($this->admin->can('usuarios.crear'));
        $this->assertFalse($this->admin->can('matematica.ver'));
        $this->rolAdmin->permisos()->detach($this->permiso('usuarios.crear')->id);
        $migracion->up();
        $this->seed(RbacSeeder::class);
        $this->assertFalse($this->admin->can('usuarios.crear'));
    }

    public function test_un_rol_compartido_por_dos_administradores_tambien_puede_ser_el_ultimo_acceso(): void
    {
        User::factory()->create()->asignarRol($this->rolAdmin);
        $permiso = $this->permiso('roles.ver');
        $this->actingAs($this->admin)->deleteJson("/admin/roles/{$this->rolAdmin->id}/permisos/{$permiso->id}")
            ->assertUnprocessable()->assertJsonValidationErrors('asignacion');
        $this->assertTrue($this->rolAdmin->permisos()->whereKey($permiso->id)->exists());
    }

    private function previa(Role $rol, array $cambios): string
    {
        $this->post(route('panel.preparar', $rol), $cambios)->assertRedirect(route('panel.impacto', $rol));
        $pagina = $this->get(route('panel.impacto', $rol))->assertOk();

        return $pagina->viewData('token');
    }

    public function test_recorrido_de_cuenta_asignaciones_y_todos_los_origenes(): void
    {
        $this->actingAs($this->admin)->get(route('panel.inicio'))->assertRedirect(route('panel.usuarios'));
        $this->get(route('panel.crear'))->assertOk()->assertSee('Enviar código de verificación');
        $codigo = $this->codigoAlta();
        $this->get(route('panel.crear'))->assertOk()->assertSee('Confirmar contraseña');
        $this->post(route('panel.guardar'), $this->cuenta() + $codigo)->assertSessionHasNoErrors();
        $usuario = User::where('email', 'elena@example.test')->sole();
        $this->assertTrue(Hash::check('Clave de prueba', $usuario->password));
        $pagina = $this->get(route('panel.usuarios', ['buscar' => 'elena@']))->assertOk()->assertSee('Sin roles');
        $this->assertSame(['elena@example.test'], $pagina->viewData('usuarios')->pluck('email')->all());
        $registro = Role::where('codigo', 'encargado_registro')->sole();
        $segundo = Role::create(['codigo' => 'apoyo', 'nombre' => 'Apoyo']);
        $segundo->asignarPermiso($this->permiso('cotizaciones.editar'));
        foreach ([$registro, $segundo] as $rol) {
            $this->post(route('panel.asignar', $usuario), ['role_id' => $rol->id])->assertRedirect(route('panel.usuario', $usuario));
        }
        $this->get(route('panel.usuario', $usuario))->assertOk()->assertSee('cotizaciones.editar')
            ->assertSee('Concedido por Apoyo, Encargado de registro');
        $this->delete(route('panel.retirar', [$usuario, $registro]))->assertRedirect(route('panel.usuario', $usuario));
        $this->get(route('panel.usuario', $usuario))->assertSee('cotizaciones.editar')->assertSee('Concedido por Apoyo');
        $this->assertTrue($usuario->can('cotizaciones.editar'));
        $this->get(route('panel.roles'))->assertOk()->assertSee('Apoyo');
        $this->get(route('panel.rol', $segundo))->assertOk()->assertViewHas('rol', fn ($r) => $r->usuarios_count === 1);
        $this->get(route('panel.permisos'))->assertOk()->assertSee('usuarios.crear');
    }

    public function test_validacion_de_alta_y_creador_sin_facultad_de_asignacion(): void
    {
        $creador = User::factory()->create();
        $rol = Role::create(['codigo' => 'altas', 'nombre' => 'Altas']);
        $rol->asignarPermiso($this->permiso('usuarios.crear'));
        $creador->asignarRol($rol);
        $this->actingAs($creador)->get(route('panel.inicio'))->assertRedirect(route('panel.crear'));
        $this->get(route('panel.crear'))->assertOk()->assertDontSee(route('panel.roles'));
        $this->from(route('panel.crear'))->post(route('panel.guardar'), array_replace($this->cuenta(), [
            'email' => $this->admin->email, 'password_confirmation' => '',
        ]))->assertSessionHasErrors(['email', 'password'])->assertSessionHasInput('name', 'Elena Rivera')
            ->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');
        $this->post(route('panel.guardar'), $this->cuenta() + ['roles' => [$this->rolAdmin->id]])
            ->assertSessionHasErrors('roles');
        $this->assertDatabaseCount('users', 2);
        $this->post(route('panel.guardar'), $this->cuenta() + $this->codigoAlta())->assertRedirect(route('panel.crear'));
        $usuario = User::where('email', 'elena@example.test')->sole();
        $this->post(route('panel.asignar', $usuario), ['role_id' => $this->rolAdmin->id])->assertForbidden();
        $this->assertSame(0, $usuario->roles()->count());
    }

    public function test_impacto_distingue_usuarios_y_exige_confirmar_el_resumen_actualizado(): void
    {
        $this->actingAs($this->admin);
        $rol = Role::where('codigo', 'evaluador_economico')->sole();
        $otro = Role::where('codigo', 'encargado_registro')->sole();
        $usuarios = User::factory()->count(5)->create();
        foreach ($usuarios as $i => $usuario) {
            $usuario->asignarRol($rol);
            if ($i < 2) {
                $usuario->asignarRol($otro);
            }
        }
        $quitar = $this->permiso('cotizaciones.ver');
        $agregar = $this->permiso('alternativas.editar');
        $cambios = ['retirar' => [$quitar->id], 'agregar' => [$agregar->id]];
        $token = $this->previa($rol, $cambios);
        $this->get(route('panel.impacto', $rol))->assertSee('Perderán el permiso: 3. Lo conservarán por otro rol: 2.');
        $this->delete(route('panel.cancelar', $rol))->assertRedirect(route('panel.rol', $rol));
        $this->post(route('panel.confirmar', $rol), ['token' => $token])->assertNotFound();
        $this->assertTrue($rol->permisos()->whereKey($quitar->id)->exists());
        $token = $this->previa($rol, $cambios);
        $this->putJson("/admin/usuarios/{$usuarios[2]->id}/roles/{$otro->id}")->assertNoContent();
        $this->post(route('panel.confirmar', $rol), ['token' => $token])->assertRedirect(route('panel.impacto', $rol));
        $pagina = $this->get(route('panel.impacto', $rol))->assertSee('Perderán el permiso: 2. Lo conservarán por otro rol: 3.');
        $this->assertTrue($rol->permisos()->whereKey($quitar->id)->exists());
        $this->assertFalse($rol->permisos()->whereKey($agregar->id)->exists());
        $extra = $this->permiso('roles.asignar_permisos');
        $this->post(route('panel.confirmar', $rol), ['token' => $pagina->viewData('token'), 'agregar' => [$extra->id]])
            ->assertRedirect(route('panel.rol', $rol));
        $this->assertFalse($rol->permisos()->whereKey($extra->id)->exists());
        $this->assertTrue($rol->permisos()->whereKey($agregar->id)->exists());
        $this->assertFalse($rol->permisos()->whereKey($quitar->id)->exists());
    }

    public function test_ultimo_acceso_se_protege_en_panel_y_api_y_puede_sobrevivir_por_otro_rol(): void
    {
        $this->actingAs($this->admin);
        $permiso = $this->permiso('usuarios.ver');
        $apiUsuario = "/admin/usuarios/{$this->admin->id}/roles/{$this->rolAdmin->id}";
        $apiRol = "/admin/roles/{$this->rolAdmin->id}/permisos/{$permiso->id}";
        $this->deleteJson($apiUsuario)->assertUnprocessable()->assertJsonValidationErrors('asignacion');
        $this->deleteJson($apiRol)->assertUnprocessable()->assertJsonValidationErrors('asignacion');
        $this->from(route('panel.usuario', $this->admin))->delete(route('panel.retirar', [$this->admin, $this->rolAdmin]))
            ->assertSessionHasErrors('asignacion');
        $token = $this->previa($this->rolAdmin, ['retirar' => [$permiso->id]]);
        $this->post(route('panel.confirmar', $this->rolAdmin), ['token' => $token])->assertSessionHasErrors('asignacion');
        $this->assertTrue($this->admin->can('usuarios.ver'));
        $respaldo = Role::create(['codigo' => 'respaldo', 'nombre' => 'Respaldo']);
        $respaldo->asignarPermiso($permiso);
        $this->admin->asignarRol($respaldo);
        $this->deleteJson($apiRol)->assertNoContent();
        $this->assertTrue($this->admin->can('usuarios.ver'));
        $this->deleteJson($apiUsuario)->assertUnprocessable();
        $segunda = User::factory()->create();
        $segunda->asignarRol($respaldo);
        $segunda->asignarRol($this->rolAdmin);
        $this->deleteJson($apiUsuario)->assertNoContent();
        $this->assertTrue($segunda->can('usuarios.retirar_roles'));
    }

    public function test_la_confirmacion_revalida_el_permiso_de_quien_confirma(): void
    {
        $otro = User::factory()->create();
        $otro->asignarRol($this->rolAdmin);
        $delegado = Role::create(['codigo' => 'delegado', 'nombre' => 'Delegado']);
        foreach (['roles.ver', 'roles.retirar_permisos'] as $codigo) {
            $delegado->asignarPermiso($this->permiso($codigo));
        }
        $actor = User::factory()->create();
        $actor->asignarRol($delegado);
        $this->actingAs($actor);
        $quitar = $this->permiso('cotizaciones.ver');
        $rol = Role::where('codigo', 'evaluador_economico')->sole();
        $token = $this->previa($rol, ['retirar' => [$quitar->id]]);
        $this->actingAs($otro)->deleteJson("/admin/roles/{$delegado->id}/permisos/".$this->permiso('roles.retirar_permisos')->id)->assertNoContent();
        $this->actingAs($actor)->get(route('panel.impacto', $rol))->assertOk()
            ->assertDontSee(route('panel.confirmar', $rol))->assertSee('Cancelar');
        $this->post(route('panel.confirmar', $rol), ['token' => $token])->assertForbidden();
        $this->assertTrue($rol->permisos()->whereKey($quitar->id)->exists());
    }

    public function test_panel_filtra_por_permiso_y_conserva_los_contratos_json(): void
    {
        $this->get(route('panel.inicio'))->assertRedirectToRoute('login');
        $this->getJson(route('panel.usuarios'))->assertUnauthorized();
        $usuario = User::factory()->create();
        $this->actingAs($usuario)->get('/')->assertDontSee(route('panel.inicio'));
        foreach (['inicio', 'usuarios', 'crear', 'roles', 'permisos'] as $seccion) {
            $this->get(route('panel.'.$seccion))->assertForbidden();
        }
        $this->actingAs($this->admin);
        User::factory()->count(16)->create(['name' => 'Persona buscada']);
        $lista = $this->get(route('panel.usuarios', ['buscar' => 'Persona buscada', 'page' => 2]))->assertOk();
        $this->assertCount(1, $lista->viewData('usuarios'));
        $this->getJson('/admin/usuarios')->assertOk()->assertJsonStructure(['data', 'current_page']);
        $this->getJson('/admin/roles')->assertOk()->assertJsonFragment(['codigo' => 'administrador']);
        $this->getJson('/admin/permisos')->assertOk()->assertJsonFragment(['codigo' => 'usuarios.crear']);
    }
}
