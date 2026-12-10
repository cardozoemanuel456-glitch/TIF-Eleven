<?php

namespace Database\Factories;

use App\Enums\EstadoTif;
use App\Models\Tecnologia;
use App\Models\Tif;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tif>
 */
class TifFactory extends Factory
{
    protected $model = Tif::class;

    public function definition(): array
    {
        return [
            'titulo' => fake()->unique()->sentence(5),
            'descripcion' => fake()->paragraph(),
            'integrantes' => fake()->name()."\n".fake()->name(),
            'cohorte' => fake()->numberBetween(2020, 2025),
            'tutor' => fake()->name(),
            'palabras_clave' => implode(', ', fake()->words(3)),
            'repositorio_url' => 'https://github.com/eleven/'.fake()->slug(2),
            'documentacion_url' => null,
            'estado' => EstadoTif::Pendiente,
        ];
    }

    public function publicado(): static
    {
        return $this->state(fn () => [
            'estado' => EstadoTif::Publicado,
            'revisado_en' => now(),
            'publicado_en' => now(),
        ]);
    }

    public function rechazado(string $motivo = 'Faltan datos.'): static
    {
        return $this->state(fn () => [
            'estado' => EstadoTif::Rechazado,
            'motivo_rechazo' => $motivo,
            'revisado_en' => now(),
        ]);
    }

    /**
     * @param  array<int, string>  $nombres
     */
    public function conTecnologias(array $nombres): static
    {
        return $this->afterCreating(function (Tif $tif) use ($nombres) {
            $ids = collect($nombres)->map(fn (string $nombre) => Tecnologia::firstOrCreate(['nombre' => $nombre])->id);
            $tif->tecnologias()->sync($ids);
        });
    }
}
