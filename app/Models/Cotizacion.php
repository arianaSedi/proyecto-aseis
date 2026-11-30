<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

class Cotizacion extends Model
{
    public const TIPOS_FUENTE = [
        'cotizacion' => 'Cotización formal',
        'factura' => 'Factura',
        'captura' => 'Captura o foto',
        'catalogo' => 'Catálogo o precio publicado',
        'entrevista' => 'Entrevista',
        'estimacion' => 'Estimación',
    ];

    protected $table = 'cotizaciones';

    protected $fillable = [
        'alternativa_id',
        'codigo',
        'proveedor',
        'descripcion',
        'monto',
        'tipo_fuente',
        'fecha',
        'condicion',
        'archivo',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'fecha' => 'date',
    ];

    protected $appends = [
        'archivo_url',
    ];

    public function alternativa(): BelongsTo
    {
        return $this->belongsTo(Alternativa::class);
    }

    public function getArchivoUrlAttribute(): ?string
    {
        return $this->archivo
            ? route('cotizaciones.evidencia', ['archivo' => basename($this->archivo)])
            : null;
    }

    public static function eliminarEvidenciaSinUso(string $archivo): void
    {
        if (! self::where('archivo', $archivo)->exists()) {
            self::discoDeEvidencia($archivo)->delete($archivo);
        }
    }

    public static function discoDeEvidencia(string $archivo): FilesystemAdapter
    {
        $privado = Storage::disk('local');

        return $privado->exists($archivo) ? $privado : Storage::disk('public');
    }
}
