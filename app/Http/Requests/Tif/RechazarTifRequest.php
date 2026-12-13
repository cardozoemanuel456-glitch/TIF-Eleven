<?php

namespace App\Http\Requests\Tif;

use Illuminate\Foundation\Http\FormRequest;

/** SCRUM-40 · Rechazar o retirar un TIF exige indicar el motivo. */
class RechazarTifRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('rechazar', $this->route('tif')) ?? false;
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
            'motivo.required' => 'Indicá el motivo del rechazo.',
            'motivo.max' => 'El motivo no puede superar los :max caracteres.',
        ];
    }
}
