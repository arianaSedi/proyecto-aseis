<?php

namespace App\Http\Requests;

use App\Models\Cotizacion;
use App\Support\ReglasEconomicas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CotizacionRequest extends FormRequest
{
    // El permiso ya se revisa en la ruta con ->can('cotizaciones.crear' / 'cotizaciones.editar').
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('codigo'))) {
            $this->merge(['codigo' => mb_strtoupper(trim($this->input('codigo')))]);
        }
    }

    public function rules(): array
    {
        // PATCH permite enviar solo los campos que cambian.
        $requerido = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        $codigoUnico = Rule::unique('cotizaciones', 'codigo');
        if ($cotizacion = $this->route('cotizacion')) {
            $codigoUnico->ignore($cotizacion);
        }

        return [
            'codigo' => [...$requerido, 'string', 'max:20', $codigoUnico],
            'proveedor' => [...$requerido, 'string', 'max:255'],
            'descripcion' => [...$requerido, ...ReglasEconomicas::texto()],
            'monto' => [...$requerido, ...ReglasEconomicas::PRECIO],
            'tipo_fuente' => [...$requerido, Rule::in(array_keys(Cotizacion::TIPOS_FUENTE))],
            'fecha' => 'nullable|date_format:Y-m-d|after_or_equal:1000-01-01',
            'condicion' => ['nullable', ...ReglasEconomicas::texto()],
            'archivo' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|extensions:pdf,jpg,jpeg,png,webp|max:10240',
        ];
    }

    public function messages(): array
    {
        return ReglasEconomicas::mensajes();
    }

    public function attributes(): array
    {
        return ReglasEconomicas::atributos();
    }
}