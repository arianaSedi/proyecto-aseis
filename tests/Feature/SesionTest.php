<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SesionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararBaseAislada();
        $this->withoutVite();
    }

    private function usarCookieDe(TestResponse $respuesta): string
    {
        $nombre = config('session.cookie');
        $id = $respuesta->getCookie($nombre)->getValue();
        $this->withCookie($nombre, $id);
        Auth::forgetGuards();

        return $id;
    }

    private function enviarFormulario(TestResponse $pagina, string $ruta, array $valores = []): TestResponse
    {
        $documento = new DOMDocument;
        $documento->loadHTML($pagina->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($documento);
        $formulario = $xpath->query('//form[@action="'.route($ruta).'"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $formulario);
        $this->assertSame('post', strtolower($formulario->getAttribute('method')));

        $campos = [];
        foreach ($xpath->query('.//input[@name]', $formulario) as $campo) {
            $nombre = $campo->getAttribute('name');
            $campos[$nombre] = $valores[$nombre] ?? $campo->getAttribute('value');
        }
        $this->assertNotEmpty($campos['_token']);
        $this->usarCookieDe($pagina);

        return $this->post($formulario->getAttribute('action'), $campos);
    }

    public function test_formulario_con_csrf_regresa_al_destino_y_el_cierre_invalida_la_sesion(): void
    {
        $this->seed(RbacSeeder::class);
        $usuario = User::factory()->create(['password' => 'Una clave de prueba']);
        $usuario->asignarRol(Role::where('codigo', 'evaluador_economico')->firstOrFail());
        $this->app->instance('env', 'local'); // Ejecuta el middleware CSRF real.

        $destino = route('economia.matematica', ['periodos' => 3]);
        $redireccion = $this->get($destino)->assertRedirectToRoute('login');
        $idInvitado = $this->usarCookieDe($redireccion);
        $login = $this->get(route('login'))->assertOk()->assertSee('type="password"', false);
        $this->post('/login', ['email' => $usuario->email, 'password' => 'Una clave de prueba'])->assertStatus(419);

        $fallo = $this->enviarFormulario($login, 'login.store', ['email' => $usuario->email, 'password' => 'Incorrecta'])
            ->assertRedirectToRoute('login')->assertSessionHasErrors('email')
            ->assertSessionHasInput('email', $usuario->email)->assertSessionMissing('_old_input.password');
        $this->assertGuest();
        $this->usarCookieDe($fallo);
        $login = $this->get(route('login'))->assertSee('El correo o la contraseña son incorrectos.');
        $correo = DB::getDriverName() === 'pgsql' ? strtoupper($usuario->email) : $usuario->email;
        $ingreso = $this->enviarFormulario($login, 'login.store', ['email' => $correo, 'password' => 'Una clave de prueba'])
            ->assertRedirect($destino);
        $idAutenticado = $this->usarCookieDe($ingreso);
        $this->assertNotSame($idInvitado, $idAutenticado);
        $pagina = $this->get($destino)->assertOk()->assertSee('Cerrar sesión');
        $this->assertAuthenticatedAs($usuario);

        $this->get('/logout')->assertMethodNotAllowed();
        $this->post('/logout')->assertStatus(419);
        $this->assertAuthenticatedAs($usuario);
        $tokenAnterior = session()->token();
        $salida = $this->enviarFormulario($pagina, 'logout')->assertRedirectToRoute('inicio');
        $this->assertNotSame($idAutenticado, $this->usarCookieDe($salida));
        $this->assertNotSame($tokenAnterior, session()->token());
        $this->assertSame('', session()->getHandler()->read($idAutenticado));
        $this->get($destino)->assertRedirectToRoute('login');
        $this->assertGuest();
        $this->getJson($destino)->assertUnauthorized();
        $this->get('/')->assertOk()->assertSee('Iniciar sesión');
    }

    public function test_el_destino_solicitado_vuelve_a_comprobar_los_permisos(): void
    {
        $usuario = User::factory()->create(['password' => 'Clave de prueba']);
        $destino = route('alternativas.index');
        $this->usarCookieDe($this->get($destino)->assertRedirectToRoute('login'));
        $respuesta = $this->enviarFormulario($this->get('/login'), 'login.store', [
            'email' => $usuario->email, 'password' => 'Clave de prueba',
        ])->assertRedirect($destino);
        $this->usarCookieDe($respuesta);
        $this->get($destino)->assertForbidden();
        $this->getJson($destino)->assertForbidden();
        $this->get('/login')->assertRedirectToRoute('inicio');
    }

    public function test_perfil_muestra_solo_los_datos_y_roles_de_la_cuenta_activa(): void
    {
        $this->seed(RbacSeeder::class);
        $cuenta = User::factory()->create(['name' => 'Ana Rivera', 'email' => 'ana.perfil@example.test']);
        $cuenta->asignarRol(Role::where('codigo', 'evaluador_economico')->sole());
        $otra = User::factory()->create(['name' => 'Otra cuenta', 'email' => 'otra.perfil@example.test']);

        $this->get(route('perfil.mostrar'))->assertRedirectToRoute('login');
        $this->patchJson(route('perfil.contrasena'))->assertUnauthorized();
        $this->actingAs($cuenta)->get('/')->assertSee(route('perfil.mostrar'));
        $pagina = $this->get(route('perfil.mostrar', ['usuario' => $otra->id]))->assertOk()
            ->assertSee('Ana Rivera')->assertSee($cuenta->email)->assertSee('Evaluador económico')
            ->assertDontSee($otra->email)->assertDontSee('Otra cuenta')
            ->assertSeeInOrder(['Mis datos', route('logout'), 'Cambiar contraseña']);
        $this->assertStringContainsString('no-store', $pagina->headers->get('Cache-Control'));
        $this->actingAs($otra)->get(route('perfil.mostrar'))->assertOk()->assertSee('Sin roles asignados');
    }

    public function test_perfil_cambia_contrasena_con_csrf_y_reemplaza_la_sesion(): void
    {
        $anterior = 'Clave anterior de prueba';
        $nueva = 'Clave nueva de prueba';
        $cuenta = User::factory()->create(['password' => $anterior]);
        $this->app->instance('env', 'local');
        $perfil = route('perfil.mostrar');
        $this->usarCookieDe($this->get($perfil)->assertRedirectToRoute('login'));
        $login = $this->enviarFormulario($this->get('/login'), 'login.store', [
            'email' => $cuenta->email, 'password' => $anterior,
        ])->assertRedirect($perfil);
        $idAnterior = $this->usarCookieDe($login);
        $pagina = $this->get($perfil)->assertOk();
        $datos = ['current_password' => $anterior, 'password' => $nueva, 'password_confirmation' => $nueva];
        $this->patch(route('perfil.contrasena'), $datos)->assertStatus(419);

        $rechazo = $this->from($perfil)->enviarFormulario($pagina, 'perfil.contrasena', ['current_password' => 'Incorrecta'] + $datos)
            ->assertRedirect($perfil)->assertSessionHasErrors('current_password')
            ->assertSessionMissing('_old_input.current_password')->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');
        $this->assertTrue(Hash::check($anterior, $cuenta->fresh()->password));
        $this->usarCookieDe($rechazo);
        $larga = str_repeat('á', 37);
        $rechazo = $this->from($perfil)->enviarFormulario($this->get($perfil), 'perfil.contrasena', [
            'password' => $larga, 'password_confirmation' => $larga,
        ] + $datos)->assertSessionHasErrors('password');
        $this->usarCookieDe($rechazo);

        $actualizacion = $this->enviarFormulario($this->get($perfil), 'perfil.contrasena', $datos)
            ->assertRedirect($perfil)->assertSessionHasNoErrors();
        $this->assertNotSame($idAnterior, $this->usarCookieDe($actualizacion));
        $this->assertSame('', session()->getHandler()->read($idAnterior));
        $pagina = $this->get($perfil)->assertOk()->assertSee('Contraseña actualizada.');
        $this->assertAuthenticatedAs($cuenta);

        $salida = $this->enviarFormulario($pagina, 'logout')->assertRedirectToRoute('inicio');
        $this->usarCookieDe($salida);
        $fallo = $this->enviarFormulario($this->get('/login'), 'login.store', [
            'email' => $cuenta->email, 'password' => $anterior,
        ])->assertSessionHasErrors('email');
        $this->usarCookieDe($fallo);
        $this->enviarFormulario($this->get('/login'), 'login.store', [
            'email' => $cuenta->email, 'password' => $nueva,
        ])->assertRedirectToRoute('inicio');
        $this->assertAuthenticatedAs($cuenta);
    }

    public function test_acceso_directo_lleva_a_la_portada_y_no_hay_registro_publico(): void
    {
        $usuario = User::factory()->create(['password' => 'Clave de prueba']);
        $this->get('/')->assertOk()->assertSee(route('login'));
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->enviarFormulario($this->get('/login'), 'login.store', [
            'email' => $usuario->email, 'password' => 'Clave de prueba',
        ])->assertRedirectToRoute('inicio');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_valida_campos_y_da_el_mismo_error_para_credenciales_incorrectas(): void
    {
        $usuario = User::factory()->create();
        $this->from('/login')->post('/login', ['email' => 'sin-arroba'])
            ->assertRedirectToRoute('login')->assertSessionHasErrors(['email', 'password']);
        $this->postJson('/login', [])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
        $error = $this->postJson('/login', ['email' => $usuario->email, 'password' => 'Incorrecta'])->assertUnauthorized();
        $this->postJson('/login', ['email' => 'ausente@example.test', 'password' => 'Incorrecta'])
            ->assertUnauthorized()->assertExactJson($error->json());
        $this->assertGuest();
    }

    public function test_tras_cinco_fallos_se_limita_el_correo_y_la_ip_durante_un_minuto(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@example.test', 'password' => 'Clave de prueba']);
        $credenciales = ['email' => $usuario->email, 'password' => 'Clave de prueba'];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', ['email' => 'ANA@example.test', 'password' => 'Incorrecta'])->assertUnauthorized();
        }
        $this->postJson('/login', $credenciales)->assertTooManyRequests()->assertHeader('Retry-After');
        $this->post('/login', $credenciales)->assertTooManyRequests()->assertSee('Demasiados intentos');
        $this->assertGuest();
        $this->postJson('/login', ['email' => 'otra@example.test', 'password' => 'Incorrecta'])->assertUnauthorized();
        $this->travel(61)->seconds();
        $this->postJson('/login', $credenciales)->assertNoContent();
        $this->assertAuthenticatedAs($usuario);
    }
}
