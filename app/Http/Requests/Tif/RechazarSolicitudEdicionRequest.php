<?php

namespace App\Http\Requests\Tif;

use Illuminate\Foundation\Http\FormRequest;

/** Rechazar un pedido de edición exige una devolución para el alumno. */
class RechazarSolicitudEdicionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('rechazarEdicion', $this->route('tif')) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['motivo' => trim((string) $this->input('motivo'))]);
    }

    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'max:1000']];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'Indicá el motivo por el que no se aprueba la edición.',
            'motivo.max' => 'El motivo no puede superar los :max caracteres.',
        ];
    }
}
