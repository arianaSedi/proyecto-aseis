<?php

namespace Tests\Feature;

use App\Models\Alternativa;
use App\Models\Cotizacion;
use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\BloqueASeeder;
use Database\Seeders\RbacSeeder;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class InterfazPermisosTest extends TestCase
{
    private Alternativa $alternativa;
    private Cotizacion $oferta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararBaseAislada();
        $this->seed([RbacSeeder::class, BloqueASeeder::class]);
        $this->withoutVite();
        $this->alternativa = Alternativa::where('codigo', 'A')->sole();
        $this->oferta = $this->alternativa->cotizaciones()->where('codigo', 'A1')->sole();
        Storage::fake('local')->put('evidencias/cotizaciones/prueba.pdf', '%PDF-1.4 prueba');
        $this->oferta->update(['archivo' => 'evidencias/cotizaciones/prueba.pdf']);
    }

    private function cuenta(string ...$roles): User
    {
        $usuario = User::factory()->create(['password' => 'Clave para la prueba']);
        foreach ($roles as $rol) {
            $usuario->asignarRol(Role::where('codigo', $rol)->sole());
        }

        return $usuario;
    }

    private function permiso(string $codigo): Permiso
    {
        return Permiso::where('codigo', $codigo)->sole();
    }

    private function dom(TestResponse $pagina): DOMXPath
    {
        $doc = new DOMDocument;
        $doc->loadHTML('<?xml encoding="utf-8" ?>'.$pagina->assertOk()->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($doc);
    }

    // Lee del HTML la acción, el método simulado, el CSRF y los valores precargados.
    private function formulario(TestResponse $pagina, string $accion): array
    {
        $xpath = $this->dom($pagina);
        $form = $xpath->query('//form[@action="'.$accion.'"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $form, $accion);
        $this->assertSame('post', strtolower($form->getAttribute('method')));
        $campos = [];
        foreach ($xpath->query('.//input[@name and @type!="file"] | .//textarea[@name] | .//select[@name]', $form) as $campo) {
            $campos[$campo->getAttribute('name')] = match ($campo->tagName) {
                'select' => ($xpath->query('.//option[@selected]', $campo)->item(0) ?? $xpath->query('.//option', $campo)->item(0))->getAttribute('value'),
                'textarea' => $campo->textContent,
                default => $campo->getAttribute('value'),
            };
        }
        $this->assertNotEmpty($campos['_token']);

        return [$form->getAttribute('action'), $campos];
    }

    private function enviar(array $formulario, array $cambios = []): TestResponse
    {
        [$accion, $campos] = $formulario;

        return $this->post($accion, array_replace($campos, $cambios));
    }

    private function seleccionarSesion(string $id): void
    {
        Auth::forgetGuards();
        session()->flush();
        $this->withCookie(config('session.cookie'), $id);
    }

    private function iniciarSesion(User $usuario): string
    {
        $this->seleccionarSesion(str()->random(40));
        $form = $this->formulario($this->get('/login'), route('login.store'));
        $respuesta = $this->enviar($form, ['email' => $usuario->email, 'password' => 'Clave para la prueba'])
            ->assertRedirectToRoute('inicio');
        $id = $respuesta->getCookie(config('session.cookie'))->getValue();
        $this->seleccionarSesion($id);

        return $id;
    }

    public function test_portada_publica_y_cuenta_sin_roles(): void
    {
        $this->get('/')->assertOk()->assertSee(route('login'))->assertDontSee('Cerrar sesión')
            ->assertDontSee('ACOSA')->assertDontSee('395.00')->assertDontSee('1,472.22')->assertDontSee('Colormaker')
            ->assertDontSee('330 camisas')->assertDontSee('Ingeniería económica</p>', false)
            ->assertDontSee(route('alternativas.index'))->assertDontSee(route('panel.inicio'))->assertDontSee('href="#"', false);
        $this->get(route('cotizaciones.edit', $this->oferta))->assertRedirectToRoute('login');
        $this->getJson(route('cotizaciones.edit', $this->oferta))->assertUnauthorized();

        $usuario = $this->cuenta();
        $id = $this->iniciarSesion($usuario);
        $inicio = $this->get('/')->assertSee($usuario->name)->assertSee('aún no tiene módulos disponibles')
            ->assertDontSee('ACOSA')->assertDontSee(route('economia.matematica'))->assertDontSee(route('alternativas.index'));
        $this->get(route('alternativas.index'))->assertForbidden();
        $this->get($this->oferta->archivo_url)->assertForbidden();
        $this->get(route('panel.inicio'))->assertForbidden();
        $this->enviar($this->formulario($inicio, route('logout')))->assertRedirectToRoute('inicio');
        $this->seleccionarSesion($id);
        $this->get(route('alternativas.index'))->assertRedirectToRoute('login');
    }

    public function test_registro_usa_los_formularios_y_conserva_la_evidencia(): void
    {
        $this->actingAs($this->cuenta('encargado_registro'));
        $lista = $this->get(route('alternativas.index'))->assertOk()->assertSee(route('alternativas.create'))
            ->assertSee(route('alternativas.edit', $this->alternativa))->assertDontSee('>Eliminar<', false);
        $this->assertCount(1, $this->dom($lista)->query('//a[@href="'.route('alternativas.show', $this->alternativa).'"]'));
        $detalle = $this->get(route('alternativas.show', $this->alternativa))->assertOk()->assertSee(route('cotizaciones.edit', $this->oferta))
            ->assertSee($this->oferta->archivo_url)->assertDontSee('>Eliminar<', false)->assertDontSee(route('panel.inicio'));
        $this->get($this->oferta->archivo_url)->assertOk();
        $this->get(route('panel.inicio'))->assertForbidden();
        $this->get(route('economia.evaluacion'))->assertForbidden();

        $alta = $this->formulario($this->get(route('alternativas.create')), route('alternativas.store'));
        $this->enviar($alta, ['codigo' => 'QA', 'nombre' => 'Equipo de prueba', 'costos_anuales' => 20, 'ingresos_anuales' => 200])
            ->assertRedirectToRoute('alternativas.index');
        $nueva = Alternativa::where('codigo', 'QA')->sole();
        $editar = $this->formulario($this->get(route('alternativas.edit', $nueva)), route('alternativas.update', $nueva));
        $this->enviar($editar, ['nombre' => 'Equipo actualizado'])->assertRedirectToRoute('alternativas.show', $nueva);
        $this->assertSame('Equipo actualizado', $nueva->fresh()->nombre);

        $crear = $this->formulario($detalle, route('alternativas.cotizaciones.store', $this->alternativa));
        $this->enviar($crear, ['codigo' => 'QA1', 'proveedor' => 'Taller', 'descripcion' => 'Máquina', 'monto' => '100'])
            ->assertRedirectToRoute('alternativas.show', $this->alternativa);
        $this->assertDatabaseHas('cotizaciones', ['codigo' => 'QA1', 'alternativa_id' => $this->alternativa->id]);

        $url = route('cotizaciones.edit', $this->oferta);
        $form = $this->formulario($this->get($url), route('cotizaciones.update', $this->oferta));
        $this->assertSame('PUT', $form[1]['_method']);
        $this->assertSame('captura', $form[1]['tipo_fuente']);
        $this->assertSame('2026-11-23', $form[1]['fecha']);
        $this->from($url)->enviar($form, ['monto' => '0'])->assertSessionHasErrors('monto')->assertRedirect($url);
        $this->assertEquals(450, $this->oferta->fresh()->monto);
        $this->enviar($form, ['monto' => '430.50'])->assertRedirectToRoute('alternativas.show', $this->alternativa);
        $this->assertDatabaseHas('cotizaciones', ['id' => $this->oferta->id, 'monto' => '430.50', 'archivo' => $this->oferta->archivo]);
        Storage::disk('local')->assertExists($this->oferta->archivo);

        $this->delete(route('cotizaciones.destroy', $this->oferta))->assertForbidden();
        $this->delete(route('alternativas.destroy', $this->alternativa))->assertForbidden();
        $this->assertModelExists($this->oferta);
        $this->assertModelExists($this->alternativa);
    }

    public function test_evaluador_consulta_y_calcula_sin_formularios_de_escritura(): void
    {
        $this->actingAs($this->cuenta('evaluador_economico'));
        $inicio = $this->get('/')->assertOk()->assertSee('ACOSA')->assertDontSee(route('panel.inicio'));
        foreach (['evaluacion', 'depreciacion', 'impuestos', 'reemplazo'] as $modulo) {
            $url = route('economia.'.$modulo);
            $inicio->assertSee($url);
            $this->get($url, ['Accept' => 'text/html'])->assertOk();
            if (in_array($modulo, ['impuestos', 'reemplazo'])) {
                $this->getJson($url)->assertOk()->assertJsonStructure(['seleccionada', 'tabla']);
            }
        }
        $form = $this->formulario($this->get(route('economia.matematica')), route('economia.matematica.calcular'));
        $this->enviar($form, ['operacion' => 'simple', 'capital' => 100, 'tasa' => 12, 'periodos' => 2])
            ->assertOk()->assertSee('24.00');
        $this->get(route('alternativas.index'))->assertOk()->assertDontSee(route('alternativas.create'))
            ->assertDontSee(route('alternativas.edit', $this->alternativa))->assertDontSee('>Eliminar<', false);
        $this->get(route('alternativas.show', $this->alternativa))->assertOk()->assertSee($this->oferta->archivo_url)
            ->assertDontSee('Agregar cotización')->assertDontSee(route('cotizaciones.edit', $this->oferta))->assertDontSee('>Eliminar<', false);
        $this->get($this->oferta->archivo_url)->assertOk();
        $this->get(route('alternativas.create'))->assertForbidden();
        $this->get(route('alternativas.edit', $this->alternativa))->assertForbidden();
        $this->get(route('cotizaciones.edit', $this->oferta))->assertForbidden();
        $this->post(route('alternativas.store'), ['codigo' => 'NO'])->assertForbidden();
        $this->patch(route('alternativas.update', $this->alternativa), ['nombre' => 'Alterado'])->assertForbidden();
        $this->delete(route('alternativas.destroy', $this->alternativa))->assertForbidden();
        $this->post(route('alternativas.cotizaciones.store', $this->alternativa), ['codigo' => 'NO'])->assertForbidden();
        $this->patch(route('cotizaciones.update', $this->oferta), ['monto' => 1])->assertForbidden();
        $this->delete(route('cotizaciones.destroy', $this->oferta))->assertForbidden();
        $this->assertSame($this->alternativa->getRawOriginal(), $this->alternativa->fresh()->getRawOriginal());
        $this->assertSame($this->oferta->getRawOriginal(), $this->oferta->fresh()->getRawOriginal());
        $this->assertDatabaseMissing('alternativas', ['codigo' => 'NO']);
        $this->assertDatabaseMissing('cotizaciones', ['codigo' => 'NO']);
    }

    public function test_admin_puede_abrir_el_panel_calcular_y_eliminar_una_cotizacion(): void
    {
        $this->actingAs($this->cuenta(Role::ADMINISTRADOR));
        $this->get('/')->assertSee(route('panel.inicio'))->assertSee(route('economia.evaluacion'));
        $this->get(route('panel.inicio'))->assertRedirectToRoute('panel.usuarios');
        $this->get(route('panel.usuarios'))->assertOk()->assertSee(route('panel.crear'));
        $this->get(route('economia.evaluacion'))->assertOk()->assertSee('VPN');
        $detalle = $this->get(route('alternativas.show', $this->alternativa))->assertSee(route('cotizaciones.edit', $this->oferta))
            ->assertSee('Agregar cotización');
        $this->enviar($this->formulario($detalle, route('cotizaciones.destroy', $this->oferta)))
            ->assertRedirectToRoute('alternativas.show', $this->alternativa);
        $this->assertModelMissing($this->oferta);
        Storage::disk('local')->assertMissing($this->oferta->archivo);
    }

    public function test_doble_rol_muestra_una_opcion_por_modulo_y_conserva_la_lectura_compartida(): void
    {
        $usuario = $this->cuenta('encargado_registro', 'evaluador_economico');
        $this->actingAs($usuario);
        $inicio = $this->get('/');
        foreach (['alternativas.index', 'economia.matematica'] as $ruta) {
            $this->assertCount(1, $this->dom($inicio)->query('//nav//a[@href="'.route($ruta).'"]'));
        }
        $this->get(route('alternativas.show', $this->alternativa))->assertSee(route('cotizaciones.edit', $this->oferta));
        $this->get(route('cotizaciones.edit', $this->oferta))->assertOk();
        $usuario->roles()->detach(Role::where('codigo', 'encargado_registro')->sole());
        $this->get(route('alternativas.show', $this->alternativa))->assertOk()->assertSee($this->oferta->proveedor)
            ->assertDontSee(route('cotizaciones.edit', $this->oferta))->assertDontSee('Agregar cotización');
        $this->get(route('cotizaciones.edit', $this->oferta))->assertForbidden();
        $this->get(route('economia.matematica'))->assertOk()->assertSee(route('economia.matematica.calcular'));
    }

    public function test_permisos_parciales_para_lectura_borrado_en_cascada_y_matematica(): void
    {
        $rol = Role::create(['codigo' => 'parcial', 'nombre' => 'Parcial']);
        foreach (['alternativas.ver', 'alternativas.eliminar', 'matematica.ver', 'evaluacion.ver'] as $codigo) {
            $rol->asignarPermiso($this->permiso($codigo));
        }
        $this->actingAs($this->cuenta('parcial'));
        $this->get('/')->assertOk()->assertDontSee('ACOSA')->assertDontSee(route('alternativas.index'))->assertSee(route('economia.matematica'));
        $this->get(route('alternativas.show', $this->alternativa))->assertForbidden();
        $this->get($this->oferta->archivo_url)->assertForbidden();
        $calculo = ['operacion' => 'simple', 'capital' => 100, 'tasa' => 5, 'periodos' => 3];
        $this->get(route('economia.matematica'))->assertOk()->assertSee('Interés simple')->assertDontSee(route('economia.matematica.calcular'));
        $this->post(route('economia.matematica.calcular'), $calculo)->assertForbidden();
        $rol->asignarPermiso($this->permiso('matematica.calcular'));
        $form = $this->formulario($this->get(route('economia.matematica')), route('economia.matematica.calcular'));
        $this->enviar($form, $calculo)->assertOk()->assertSee('15.00');

        $rol->asignarPermiso($this->permiso('cotizaciones.ver'));
        $this->get('/')->assertSee('ACOSA')->assertSee(route('alternativas.index'))->assertDontSee(route('economia.evaluacion'));
        $this->get(route('economia.evaluacion'))->assertForbidden();
        $rol->asignarPermiso($this->permiso('evaluacion.calcular'));
        $this->get('/')->assertSee(route('economia.evaluacion'));
        $this->get(route('economia.evaluacion'))->assertOk();
        $url = route('alternativas.destroy', $this->alternativa);
        $this->get(route('alternativas.index'))->assertOk()->assertDontSee('action="'.$url.'"', false);
        $this->delete($url)->assertForbidden();
        $this->assertModelExists($this->alternativa);
        $this->assertSame(2, $this->alternativa->cotizaciones()->count());
        $rol->asignarPermiso($this->permiso('cotizaciones.eliminar'));
        $this->enviar($this->formulario($this->get(route('alternativas.index')), $url))->assertRedirectToRoute('alternativas.index');
        $this->assertModelMissing($this->alternativa);
        $this->assertDatabaseMissing('cotizaciones', ['alternativa_id' => $this->alternativa->id]);
        Storage::disk('local')->assertMissing($this->oferta->archivo);
    }

    public function test_edicion_de_oferta_con_permisos_independientes_del_alta_y_de_la_baja(): void
    {
        $rol = Role::create(['codigo' => 'edicion', 'nombre' => 'Edición de ofertas']);
        foreach (['alternativas.ver', 'cotizaciones.ver', 'cotizaciones.editar'] as $codigo) {
            $rol->asignarPermiso($this->permiso($codigo));
        }
        $this->actingAs($this->cuenta('edicion'));
        $detalle = route('alternativas.show', $this->alternativa);
        $editar = route('cotizaciones.edit', $this->oferta);
        $crear = route('alternativas.cotizaciones.store', $this->alternativa);
        $eliminar = route('cotizaciones.destroy', $this->oferta);
        $this->get($detalle)->assertOk()->assertSee($editar)->assertSee($this->oferta->archivo_url)
            ->assertDontSee('action="'.$crear.'"', false)->assertDontSee('action="'.$eliminar.'"', false);
        $this->post($crear, ['codigo' => 'NUEVA'])->assertForbidden();
        $this->assertDatabaseMissing('cotizaciones', ['codigo' => 'NUEVA']);
        $this->delete($eliminar)->assertForbidden();
        $form = $this->formulario($this->get($editar), route('cotizaciones.update', $this->oferta));
        $this->enviar($form, ['proveedor' => 'Taller actualizado'])->assertRedirect($detalle);
        $this->assertSame('Taller actualizado', $this->oferta->fresh()->proveedor);

        $rol->permisos()->detach($this->permiso('alternativas.ver'));
        $this->get($detalle)->assertForbidden();
        $this->get('/')->assertDontSee('ACOSA')->assertDontSee(route('alternativas.index'));
        $this->get($this->oferta->archivo_url)->assertOk();
        $form = $this->formulario($this->get($editar)->assertDontSee($detalle), route('cotizaciones.update', $this->oferta));
        $this->enviar($form, ['monto' => 222])->assertRedirectToRoute('inicio');
        $this->assertEquals(222, $this->oferta->fresh()->monto);
    }

    public function test_revocacion_desde_otra_sesion_con_formulario_abierto(): void
    {
        config(['session.driver' => 'database']);
        $this->app->instance('env', 'local'); // Verifica también el CSRF entre las dos sesiones.
        $admin = $this->cuenta(Role::ADMINISTRADOR);
        $registro = $this->cuenta('encargado_registro');
        $idAdmin = $this->iniciarSesion($admin);
        $idRegistro = $this->iniciarSesion($registro);
        $this->assertNotSame($idAdmin, $idRegistro);
        $editar = route('cotizaciones.edit', $this->oferta);
        $form = $this->formulario($this->get($editar), route('cotizaciones.update', $this->oferta));
        $this->assertAuthenticatedAs($registro);

        $this->seleccionarSesion($idAdmin);
        $rol = Role::where('codigo', 'encargado_registro')->sole();
        $permiso = $this->permiso('cotizaciones.editar');
        $this->get(route('panel.rol', $rol))->assertOk()->assertSee('Revisar impacto');
        $this->assertAuthenticatedAs($admin);
        $this->post(route('panel.preparar', $rol), ['_token' => session()->token(), 'retirar' => [$permiso->id]])
            ->assertRedirectToRoute('panel.impacto', $rol);
        $confirmar = $this->formulario($this->get(route('panel.impacto', $rol)), route('panel.confirmar', $rol));
        $this->enviar($confirmar)->assertRedirectToRoute('panel.rol', $rol);

        $this->seleccionarSesion($idRegistro);
        $this->enviar($form, ['proveedor' => 'Cambio pendiente', 'monto' => 17])->assertForbidden();
        $this->assertDatabaseMissing('historial', ['entidad' => 'cotizaciones', 'registro_id' => $this->oferta->id]);
        $this->assertDatabaseHas('historial', [
            'actor_id' => $admin->id, 'entidad' => 'roles', 'registro_id' => $rol->id,
            'campo' => 'Permiso cotizaciones.editar', 'anterior' => 'Asignado', 'nuevo' => 'Sin asignar',
        ]);
        $this->assertSame($this->oferta->getRawOriginal(), $this->oferta->fresh()->getRawOriginal());
        Storage::disk('local')->assertExists($this->oferta->archivo);
        $this->get($editar)->assertForbidden();
        $this->get(route('alternativas.show', $this->alternativa))->assertOk()->assertSee($registro->name)
            ->assertSee('Agregar cotización')->assertDontSee($editar)->assertDontSee('Editar cotización');
        $this->assertAuthenticatedAs($registro);
    }

    public function test_alta_sin_lectura_y_maquetas_sin_escrituras_sobre_registros_reales(): void
    {
        $rol = Role::create(['codigo' => 'alta', 'nombre' => 'Alta']);
        $rol->asignarPermiso($this->permiso('alternativas.crear'));
        $this->actingAs($this->cuenta('alta'));
        $this->get('/')->assertSee(route('alternativas.create'))->assertDontSee('ACOSA');
        $form = $this->formulario($this->get(route('alternativas.create')), route('alternativas.store'));
        $this->enviar($form, ['codigo' => 'QA', 'nombre' => 'Alta', 'costos_anuales' => 1, 'ingresos_anuales' => 2])
            ->assertRedirectToRoute('inicio');
        $this->assertDatabaseHas('alternativas', ['codigo' => 'QA']);
        $this->get(route('alternativas.index'))->assertForbidden();

        $this->actingAs($this->cuenta(Role::ADMINISTRADOR));
        $this->get(route('maqueta.alternativas'))->assertOk()->assertSee(route('maqueta.alternativas.ver', 'A'))
            ->assertDontSee('>Eliminar<', false);
        $this->get(route('maqueta.alternativas.ver', 'A'))->assertOk()->assertDontSee('Agregar cotización')->assertDontSee('Editar cotización')
            ->assertDontSee('>Eliminar<', false)->assertDontSee('href="#"', false);
        $this->get(route('maqueta.alternativas.editar', 'A'))->assertOk()->assertDontSee('name="_method"', false);
    }
}
