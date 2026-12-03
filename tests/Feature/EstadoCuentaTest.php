<?php

namespace Tests\Feature;

use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class EstadoCuentaTest extends TestCase
{
    private User $admin;
    private User $cuenta;
    private Role $rolAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararBaseAislada();
        $this->withoutVite();
        $this->seed(RbacSeeder::class);
        $this->rolAdmin = Role::where('codigo', Role::ADMINISTRADOR)->sole();
        $this->admin = User::factory()->create();
        $this->admin->asignarRol($this->rolAdmin);
        $this->cuenta = User::factory()->create(['name' => 'Ana Rivera']);
    }

    private function datosBaja(): array
    {
        return ['activa' => 0, 'version_acceso' => 0, 'motivo' => 'Terminó su período en la directiva.'];
    }

    public function test_el_formulario_confirma_ambos_cambios_con_el_nombre_el_motivo_y_csrf(): void
    {
        config(['session.driver' => 'database']);
        $admin = $this->entrar($this->admin);
        $this->app->instance('env', 'local'); // Activa la verificación CSRF real.
        $ficha = route('panel.usuario', $this->cuenta);
        foreach (['Confirmar desactivación', 'Confirmar reactivación'] as $paso => $confirmacion) {
            $this->navegador($admin);
            $pagina = $this->get($ficha)->assertOk();
            $documento = new DOMDocument;
            $documento->loadHTML($pagina->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($documento);
            $form = $xpath->query('//details/form[@action="'.route('panel.estado', $this->cuenta).'"]')->item(0);
            $this->assertInstanceOf(DOMElement::class, $form);
            $this->assertSame('post', strtolower($form->getAttribute('method')));
            $this->assertStringContainsString($this->cuenta->name, $form->textContent);
            $this->assertStringContainsString($confirmacion, $form->textContent);
            $campos = [];
            foreach ($xpath->query('.//input[@name]', $form) as $campo) {
                $campos[$campo->getAttribute('name')] = $campo->getAttribute('value');
            }
            $this->assertNotEmpty($campos['_token']);
            $this->assertSame(1, $xpath->query('.//input[@name="motivo" and @required]', $form)->length);
            $campos['motivo'] = $paso === 0 ? 'Terminó el período.' : 'Comienza otro período.';
            $this->navegador($admin);
            $this->post($form->getAttribute('action'), ['_token' => ''] + $campos)->assertStatus(419);
            $this->navegador($admin);
            $this->post($form->getAttribute('action'), $campos)->assertRedirect($ficha)->assertSessionHasNoErrors();
            $this->assertSame((bool) $paso, $this->cuenta->fresh()->activa);
        }
        $this->assertDatabaseCount('historial', 2);
    }

    public function test_desactivar_y_reactivar_conserva_autoria_roles_e_historial_sin_duplicados(): void
    {
        $rol = Role::where('codigo', 'encargado_registro')->sole();
        $this->cuenta->asignarRol($rol);
        $autoria = ['fecha' => '2026-11-28 10:00:00', 'actor_id' => $this->cuenta->id,
            'actor_nombre' => $this->cuenta->name, 'entidad' => 'roles', 'registro_id' => $rol->id,
            'referencia' => $rol->codigo, 'campo' => 'Permiso de prueba', 'anterior' => 'Sin asignar', 'nuevo' => 'Asignado'];
        $movimiento = DB::table('historial')->insertGetId($autoria);
        $this->freezeSecond();
        $this->actingAs($this->admin);
        $ficha = route('panel.usuario', $this->cuenta);
        $url = route('panel.estado', $this->cuenta);
        $lista = route('panel.usuarios', ['buscar' => $this->cuenta->email]);
        $historial = route('panel.historial', ['entidad' => 'users', 'registro_id' => $this->cuenta->id]);
        $this->get($lista)->assertOk()->assertSeeText('Activa');
        $this->get($ficha)->assertOk()->assertSeeText('Desactivar cuenta')->assertSeeText($this->cuenta->name)
            ->assertSee('name="motivo"', false)->assertSee('href="'.e($historial).'"', false);
        $baja = $this->datosBaja();
        $this->patch($url, $baja)->assertRedirect($ficha)->assertSessionHasNoErrors();
        $this->patchJson($url, $baja)->assertUnprocessable()->assertJsonValidationErrors('estado');
        $this->get($lista)->assertOk()->assertSeeText('Inactiva');
        $this->get($ficha)->assertOk()->assertSeeText('Inactiva')->assertSeeText('Reactivar cuenta')
            ->assertSeeText($rol->nombre)->assertDontSeeText('Desactivar cuenta');
        $this->assertDatabaseHas('role_user', ['user_id' => $this->cuenta->id, 'role_id' => $rol->id]);
        $this->assertDatabaseHas('historial', $autoria + ['id' => $movimiento]);
        $afectada = ['entidad' => 'users', 'registro_id' => $this->cuenta->id, 'referencia' => $this->cuenta->name,
            'actor_id' => $this->admin->id, 'actor_nombre' => $this->admin->name, 'campo' => 'Estado de la cuenta',
            'fecha' => now()->toDateTimeString()];
        $this->assertDatabaseHas('historial', $afectada + ['anterior' => 'Activa', 'nuevo' => 'Inactiva', 'motivo' => $baja['motivo']]);
        $this->get($historial)->assertOk()->assertSeeText($baja['motivo'])->assertDontSeeText('Permiso de prueba');

        $alta = ['activa' => 1, 'version_acceso' => 1, 'motivo' => 'Se reincorpora a la directiva.'];
        $this->patch($url, $alta)->assertRedirect($ficha)->assertSessionHasNoErrors();
        $this->patchJson($url, $alta)->assertUnprocessable();
        $this->patchJson($url, $baja)->assertUnprocessable(); // Reenvío de la primera ficha tras la reactivación.
        $this->assertDatabaseCount('historial', 3);
        $this->assertDatabaseHas('historial', $afectada + ['anterior' => 'Inactiva', 'nuevo' => 'Activa', 'motivo' => $alta['motivo']]);
        $this->assertTrue($this->cuenta->fresh()->can('cotizaciones.editar'));
    }

    public function test_exige_permiso_y_motivo_en_ambas_transiciones(): void
    {
        $lector = Role::create(['codigo' => 'lector', 'nombre' => 'Lector']);
        $lector->asignarPermiso(Permiso::where('codigo', 'usuarios.ver')->sole());
        $this->cuenta->asignarRol($lector);
        $url = route('panel.estado', $this->cuenta);
        $this->patchJson($url, $this->datosBaja())->assertUnauthorized();
        $this->actingAs($this->cuenta)->get(route('panel.usuario', $this->cuenta))->assertOk()->assertDontSee($url);
        $this->patchJson($url, $this->datosBaja())->assertForbidden();
        $this->actingAs($this->admin);
        foreach (['   ', str_repeat('a', 501), ['texto']] as $motivo) {
            $this->patchJson($url, ['motivo' => $motivo] + $this->datosBaja())->assertUnprocessable()->assertJsonValidationErrors('motivo');
        }
        $this->assertDatabaseCount('historial', 0);
        $this->patchJson($url, $this->datosBaja())->assertNoContent();
        $this->patchJson($url, ['activa' => 1, 'version_acceso' => 1])->assertUnprocessable()->assertJsonValidationErrors('motivo');
        $this->assertFalse($this->cuenta->fresh()->activa);
        $this->assertDatabaseCount('historial', 1);
    }

    public function test_un_administrador_inactivo_no_respalda_una_baja_ni_la_retirada_de_roles_o_permisos(): void
    {
        // La cuenta de respaldo conserva el rol administrador y todos sus permisos.
        $this->cuenta->asignarRol($this->rolAdmin);
        $this->actingAs($this->admin)->patchJson(route('panel.estado', $this->cuenta), $this->datosBaja())->assertNoContent();
        // La cuenta activa obtiene su capacidad administrativa de otro rol.
        $operativo = Role::create(['codigo' => 'directiva', 'nombre' => 'Directiva']);
        $operativo->permisos()->attach($this->rolAdmin->permisos()->allRelatedIds());
        $this->admin->roles()->sync([$operativo->id]);
        $this->patchJson(route('panel.estado', $this->admin), $this->datosBaja())->assertUnprocessable()->assertJsonValidationErrors('asignacion');
        $this->deleteJson("/admin/usuarios/{$this->admin->id}/roles/{$operativo->id}")->assertUnprocessable()->assertJsonValidationErrors('asignacion');
        $permiso = Permiso::where('codigo', 'roles.ver')->sole();
        $this->deleteJson("/admin/roles/{$operativo->id}/permisos/{$permiso->id}")->assertUnprocessable()->assertJsonValidationErrors('asignacion');
        $this->assertTrue($this->admin->fresh()->activa);
        $this->assertTrue($this->admin->can($permiso->codigo));
        $this->assertDatabaseCount('historial', 1);
    }

    public function test_un_fallo_en_el_historial_revierte_estado_version_y_token(): void
    {
        DB::connection()->beforeExecuting(function (string $sql) {
            if (str_starts_with($sql, 'insert into') && str_contains($sql, 'historial')) {
                throw new RuntimeException('Historial indisponible');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->admin)->patchJson(route('panel.estado', $this->cuenta), $this->datosBaja());
            $this->fail('Se esperaba un fallo de escritura del historial.');
        } catch (RuntimeException $e) {
            $this->assertSame('Historial indisponible', $e->getMessage());
        }
        $this->assertDatabaseHas('users', ['id' => $this->cuenta->id, 'activa' => true, 'version_acceso' => 0,
            'remember_token' => $this->cuenta->getRememberToken()]);
        $this->assertDatabaseCount('historial', 0);
    }

    private function navegador(array $cookies = []): void
    {
        // Cada cliente carga únicamente las cookies indicadas y su sesión persistida en BD.
        Auth::forgetGuards();
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->defaultCookies = $cookies;
        $this->withCredentials();
    }

    private function entrar(User $usuario): array
    {
        $this->navegador();
        $respuesta = $this->postJson('/login', ['email' => $usuario->email, 'password' => 'password'])->assertNoContent();
        $nombre = config('session.cookie');

        return [$nombre => $respuesta->getCookie($nombre)->getValue()];
    }

    public function test_bloquea_todas_las_sesiones_incluso_la_inactiva_hasta_la_reactivacion(): void
    {
        config(['session.driver' => 'database']);
        $primera = $this->entrar($this->cuenta);
        $segunda = $this->entrar($this->cuenta);
        $dormida = $this->entrar($this->cuenta);
        // Reproduce una sesión existente en el momento de aplicar la migración.
        session()->forget('version_acceso');
        session()->save();
        $this->assertCount(3, array_unique([reset($primera), reset($segunda), reset($dormida)]));
        foreach ([$primera, $segunda, $dormida] as $cookies) {
            $this->navegador($cookies);
            $this->get('/perfil')->assertOk()->assertSeeText($this->cuenta->email);
        }
        // El formulario no ofrece «recordarme». Comprueba también el token real del guard.
        Auth::guard()->login($this->cuenta, true);
        $nombre = Auth::guard()->getRecallerName();
        $recuerdo = [$nombre => Cookie::queued($nombre)->getValue()];
        Cookie::unqueue($nombre);
        $this->navegador($recuerdo);
        $this->get('/perfil')->assertOk()->assertSeeText($this->cuenta->email);
        $this->assertTrue(Auth::viaRemember());

        $admin = $this->entrar($this->admin);
        $url = route('panel.estado', $this->cuenta);
        $this->navegador($admin);
        $this->patchJson($url, $this->datosBaja())->assertNoContent();
        $this->navegador($primera);
        $this->get('/perfil')->assertRedirectToRoute('login');
        $this->navegador($segunda);
        $this->patchJson('/perfil/contrasena')->assertUnauthorized();
        $this->navegador($recuerdo);
        $this->getJson('/perfil')->assertUnauthorized();
        $this->navegador();
        $this->postJson('/login', ['email' => $this->cuenta->email, 'password' => 'incorrecta'])
            ->assertUnauthorized()->assertJsonPath('errors.email.0', 'El correo o la contraseña son incorrectos.');
        $this->postJson('/login', ['email' => $this->cuenta->email, 'password' => 'password'])
            ->assertUnauthorized()->assertJsonPath('errors.email.0', 'Tu cuenta está desactivada. Contacta al administrador.');

        $this->navegador($admin);
        $this->patchJson($url, ['activa' => 1, 'version_acceso' => 1, 'motivo' => 'Nuevo período'])->assertNoContent();
        foreach ([$primera, $segunda, $dormida, $recuerdo] as $cookies) {
            $this->navegador($cookies);
            $this->getJson('/perfil')->assertUnauthorized();
        }
        $nueva = $this->entrar($this->cuenta);
        $this->navegador($nueva);
        $this->get('/perfil')->assertOk()->assertSeeText($this->cuenta->email);
    }
}
