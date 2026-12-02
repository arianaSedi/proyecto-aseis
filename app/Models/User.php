<?php

namespace App\Models;

use App\Notifications\ConfirmarCorreo;
use App\Notifications\RecuperarContrasena;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

use function Illuminate\Support\defer;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'version_acceso',
    ];

    protected $attributes = ['activa' => true, 'version_acceso' => 0];

    protected static function booted(): void
    {
        static::updated(function (User $usuario) {
            if ($usuario->wasChanged('activa')) {
                Password::deleteToken($usuario);
            }
        });
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        // El envío se ejecuta al terminar la petición, fuera del bloqueo de la cuenta.
        defer(function () use ($token) {
            try {
                $this->notify(new RecuperarContrasena($token));
            } catch (\Throwable $error) {
                // Algunos transportes incluyen el contenido del mensaje en la excepción.
                Log::warning('No se pudo enviar la recuperación de ASEIS.', ['tipo' => $error::class]);
            }
        });
    }

    public function sendEmailVerificationNotification(): bool
    {
        try {
            $this->notify(new ConfirmarCorreo);

            return true;
        } catch (\Throwable $error) {
            Log::warning('No se pudo enviar la confirmación de correo de ASEIS.', ['tipo' => $error::class]);

            return false;
        }
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id');
    }

    public function tienePermiso(string $codigo): bool
    {
        return self::whereKey($this->getKey())
            ->where('activa', true)->where('version_acceso', $this->version_acceso)
            ->whereHas('roles.permisos', fn ($query) => $query->where('permisos.codigo', $codigo))
            ->exists();
    }

    public function asignarRol(Role $rol): void
    {
        DB::table('role_user')->upsert(
            ['user_id' => $this->id, 'role_id' => $rol->id],
            ['user_id', 'role_id'], ['role_id']
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activa' => 'boolean',
            'version_acceso' => 'integer',
        ];
    }
}
