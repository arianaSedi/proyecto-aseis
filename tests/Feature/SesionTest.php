<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Auth;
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
        $ingreso = $this->enviarFormulario($login, 'login.store', ['email' => $usuario->email, 'password' => 'Una clave de prueba'])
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
