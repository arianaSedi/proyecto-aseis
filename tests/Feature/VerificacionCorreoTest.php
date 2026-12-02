<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class VerificacionCorreoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararBaseAislada();
        $this->withoutVite();
        config(['mail.default' => 'array', 'app.url' => 'http://localhost:8084']);
    }

    private function iniciarAlta(): array
    {
        $this->seed(RbacSeeder::class);
        $administrador = User::factory()->create();
        $administrador->asignarRol(Role::where('codigo', Role::ADMINISTRADOR)->sole());
        $this->actingAs($administrador)->from(route('panel.crear'));

        return [
            'name' => 'Cuenta de prueba',
            'email' => 'nueva@example.test',
            'password' => 'Contraseña de prueba',
            'password_confirmation' => 'Contraseña de prueba',
        ];
    }

    private function solicitarCodigo(string $email): string
    {
        $this->post(route('panel.enviar-codigo'), compact('email'))->assertRedirectToRoute('panel.crear')
            ->assertSessionHasNoErrors();
        $correo = Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame($email, $correo->getTo()[0]->getAddress());
        $this->assertSame('Código de verificación de ASEIS', $correo->getSubject());
        $this->assertSame(1, preg_match('/[0-9]{8}/', $correo->getTextBody(), $coincidencias));

        return $coincidencias[0];
    }

    public function test_cuenta_del_panel_exige_el_codigo_correcto_para_el_correo_y_lo_consume(): void
    {
        $datos = $this->iniciarAlta();
        $this->post(route('panel.guardar'), $datos)->assertSessionHasErrors('codigo_verificacion');
        $this->assertDatabaseMissing('users', ['email' => $datos['email']]);

        $this->post(route('panel.enviar-codigo'), ['email' => auth()->user()->email])->assertSessionHasErrors('email');
        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
        $codigo = $this->solicitarCodigo($datos['email']);
        $this->assertDatabaseMissing('users', ['email' => $datos['email']]);

        $incorrecto = $codigo === '00000000' ? '11111111' : '00000000';
        $this->post(route('panel.guardar'), $datos + ['codigo_verificacion' => $incorrecto])
            ->assertSessionHasErrors('codigo_verificacion')->assertSessionMissing('_old_input.codigo_verificacion');
        $this->post(route('panel.guardar'), ['email' => 'otro@example.test', 'codigo_verificacion' => $codigo] + $datos)
            ->assertSessionHasErrors('codigo_verificacion');
        $this->assertDatabaseCount('users', 1);

        $this->post(route('panel.guardar'), $datos + ['codigo_verificacion' => $codigo])
            ->assertSessionHasNoErrors()->assertSessionMissing('verificacion_alta');
        $usuario = User::where('email', $datos['email'])->sole();
        $this->assertTrue($usuario->hasVerifiedEmail());
        $this->assertCount(1, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_alta_rechaza_espacios_en_el_codigo_y_contrasenas_incompatibles_con_bcrypt(): void
    {
        $datos = $this->iniciarAlta();
        $codigo = $this->solicitarCodigo($datos['email']);
        $this->post(route('panel.guardar'), $datos + ['codigo_verificacion' => " $codigo "])
            ->assertSessionHasErrors('codigo_verificacion');

        foreach ([
            str_repeat('á', 36).'a' => 'Usa una contraseña de hasta 72 bytes.',
            "Clave\0temporal" => 'La contraseña contiene un carácter inválido.',
        ] as $clave => $mensaje) {
            $this->post(route('panel.guardar'), [
                'codigo_verificacion' => $codigo, 'password' => $clave, 'password_confirmation' => $clave,
            ] + $datos)->assertSessionHasErrors(['password' => $mensaje]);
        }

        $this->assertDatabaseMissing('users', ['email' => $datos['email']]);
        $claveValida = str_repeat('á', 36);
        $this->post(route('panel.guardar'), [
            'codigo_verificacion' => $codigo, 'password' => $claveValida, 'password_confirmation' => $claveValida,
        ] + $datos)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => $datos['email']]);
    }

    public function test_cancelar_el_alta_invalida_el_codigo_pendiente(): void
    {
        $datos = $this->iniciarAlta();
        $this->get(route('panel.crear'))->assertOk()->assertSeeText('Cancelar');
        $codigo = $this->solicitarCodigo($datos['email']);
        $this->get(route('panel.crear'))->assertOk()->assertSeeText('Cancelar');

        $this->post(route('panel.cancelar-alta'))->assertRedirectToRoute('panel.usuarios')
            ->assertSessionMissing('verificacion_alta');
        $this->post(route('panel.guardar'), $datos + ['codigo_verificacion' => $codigo])
            ->assertSessionHasErrors('codigo_verificacion');
        $this->assertDatabaseMissing('users', ['email' => $datos['email']]);
    }

    public function test_codigo_de_alta_vence_y_limita_los_intentos(): void
    {
        $datos = $this->iniciarAlta();
        $codigo = $this->solicitarCodigo($datos['email']);
        $this->travel(10)->minutes();
        $this->post(route('panel.guardar'), $datos + ['codigo_verificacion' => $codigo])
            ->assertSessionHasErrors('codigo_verificacion');

        $codigo = $this->solicitarCodigo($datos['email']);
        $incorrecto = $codigo === '00000000' ? '11111111' : '00000000';
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('panel.guardar'), $datos + ['codigo_verificacion' => $incorrecto])
                ->assertSessionHasErrors('codigo_verificacion');
        }
        $this->post(route('panel.guardar'), $datos + ['codigo_verificacion' => $codigo])
            ->assertSessionHasErrors('codigo_verificacion');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_puede_reenviar_y_un_enlace_vencido_no_verifica_la_cuenta(): void
    {
        $usuario = User::factory()->unverified()->create();
        $enlace = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
            'id' => $usuario->id,
            'hash' => sha1($usuario->email),
        ], absolute: false);

        $this->actingAs($usuario)->get($enlace)->assertForbidden();
        $this->assertFalse($usuario->fresh()->hasVerifiedEmail());
        $this->post(route('verification.send'))->assertRedirectToRoute('perfil.mostrar');
        $this->assertCount(1, Mail::mailer('array')->getSymfonyTransport()->messages());
    }
}
