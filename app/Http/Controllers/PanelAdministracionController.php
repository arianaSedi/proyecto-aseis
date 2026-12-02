<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltrosHistorialRequest;
use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use App\Services\Asignaciones;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class PanelAdministracionController extends Controller
{
    public function inicio()
    {
        foreach (['usuarios.ver' => 'usuarios', 'usuarios.crear' => 'crear', 'roles.ver' => 'roles', 'permisos.ver' => 'permisos', 'historial.ver' => 'historial'] as $permiso => $ruta) {
            if (Gate::allows($permiso)) {
                return redirect()->route('panel.'.$ruta);
            }
        }
        abort(403);
    }

    public function usuarios(Request $request)
    {
        $buscar = $request->validate(['buscar' => ['nullable', 'string', 'max:255']])['buscar'] ?? '';
        $usuarios = User::select('id', 'name', 'email', 'activa')->with('roles:id,codigo,nombre')
            ->when($buscar !== '', fn ($q) => $q->where(function ($q) use ($buscar) {
                $q->where('name', 'like', '%'.$buscar.'%')->orWhere('email', 'like', '%'.$buscar.'%');
            }))->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.usuarios', compact('usuarios', 'buscar'));
    }

    private function reglasCorreoAlta(): array
    {
        return ['bail', 'required', 'email', 'max:255', Rule::unique(User::class, 'email')];
    }

    private const MENSAJES_CORREO_ALTA = [
        'email.required' => 'Introduce un correo.',
        'email.email' => 'Introduce un correo válido.',
        'email.max' => 'El correo admite hasta :max caracteres.',
        'email.unique' => 'Ya existe una cuenta con ese correo.',
    ];

    public function enviarCodigoAlta(Request $request)
    {
        $correo = $request->validate(['email' => $this->reglasCorreoAlta()], self::MENSAJES_CORREO_ALTA)['email'];
        $codigo = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        $mailer = config('mail.default');
        if (config("mail.mailers.$mailer.transport") === 'log') {
            $mailer = 'array';
        }

        try {
            Mail::mailer($mailer)->raw(
                "Tu código para confirmar el alta en ASEIS es $codigo. Vence en 10 minutos.",
                fn ($mensaje) => $mensaje->to($correo)->subject('Código de verificación de ASEIS'),
            );
        } catch (\Throwable $error) {
            Log::warning('No se pudo enviar el código de alta de ASEIS.', ['tipo' => $error::class]);

            return to_route('panel.crear')->withInput(['email' => $correo])
                ->withErrors(['email' => 'No se pudo enviar el código. Inténtalo de nuevo.']);
        }

        $request->session()->put('verificacion_alta', [
            'correo' => $correo,
            'hash' => Hash::make($codigo),
            'vence' => now()->addMinutes(10)->timestamp,
            'intentos' => 0,
        ]);

        return to_route('panel.crear')->with('ok', 'Enviamos el código de verificación.');
    }

    public function cancelarAlta(Request $request)
    {
        $request->session()->forget('verificacion_alta');

        return to_route(Gate::allows('usuarios.ver') ? 'panel.usuarios' : 'inicio')
            ->with('ok', 'Creación de cuenta cancelada.');
    }

    public function crear(Request $request)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => $this->reglasCorreoAlta(),
            'codigo_verificacion' => ['bail', 'required', 'string', 'regex:/\A[0-9]{8}\z/'],
            'password' => ['bail', 'required', 'string', 'confirmed', Password::defaults()],
            'roles' => ['prohibited'],
        ], self::MENSAJES_CORREO_ALTA + [
            'name.required' => 'Introduce un nombre.', 'name.string' => 'Introduce un nombre válido.',
            'name.max' => 'El nombre admite hasta :max caracteres.',
            'codigo_verificacion.required' => 'Introduce el código que enviamos por correo.',
            'codigo_verificacion.string' => 'Introduce un código de ocho dígitos.',
            'codigo_verificacion.regex' => 'Introduce un código de ocho dígitos.',
            'password.required' => 'Introduce una contraseña.',
            'password.confirmed' => 'La confirmación debe coincidir con la contraseña.',
            'password.string' => 'Introduce una contraseña válida.', 'password.min' => 'Usa al menos :min caracteres.',
            'roles.prohibited' => 'Los roles se asignan desde la ficha después de crear la cuenta.',
        ]);
        $sesion = $request->session();
        $verificacion = $sesion->get('verificacion_alta');
        if (! $verificacion || $verificacion['correo'] !== $datos['email']
            || $verificacion['vence'] <= now()->timestamp || $verificacion['intentos'] >= 5) {
            throw ValidationException::withMessages(['codigo_verificacion' => 'Solicita un código nuevo para este correo.']);
        }

        if (! Hash::check($datos['codigo_verificacion'], $verificacion['hash'])) {
            $verificacion['intentos']++;
            $sesion->put('verificacion_alta', $verificacion);

            throw ValidationException::withMessages(['codigo_verificacion' => 'El código de verificación es incorrecto.']);
        }

        $usuario = DB::transaction(function () use ($datos) {
            $usuario = User::query()->createOrFirst(['email' => $datos['email']], [
                'name' => $datos['name'], 'password' => $datos['password'],
            ]);
            if (! $usuario->wasRecentlyCreated) {
                throw ValidationException::withMessages(['email' => 'Ya existe una cuenta con ese correo.']);
            }

            $usuario->markEmailAsVerified();

            return $usuario;
        });
        $sesion->forget('verificacion_alta');
        $destino = Gate::allows('usuarios.ver') ? redirect()->route('panel.usuario', $usuario) : redirect()->route('panel.crear');

        return $destino->with('ok', "Cuenta creada sin roles para {$usuario->email}.");
    }

    public function usuario(User $usuario)
    {
        $usuario->load(['roles' => fn ($q) => $q->orderBy('nombre'), 'roles.permisos' => fn ($q) => $q->orderBy('codigo')]);
        $origenes = $usuario->roles->flatMap(fn ($rol) => $rol->permisos->map(fn ($p) => ['permiso' => $p, 'rol' => $rol->nombre]))
            ->groupBy('permiso.codigo')->sortKeys()->groupBy(fn ($grupo) => Str::before($grupo->first()['permiso']->codigo, '.'));
        $disponibles = Gate::allows('usuarios.asignar_roles')
            ? Role::whereNotIn('id', $usuario->roles->modelKeys())->orderBy('nombre')->get() : collect();

        return view('admin.usuario', compact('usuario', 'origenes', 'disponibles'));
    }

    public function cambiarEstado(Request $request, User $usuario, Asignaciones $asignaciones)
    {
        $datos = $request->validate([
            'activa' => ['required', 'boolean'],
            'version_acceso' => ['required', 'integer', 'min:0'],
            'motivo' => ['bail', 'required', 'string', 'max:500'],
        ], [
            'activa.*' => 'Selecciona un estado de cuenta válido.',
            'version_acceso.*' => 'Vuelve a abrir la ficha para confirmar el cambio.',
            'motivo.required' => 'Introduce el motivo del cambio.',
            'motivo.string' => 'Introduce un motivo válido.',
            'motivo.max' => 'El motivo admite hasta :max caracteres.',
        ]);
        $activa = $request->boolean('activa');
        $asignaciones->cambiarEstado($usuario, $activa, (int) $datos['version_acceso'], $datos['motivo']);

        return $request->expectsJson() ? response()->noContent()
            : redirect()->route('panel.usuario', $usuario)->with('ok', $activa ? 'Cuenta reactivada.' : 'Cuenta desactivada.');
    }

    public function asignar(Request $request, User $usuario, Asignaciones $asignaciones)
    {
        $datos = $request->validate(['role_id' => ['required', 'integer', 'exists:roles,id']], [
            'role_id.required' => 'Selecciona un rol.', 'role_id.integer' => 'Selecciona un rol válido.',
            'role_id.exists' => 'El rol seleccionado ya no existe.',
        ]);
        $asignaciones->cambiarRol($usuario, Role::findOrFail($datos['role_id']), true);

        return redirect()->route('panel.usuario', $usuario)->with('ok', 'Rol asignado.');
    }

    public function retirar(User $usuario, Role $rol, Asignaciones $asignaciones)
    {
        $asignaciones->cambiarRol($usuario, $rol, false);

        return redirect()->route('panel.usuario', $usuario)->with('ok', 'Rol retirado.');
    }

    public function roles()
    {
        return view('admin.roles', ['roles' => Role::withCount('usuarios')->orderBy('nombre')->get()]);
    }

    public function rol(Role $rol)
    {
        $rol->loadCount('usuarios');
        $actuales = $rol->permisos()->orderBy('codigo')->get();
        $disponibles = Gate::allows('roles.asignar_permisos')
            ? Permiso::whereNotIn('id', $actuales->modelKeys())->orderBy('codigo')->get() : collect();

        return view('admin.rol', compact('rol', 'actuales', 'disponibles'));
    }

    public function historial(FiltrosHistorialRequest $request)
    {
        $filtros = array_filter($request->validated());
        $zonaHoraria = 'America/El_Salvador';
        $consulta = DB::table('historial');
        foreach (['actor_id', 'entidad', 'registro_id'] as $campo) {
            if (isset($filtros[$campo])) {
                $consulta->where($campo, $filtros[$campo]);
            }
        }
        if (isset($filtros['desde'])) {
            $consulta->where('fecha', '>=', CarbonImmutable::parse($filtros['desde'], $zonaHoraria)->utc());
        }
        if (isset($filtros['hasta'])) {
            $consulta->where('fecha', '<', CarbonImmutable::parse($filtros['hasta'], $zonaHoraria)->addDay()->utc());
        }

        $cambios = $consulta->orderByDesc('id')->paginate(25)->appends($filtros);
        // El último movimiento conserva un nombre por actor, incluso si la cuenta ya no existe.
        $actores = DB::table('historial')
            ->whereIn('id', DB::table('historial')->selectRaw('MAX(id)')->groupBy('actor_id'))
            ->orderBy('actor_nombre')->orderBy('actor_id')->get(['actor_id', 'actor_nombre']);

        return view('admin.historial', [
            'cambios' => $cambios, 'filtros' => $filtros, 'actores' => $actores,
            'entidades' => FiltrosHistorialRequest::ENTIDADES, 'zonaHoraria' => $zonaHoraria,
        ]);
    }

    public function permisos()
    {
        return view('admin.permisos', ['permisos' => Permiso::orderBy('codigo')->get()]);
    }
}
