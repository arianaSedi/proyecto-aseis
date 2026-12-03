<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FiltrosHistorialRequest extends FormRequest
{
    public const ENTIDADES = [
        'users' => 'Usuario',
        'roles' => 'Rol',
        'alternativas' => 'Alternativa',
        'cotizaciones' => 'Cotización',
    ];

    protected $redirectRoute = 'panel.historial';

    public function rules(): array
    {
        return [
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
            'actor_id' => ['bail', 'nullable', 'integer', 'min:1', 'exists:historial,actor_id'],
            'entidad' => ['bail', 'nullable', 'required_with:registro_id', 'string', Rule::in(array_keys(self::ENTIDADES))],
            'registro_id' => ['bail', 'nullable', 'integer', 'min:1'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (! $validator->errors()->hasAny(['desde', 'hasta']) && $this->filled(['desde', 'hasta'])
                && $this->input('hasta') < $this->input('desde')) {
                $validator->errors()->add('hasta', 'La fecha hasta debe ser igual o posterior a la fecha desde.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'desde.date_format' => 'Introduce una fecha desde válida.',
            'hasta.date_format' => 'Introduce una fecha hasta válida.',
            'actor_id.*' => 'Selecciona un usuario que haya realizado cambios.',
            'entidad.required_with' => 'Selecciona el tipo de registro afectado para buscar por ID.',
            'entidad.*' => 'Selecciona un tipo de registro válido.',
            'registro_id.*' => 'Introduce un ID de registro entero mayor que cero.',
        ];
    }
}
