<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permiso extends Model
{
    public const CATALOGO = [
        'alternativas.ver' => 'Consultar alternativas',
        'alternativas.crear' => 'Crear alternativas',
        'alternativas.editar' => 'Editar alternativas',
        'alternativas.eliminar' => 'Eliminar alternativas',
        'cotizaciones.ver' => 'Consultar cotizaciones y sus evidencias',
        'cotizaciones.crear' => 'Crear cotizaciones',
        'cotizaciones.editar' => 'Editar cotizaciones',
        'cotizaciones.eliminar' => 'Eliminar cotizaciones',
        'matematica.ver' => 'Consultar matemática financiera',
        'matematica.calcular' => 'Ejecutar cálculos de matemática financiera',
        'evaluacion.ver' => 'Consultar evaluación económica',
        'evaluacion.calcular' => 'Calcular indicadores de evaluación económica',
        'depreciacion.ver' => 'Consultar depreciación',
        'depreciacion.calcular' => 'Calcular depreciación',
        'impuestos.ver' => 'Consultar impuestos',
        'impuestos.calcular' => 'Calcular impuestos',
        'reemplazo.ver' => 'Consultar reemplazo',
        'reemplazo.calcular' => 'Calcular reemplazo',
        'usuarios.ver' => 'Consultar usuarios y sus roles',
        'roles.ver' => 'Consultar roles y sus permisos',
        'permisos.ver' => 'Consultar el catálogo de permisos',
        'usuarios.asignar_roles' => 'Asignar roles a usuarios',
        'usuarios.retirar_roles' => 'Retirar roles a usuarios',
        'roles.asignar_permisos' => 'Asignar permisos a roles',
        'roles.retirar_permisos' => 'Retirar permisos a roles',
    ];

    protected $table = 'permisos';

    public $timestamps = false;

    protected $fillable = ['codigo', 'nombre', 'descripcion'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'permiso_role', 'permiso_id', 'role_id');
    }
}
