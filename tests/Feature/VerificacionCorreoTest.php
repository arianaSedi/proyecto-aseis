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

    public function test_envia_confirmacion_al_crear_la_cuenta_y_exige_que_la_confirme_su_titular(): void
    {
        $this->seed(RbacSeeder::class);
        $administrador = User::factory()->create();
        $administrador->asignarRol(Role::where('codigo', Role::ADMINISTRADOR)->sole());

        $this->actingAs($administrador)->post(route('panel.guardar'), [
            'name' => 'Cuenta de prueba',
            'email' => 'nueva@example.test',
            'password' => 'Contraseña de prueba',
            'password_confirmation' => 'Contraseña de prueba',
        ])->assertRedirect();

        $usuario = User::where('email', 'nueva@example.test')->sole();
        $correo = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame($usuario->email, $correo->getTo()[0]->getAddress());
        $this->assertSame('Confirma tu correo de ASEIS', $correo->getSubject());
        $vista = new \DOMDocument;
        $vista->loadHTML($correo->getHtmlBody(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $enlace = (new \DOMXPath($vista))->query('//a[normalize-space(.)="Confirmar correo"]')->item(0)->getAttribute('href');
        $this->assertStringStartsWith('http://localhost:8084/verificar-correo/', $enlace);
        $this->assertFalse($usuario->hasVerifiedEmail());

        $this->get($enlace)->assertForbidden();
        $this->assertFalse($usuario->fresh()->hasVerifiedEmail());
        $this->actingAs($usuario)->get($enlace.'&modificado=1')->assertForbidden();
        $this->get($enlace)->assertRedirectToRoute('perfil.mostrar');
        $this->assertTrue($usuario->fresh()->hasVerifiedEmail());

        $this->actingAs($usuario->fresh())->post(route('verification.send'))->assertRedirectToRoute('perfil.mostrar');
        $this->assertCount(1, Mail::mailer('array')->getSymfonyTransport()->messages());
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
