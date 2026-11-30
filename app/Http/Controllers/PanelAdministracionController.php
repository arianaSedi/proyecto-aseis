<?php

namespace App\Http\Controllers;

use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use App\Services\Asignaciones;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        $usuarios = User::select('id', 'name', 'email')->with('roles:id,codigo,nombre')
            ->when($buscar !== '', fn ($q) => $q->where(function ($q) use ($buscar) {
                $q->where('name', 'like', '%'.$buscar.'%')->orWhere('email', 'like', '%'.$buscar.'%');
            }))->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.usuarios', compact('usuarios', 'buscar'));
    }

    public function crear(Request $request)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['bail', 'required', 'string', 'confirmed', Password::defaults()],
            'roles' => ['prohibited'],
        ], [
            'name.required' => 'Introduce un nombre.', 'name.string' => 'Introduce un nombre válido.',
            'name.max' => 'El nombre admite hasta :max caracteres.', 'email.required' => 'Introduce un correo.',
            'email.email' => 'Introduce un correo válido.', 'email.max' => 'El correo admite hasta :max caracteres.',
            'email.unique' => 'Ya existe una cuenta con ese correo.', 'password.required' => 'Introduce una contraseña.',
            'password.confirmed' => 'La confirmación debe coincidir con la contraseña.',
            'password.string' => 'Introduce una contraseña válida.', 'password.min' => 'Usa al menos :min caracteres.',
            'roles.prohibited' => 'Los roles se asignan desde la ficha después de crear la cuenta.',
        ]);
        $usuario = User::query()->createOrFirst(['email' => $datos['email']], ['name' => $datos['name'], 'password' => $datos['password']]);
        if (! $usuario->wasRecentlyCreated) {
            throw ValidationException::withMessages(['email' => 'Ya existe una cuenta con ese correo.']);
        }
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

    public function historial()
    {
        return view('admin.historial', [
            'cambios' => \Illuminate\Support\Facades\DB::table('historial')->orderByDesc('id')->paginate(25),
        ]);
    }

    public function permisos()
    {
        return view('admin.permisos', ['permisos' => Permiso::orderBy('codigo')->get()]);
    }
}
