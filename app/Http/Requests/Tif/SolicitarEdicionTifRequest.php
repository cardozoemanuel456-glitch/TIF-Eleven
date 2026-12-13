<?php

namespace App\Http\Requests\Tif;

use Illuminate\Foundation\Http\FormRequest;

/** El autor de un TIF publicado pide editarlo: debe explicar qué necesita cambiar. */
class SolicitarEdicionTifRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('solicitarEdicion', $this->route('tif')) ?? false;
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
            'motivo.required' => 'Contá qué necesitás cambiar del TIF.',
            'motivo.max' => 'El motivo no puede superar los :max caracteres.',
        ];
    }
}
