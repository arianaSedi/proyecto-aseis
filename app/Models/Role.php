<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

class Role extends Model
{
    public const ADMINISTRADOR = 'administrador';

    protected $table = 'roles';

    public $timestamps = false;

    protected $fillable = ['codigo', 'nombre', 'descripcion'];

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user', 'role_id', 'user_id');
    }

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'permiso_role', 'role_id', 'permiso_id');
    }

    public function asignarPermiso(Permiso $permiso): void
    {
        DB::table('permiso_role')->upsert(
            ['role_id' => $this->id, 'permiso_id' => $permiso->id],
            ['role_id', 'permiso_id'], ['permiso_id']
        );
    }
}
