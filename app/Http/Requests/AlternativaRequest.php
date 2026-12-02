<?php

namespace App\Http\Requests;

use App\Support\ReglasEconomicas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlternativaRequest extends FormRequest
{
    // El permiso ya se revisa en la ruta con ->middlewareFor('can:...').
    public function authorize(): bool
    {
        return true;
    }

    // El código se guarda siempre en mayúsculas y sin espacios.
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('codigo'))) {
            $this->merge(['codigo' => mb_strtoupper(trim($this->input('codigo')))]);
        }
    }

    public function rules(): array
    {
        $codigoUnico = Rule::unique('alternativas', 'codigo');

        // Al editar, el código propio no cuenta como repetido.
        if ($alternativa = $this->route('alternativa')) {
            $codigoUnico->ignore($alternativa->id);
        }

        return [
            'codigo' => ['required', 'string', 'max:20', $codigoUnico],
            'nombre' => 'required|string|max:255',
            'descripcion' => ['nullable', ...ReglasEconomicas::texto()],
            'vida_util' => 'required|integer|min:1|max:100',
            'porcentaje_salvamento' => 'required|numeric|decimal:0,4|min:0|max:100',
            'costos_anuales' => 'required|'.ReglasEconomicas::IMPORTE,
            'ingresos_anuales' => 'required|'.ReglasEconomicas::IMPORTE,
            'fuente_supuestos' => ['nullable', ...ReglasEconomicas::texto()],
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