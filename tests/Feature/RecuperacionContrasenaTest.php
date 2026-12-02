<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Notifications\RecuperarContrasena;
use Database\Seeders\RbacSeeder;
use DOMDocument;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RecuperacionContrasenaTest extends TestCase
{
    private User $cuenta;

    private const CONFIRMACION = 'Si hay una cuenta habilitada asociada a ese correo, recibirás un código para restablecer tu contraseña';
    private const NUEVA = 'Mi nueva contraseña de prueba';

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararBaseAislada();
        $this->withoutVite();
        config(['mail.default' => 'array']);
        $this->cuenta = User::factory()->create(['email' => 'ana+directiva@example.test']);
    }

    private function solicitar(string $correo): TestResponse
    {
        return $this->post(route('password.email'), ['email' => $correo])
            ->assertRedirectToRoute('password.request')->assertSessionHas('estado', self::CONFIRMACION);
    }

    private function mensajes()
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages();
    }

    private function ultimoEnlace(): array
    {
        $mensaje = $this->mensajes()->last()->getOriginalMessage();
        $this->assertSame($this->cuenta->email, $mensaje->getTo()[0]->getAddress());
        $this->assertSame('Restablece tu contraseña de ASEIS', $mensaje->getSubject());
        $html = $mensaje->getHtmlBody();
        $this->assertStringContainsString('vence 60 minutos', $html);
        $this->assertStringContainsString('puedes ignorar este mensaje', $html);
        $doc = new DOMDocument;
        $doc->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $url = $doc->getElementsByTagName('a')->item(0)->getAttribute('href');
        $this->assertSame(rtrim(config('app.url'), '/').'/restablecer-contrasena', $url);
        $codigo = $doc->getElementsByTagName('strong')->item(0)->textContent;
        $this->assertMatchesRegularExpression('/^[0-9]{8}$/', $codigo);

        return ['email' => $this->cuenta->email, 'token' => $codigo];
    }

    private function claves(string $valor = self::NUEVA): array
    {
        return ['password' => $valor, 'password_confirmation' => $valor];
    }

    public function test_la_solicitud_es_equivalente_y_solo_llega_correo_para_la_cuenta_activa(): void
    {
        config(['mail.default' => 'log', 'app.url' => 'http://proyecto-aseis.localhost:8080']);
        $this->get('/login')->assertOk()->assertSeeText('Olvidé mi contraseña')->assertSee(route('password.request'));
        $this->get(route('password.request'))->assertOk()->assertSeeText('Correo electrónico')->assertSeeText('Volver al inicio de sesión');
        $this->post(route('password.email'), ['email' => 'incorrecto'])->assertSessionHasErrors('email');
        $inactiva = User::factory()->create(['activa' => false]);
        $this->solicitar('ausente@example.test');
        $this->solicitar($inactiva->email);
        $this->assertCount(0, $this->mensajes());
        $this->withHeader('Host', 'origen-distinto.test');
        $this->solicitar($this->cuenta->email);
        $this->solicitar($this->cuenta->email); // Dentro del enfriamiento del broker.
        $this->assertCount(1, $this->mensajes());
        $enlace = $this->ultimoEnlace();
        $this->assertTrue(Hash::check($enlace['token'], DB::table('password_reset_tokens')->sole()->token));
        $this->get(route('password.request'))->assertOk()->assertSeeText(self::CONFIRMACION)->assertDontSee($enlace['token']);
        $this->assertDatabaseCount('historial', 0);

        config(['mail.default' => 'failover']);
        $correo = (new RecuperarContrasena($enlace['token']))->toMail($this->cuenta);
        $this->assertSame(['smtp', 'array'], config("mail.mailers.{$correo->mailer}.mailers"));
    }

    public function test_limita_la_solicitud_y_el_uso_del_enlace_por_separado(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->solicitar("ausente$i@example.test");
        }
        $this->post(route('password.email'), ['email' => $this->cuenta->email])->assertTooManyRequests()->assertHeader('Retry-After');
        for ($i = 0; $i < 15; $i++) {
            $this->post(route('password.update'))->assertRedirectToRoute('password.request');
        }
        $this->post(route('password.open'))->assertTooManyRequests();
        $this->post(route('password.update'))->assertTooManyRequests();
        $this->travel(61)->seconds();
        $this->solicitar($this->cuenta->email);
        $this->post(route('password.update'), $this->ultimoEnlace() + $this->claves())->assertRedirectToRoute('login');
    }

    public function test_un_enlace_nuevo_sustituye_al_anterior_y_el_plazo_cuenta_desde_su_emision(): void
    {
        $this->solicitar($this->cuenta->email);
        $primero = $this->ultimoEnlace();
        $this->travel(61)->seconds();
        $this->solicitar($this->cuenta->email);
        $segundo = $this->ultimoEnlace();
        $this->post(route('password.open'), $primero)->assertRedirectToRoute('password.request');
        $this->post(route('password.update'), $primero + $this->claves())->assertRedirectToRoute('password.request');
        $this->travel(61)->minutes();
        $this->post(route('password.open'), $segundo)->assertRedirectToRoute('password.request');
        $this->post(route('password.update'), $segundo + $this->claves())->assertRedirectToRoute('password.request');
        $this->get(route('password.request'))->assertSeeText('Puedes solicitar otro');
        $this->assertTrue(Hash::check('password', $this->cuenta->fresh()->password));
    }

    public function test_la_politica_del_perfil_y_la_confirmacion_se_aplican_sin_consumir_el_enlace(): void
    {
        $this->solicitar($this->cuenta->email);
        $enlace = $this->ultimoEnlace();
        foreach ([$this->claves('corta'), $this->claves(str_repeat('á', 37)), $this->claves("prueba\0invalida"),
            $this->claves('password'), ['password' => self::NUEVA], ['password_confirmation' => 'distinta'] + $this->claves()] as $datos) {
            $this->post(route('password.update'), $enlace + $datos)->assertUnprocessable()
                ->assertViewHas('errors', fn ($errores) => $errores->has('password'))
                ->assertSeeText('Confirmar contraseña')->assertSessionMissing('_old_input.token')->assertDontSee(self::NUEVA);
        }
        $this->post(route('password.update'), $enlace + $this->claves())->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_la_desactivacion_invalida_tambien_el_formulario_abierto_y_el_enlace_anterior_a_una_reactivacion(): void
    {
        $this->seed(RbacSeeder::class);
        $admin = User::factory()->create();
        $admin->asignarRol(Role::where('codigo', Role::ADMINISTRADOR)->sole());
        $this->solicitar($this->cuenta->email);
        $enlace = $this->ultimoEnlace();
        $this->actingAs($admin)->patchJson(route('panel.estado', $this->cuenta),
            ['activa' => 0, 'version_acceso' => 0, 'motivo' => 'Fin del período'])->assertNoContent();
        Auth::forgetGuards();
        $this->solicitar($this->cuenta->email);
        $this->assertCount(1, $this->mensajes());
        $this->post(route('password.update'), $enlace + $this->claves())->assertRedirectToRoute('password.request');
        $this->assertFalse($this->cuenta->fresh()->activa);
        $this->actingAs($admin)->patchJson(route('panel.estado', $this->cuenta),
            ['activa' => 1, 'version_acceso' => 1, 'motivo' => 'Nuevo período'])->assertNoContent();
        Auth::forgetGuards();
        $this->post(route('password.open'), $enlace)->assertRedirectToRoute('password.request');
        $this->post(route('password.update'), $enlace + $this->claves())->assertRedirectToRoute('password.request');
        $this->assertTrue(Hash::check('password', $this->cuenta->fresh()->password));
    }

    public function test_limita_los_intentos_de_codigo_sin_cambiar_la_contrasena(): void
    {
        $this->solicitar($this->cuenta->email);
        $datos = $this->ultimoEnlace();
        $incorrecto = $datos['token'] === '00000000' ? '11111111' : '00000000';

        for ($i = 0; $i < 8; $i++) {
            $this->post(route('password.update'), ['token' => $incorrecto] + $datos + $this->claves())
                ->assertRedirectToRoute('password.request');
        }

        $this->post(route('password.update'), $datos + $this->claves())
            ->assertRedirectToRoute('password.request');
        $this->assertTrue(Hash::check('password', $this->cuenta->fresh()->password));
    }

    public function test_conserva_los_enlaces_emitidos_anteriormente(): void
    {
        $token = \Illuminate\Support\Facades\Password::createToken($this->cuenta);
        $enlace = ['email' => $this->cuenta->email, 'token' => $token];

        $this->post(route('password.open'), $enlace)->assertOk();
        $this->post(route('password.update'), $enlace + $this->claves())->assertRedirectToRoute('login');
    }

    private function navegador(array $cookies = []): void
    {
        Auth::forgetGuards();
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->app['redirect']->setSession($this->app['session.store']);
        $this->defaultCookies = $cookies;
        $this->withCredentials();
    }

    public function test_el_cambio_es_de_un_solo_uso_revoca_sesiones_y_conserva_la_misma_cuenta(): void
    {
        config(['session.driver' => 'database']);
        $this->seed(RbacSeeder::class);
        $rol = Role::where('codigo', 'encargado_registro')->sole();
        $this->cuenta->asignarRol($rol);
        $autoria = ['actor_id' => $this->cuenta->id, 'actor_nombre' => $this->cuenta->name, 'entidad' => 'users',
            'registro_id' => $this->cuenta->id, 'referencia' => $this->cuenta->name, 'fecha' => now(),
            'campo' => 'Rol de prueba', 'anterior' => 'Sin asignar', 'nuevo' => 'Asignado'];
        DB::table('historial')->insert($autoria);
        $sesiones = [];
        $correo = ['email' => $this->cuenta->email];
        $nombre = config('session.cookie');
        for ($i = 0; $i < 2; $i++) {
            $this->navegador();
            $login = $this->postJson('/login', $correo + ['password' => 'password'])->assertNoContent();
            $sesiones[] = [$nombre => $login->getCookie($nombre)->getValue()];
        }
        $this->assertNotSame($sesiones[0], $sesiones[1]);
        $this->navegador();
        Auth::guard()->login($this->cuenta, true);
        $nombreRecuerdo = Auth::guard()->getRecallerName();
        $recuerdo = [$nombreRecuerdo => Cookie::queued($nombreRecuerdo)->getValue()];
        Cookie::unqueue($nombreRecuerdo);
        foreach ([...$sesiones, $recuerdo] as $cookies) {
            $this->navegador($cookies);
            $this->get('/perfil')->assertOk();
        }
        $this->navegador();
        $solicitud = $this->solicitar($this->cuenta->email);
        $invitado = [$nombre => $solicitud->getCookie($nombre)->getValue()];
        $enlace = $this->ultimoEnlace();
        $this->navegador($invitado);
        $this->get(route('password.reset'))->assertOk()->assertSee('comprobar-enlace');
        $this->navegador($invitado);
        $this->get(route('password.reset'))->assertOk()->assertSeeText('Código de recuperación')
            ->assertSeeText('Nueva contraseña')->assertSeeText('Confirmar contraseña');
        $this->navegador($invitado);
        $exito = $this->post(route('password.update'), $enlace + $this->claves())->assertRedirectToRoute('login');
        $this->navegador([$nombre => $exito->getCookie($nombre)->getValue()]);
        $this->get('/login')->assertOk()->assertSeeText('Contraseña restablecida.');
        $this->assertGuest();
        $this->post(route('password.open'), $enlace)->assertRedirectToRoute('password.request');
        $this->post(route('password.update'), $enlace + $this->claves('Otro intento de cambio'))->assertRedirectToRoute('password.request');
        $this->assertDatabaseCount('password_reset_tokens', 0);
        foreach ([...$sesiones, $recuerdo] as $cookies) {
            $this->navegador($cookies);
            $this->getJson('/perfil')->assertUnauthorized();
        }
        $this->navegador();
        $this->postJson('/login', $correo + ['password' => 'password'])->assertUnauthorized();
        $this->postJson('/login', $correo + ['password' => self::NUEVA])->assertNoContent();
        $this->assertAuthenticatedAs($this->cuenta);
        $this->assertTrue(Auth::user()->can('cotizaciones.editar'));
        $this->assertDatabaseHas('role_user', ['user_id' => $this->cuenta->id, 'role_id' => $rol->id]);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('historial', $autoria);
        $this->assertDatabaseCount('historial', 1);
    }
}
