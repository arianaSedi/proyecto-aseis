<?php

namespace App\Services;

use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class Asignaciones
{
    public static function transaccion(Closure $operacion): mixed
    {
        return DB::transaction(function () use ($operacion) {
            // Misma fila permanente para todas las escrituras. En InnoDB la primera
            // lectura consistente se hace después de obtener el bloqueo exclusivo.
            Permiso::where('codigo', 'usuarios.crear')->lockForUpdate()->firstOrFail();

            return $operacion();
        }, attempts: 3);
    }

    public function cambiarRol(User $usuario, Role $rol, bool $asignar): void
    {
        self::transaccion(function () use ($usuario, $rol, $asignar) {
            Gate::authorize($asignar ? 'usuarios.asignar_roles' : 'usuarios.retirar_roles');
            if ($asignar) {
                $cambios = $usuario->roles()->syncWithoutDetaching([$rol->id]);
                if ($cambios['attached']) {
                    Historial::acceso($usuario, 'Rol '.$rol->codigo, true);
                }
            } elseif ($usuario->roles()->detach($rol->id)) {
                $this->comprobarAdministrador();
                Historial::acceso($usuario, 'Rol '.$rol->codigo, false);
            }
        });
    }

    public function cambiarPermiso(Role $rol, Permiso $permiso, bool $asignar): void
    {
        self::transaccion(fn () => $this->aplicarPermisos($rol, $asignar ? [$permiso->id] : [], $asignar ? [] : [$permiso->id]));
    }

    public function cambiarEstado(User $usuario, bool $activa, int $version, string $motivo): void
    {
        self::transaccion(function () use ($usuario, $activa, $version, $motivo) {
            Gate::authorize('usuarios.gestionar_estado');
            $cuenta = User::whereKey($usuario->id)->lockForUpdate()->firstOrFail();
            if ($cuenta->version_acceso !== $version || $cuenta->activa === $activa) {
                throw ValidationException::withMessages(['estado' => 'La ficha cambió. Revisa el estado actual de la cuenta.']);
            }
            $anterior = $cuenta->activa;
            $cuenta->activa = $activa;
            $cuenta->version_acceso++;
            $cuenta->setRememberToken(null);
            $cuenta->save();
            if (! $activa) {
                $this->comprobarAdministrador();
            }
            Historial::estadoCuenta($cuenta, $anterior, $motivo);
        });
    }

    private function autorizarPermisos(array $agregar, array $retirar): void
    {
        if ($agregar) {
            Gate::authorize('roles.asignar_permisos');
        }
        if ($retirar) {
            Gate::authorize('roles.retirar_permisos');
        }
    }

    private function aplicarPermisos(Role $rol, array $agregar, array $retirar): void
    {
        $this->autorizarPermisos($agregar, $retirar);
        $altas = $rol->permisos()->syncWithoutDetaching($agregar)['attached'];
        $bajas = $rol->permisos()->whereKey($retirar)->get();
        if ($bajas->isNotEmpty()) {
            $rol->permisos()->detach($bajas->modelKeys());
            $this->comprobarAdministrador();
        }
        foreach (Permiso::whereKey($altas)->get() as $permiso) {
            Historial::acceso($rol, 'Permiso '.$permiso->codigo, true);
        }
        foreach ($bajas as $permiso) {
            Historial::acceso($rol, 'Permiso '.$permiso->codigo, false);
        }
    }

    private function comprobarAdministrador(): void
    {
        $existe = DB::table('role_user as ru')
            ->select('ru.user_id')
            ->join('users as u', 'u.id', '=', 'ru.user_id')
            ->where('u.activa', true)
            ->join('permiso_role as pr', 'pr.role_id', '=', 'ru.role_id')
            ->join('permisos as p', 'p.id', '=', 'pr.permiso_id')
            ->whereIn('p.codigo', Permiso::ADMINISTRACION_OPERATIVA)
            ->groupBy('ru.user_id')
            ->havingRaw('COUNT(DISTINCT p.codigo) = ?', [count(Permiso::ADMINISTRACION_OPERATIVA)])
            ->exists();
        if (! $existe) {
            throw ValidationException::withMessages([
                'asignacion' => 'El cambio dejaría a ASEIS sin administrador operativo. Concede primero la capacidad administrativa completa a otra cuenta.',
            ]);
        }
    }

    public function impacto(Role $rol, array $agregar, array $retirar): array
    {
        $this->autorizarPermisos($agregar, $retirar);
        $usuarios = $rol->usuarios()->orderBy('users.id')->pluck('users.id')->all();
        $altas = Permiso::whereKey($agregar)->whereDoesntHave('roles', fn ($q) => $q->whereKey($rol->id))
            ->orderBy('codigo')->get(['id', 'codigo', 'nombre'])->toArray();
        $bajas = [];
        $otrosOrigenes = [];
        foreach ($rol->permisos()->whereKey($retirar)->orderBy('codigo')->get() as $permiso) {
            $conservan = $rol->usuarios()->whereHas('roles', fn ($q) => $q->where('roles.id', '!=', $rol->id)
                ->whereHas('permisos', fn ($p) => $p->whereKey($permiso->id)))
                ->orderBy('users.id')->pluck('users.id')->all();
            $otrosOrigenes[$permiso->id] = $conservan;
            $bajas[] = $permiso->only('id', 'codigo', 'nombre') + [
                'pierden' => count($usuarios) - count($conservan), 'conservan' => count($conservan),
            ];
        }

        return [
            'usuarios' => count($usuarios), 'agregar' => $altas, 'retirar' => $bajas,
            'huella' => hash('sha256', serialize([$rol->nombre, $usuarios, $altas, $bajas, $otrosOrigenes])),
        ];
    }

    public function confirmar(Role $rol, array $previa): ?array
    {
        return self::transaccion(function () use ($rol, $previa) {
            Gate::authorize('roles.ver');
            $actual = $this->impacto($rol, $previa['agregar'], $previa['retirar']);
            if ($actual['huella'] !== $previa['impacto']['huella']) {
                return $actual;
            }
            $this->aplicarPermisos($rol, array_column($actual['agregar'], 'id'), array_column($actual['retirar'], 'id'));

            return null;
        });
    }
}
