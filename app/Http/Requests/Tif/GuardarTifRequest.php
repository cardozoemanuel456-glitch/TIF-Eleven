<?php

namespace App\Http\Requests\Tif;

use App\Models\Tif;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * SCRUM-39 · Alta y edición de un TIF. Obligatorios: título, descripción,
 * integrantes y cohorte. El resto se completa cuando el dato existe.
 */
class GuardarTifRequest extends FormRequest
{
    public const MAX_TECNOLOGIAS = 15;

    public function authorize(): bool
    {
        $tif = $this->route('tif');

        return $tif instanceof Tif
            ? ($this->user()?->can('update', $tif) ?? false)
            : ($this->user()?->can('create', Tif::class) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $texto = fn (string $campo) => ($v = trim((string) $this->input($campo))) === '' ? null : $v;

        $this->merge([
            'titulo' => trim((string) $this->input('titulo')),
            'descripcion' => $texto('descripcion'),
            'integrantes' => $this->unirSinRepetir(preg_split('/\R/', (string) $this->input('integrantes')), "\n"),
            'tutor' => $texto('tutor'),
            'palabras_clave' => $this->unirSinRepetir(explode(',', (string) $this->input('palabras_clave')), ', '),
            'tecnologias' => $this->unirSinRepetir(explode(',', (string) $this->input('tecnologias')), ', '),
            'repositorio_url' => $texto('repositorio_url'),
            'documentacion_url' => $texto('documentacion_url'),
        ]);
    }

    public function rules(): array
    {
        $anioMaximo = (int) now()->year + 1;

        return [
            'titulo' => ['required', 'string', 'max:200'],
            'descripcion' => ['required', 'string', 'max:5000'],
            'integrantes' => ['required', 'string', 'max:2000'],
            'cohorte' => ['required', 'integer', 'between:2000,'.$anioMaximo],
            'tutor' => ['nullable', 'string', 'max:150'],
            'palabras_clave' => ['nullable', 'string', 'max:300'],
            'tecnologias' => ['nullable', 'string', 'max:800', function (string $atributo, mixed $valor, Closure $falla) {
                $lista = $this->tecnologias();
                if (count($lista) > self::MAX_TECNOLOGIAS) {
                    $falla('Podés cargar hasta '.self::MAX_TECNOLOGIAS.' tecnologías.');
                }
                foreach ($lista as $nombre) {
                    if (mb_strlen($nombre) > 50) {
                        $falla("La tecnología «{$nombre}» supera los 50 caracteres.");
                    }
                }
            }],
            // SCRUM-38 · Solo direcciones web completas: nunca se muestra un enlace mal formado.
            'repositorio_url' => ['nullable', 'string', 'max:500', 'url:http,https'],
            'documentacion_url' => ['nullable', 'string', 'max:500', 'url:http,https'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Completá el campo :attribute.',
            'max' => 'El campo :attribute no puede superar los :max caracteres.',
            'cohorte.integer' => 'La cohorte debe ser un año (por ejemplo, 2024).',
            'cohorte.between' => 'La cohorte debe ser un año entre :min y :max.',
            'url' => 'Ingresá una dirección web completa, que empiece con http:// o https://.',
        ];
    }

    public function attributes(): array
    {
        return [
            'titulo' => 'título',
            'descripcion' => 'descripción',
            'integrantes' => 'integrantes',
            'cohorte' => 'cohorte',
            'tutor' => 'tutor',
            'palabras_clave' => 'palabras clave',
            'tecnologias' => 'tecnologías',
            'repositorio_url' => 'repositorio de código',
            'documentacion_url' => 'documentación',
        ];
    }

    /**
     * Datos del TIF listos para guardar (sin las tecnologías, que van por separado).
     *
     * @return array<string, mixed>
     */
    public function datosDelTif(): array
    {
        return collect($this->validated())->except('tecnologias')->all();
    }

    /** @return array<int, string> */
    public function tecnologias(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->input('tecnologias')))));
    }

    /** Recorta, quita vacíos y repetidos (sin distinguir mayúsculas) y vuelve a unir. */
    private function unirSinRepetir(array $partes, string $separador): ?string
    {
        $vistos = [];
        foreach ($partes as $parte) {
            $parte = trim((string) $parte);
            if ($parte !== '' && ! isset($vistos[Str::lower($parte)])) {
                $vistos[Str::lower($parte)] = $parte;
            }
        }

        return $vistos === [] ? null : implode($separador, $vistos);
    }
}
