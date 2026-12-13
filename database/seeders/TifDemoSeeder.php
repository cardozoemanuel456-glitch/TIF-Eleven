<?php

namespace Database\Seeders;

use App\Enums\EstadoTif;
use App\Models\Tecnologia;
use App\Models\Tif;
use Illuminate\Database\Seeder;

/**
 * Trabajos de ejemplo para probar el repositorio de TIF en local.
 * No forma parte de DatabaseSeeder: se ejecuta a mano con
 * php artisan db:seed --class=TifDemoSeeder
 */
class TifDemoSeeder extends Seeder
{
    public function run(): void
    {
        $trabajos = [
            [
                'titulo' => 'Sistema de gestión de asistencia escolar',
                'descripcion' => "Aplicación web para registrar la asistencia diaria de los alumnos y generar reportes por curso.\nObjetivo: reducir el uso de planillas en papel y dar a preceptoría información en tiempo real.",
                'integrantes' => "María López\nJuan Pérez",
                'cohorte' => 2024,
                'tutor' => 'Laura Fernández',
                'palabras_clave' => 'asistencia, preceptoría, reportes',
                'repositorio_url' => 'https://github.com/ejemplo/asistencia-escolar',
                'documentacion_url' => 'https://ejemplo.github.io/asistencia-escolar',
                'estado' => EstadoTif::Publicado,
                'tecnologias' => ['Laravel', 'MySQL', 'Tailwind CSS'],
            ],
            [
                'titulo' => 'App móvil de turnos para el comedor',
                'descripcion' => 'Aplicación para reservar turnos en el comedor institucional y evitar aglomeraciones.',
                'integrantes' => "Sofía Gómez\nLucas Martínez\nValentina Ruiz",
                'cohorte' => 2023,
                'tutor' => 'Carlos Díaz',
                'palabras_clave' => 'turnos, comedor, móvil',
                'repositorio_url' => 'https://github.com/ejemplo/turnos-comedor',
                'documentacion_url' => null,
                'estado' => EstadoTif::Publicado,
                'tecnologias' => ['Flutter', 'Firebase'],
            ],
            [
                'titulo' => 'Biblioteca digital de apuntes',
                'descripcion' => 'Repositorio colaborativo de apuntes de cátedra con búsqueda por materia.',
                'integrantes' => 'Martín Sosa',
                'cohorte' => 2024,
                'tutor' => 'Laura Fernández',
                'palabras_clave' => 'apuntes, biblioteca, colaborativo',
                'repositorio_url' => null,
                'documentacion_url' => null,
                'estado' => EstadoTif::Publicado,
                'tecnologias' => ['React', 'Node.js', 'PostgreSQL'],
            ],
            [
                'titulo' => 'Monitor de consumo energético del edificio',
                'descripcion' => 'Prototipo con sensores para medir el consumo eléctrico por aula.',
                'integrantes' => "Camila Torres\nNicolás Herrera",
                'cohorte' => 2025,
                'tutor' => 'Carlos Díaz',
                'palabras_clave' => 'energía, IoT, sensores',
                'repositorio_url' => 'https://github.com/ejemplo/monitor-energia',
                'documentacion_url' => null,
                'estado' => EstadoTif::Pendiente,
                'tecnologias' => ['Arduino', 'Python'],
            ],
        ];

        foreach ($trabajos as $datos) {
            if (Tif::where('titulo', $datos['titulo'])->exists()) {
                continue;
            }

            $tecnologias = $datos['tecnologias'];
            $estado = $datos['estado'];
            unset($datos['tecnologias'], $datos['estado']);

            $tif = new Tif($datos);
            $tif->forceFill([
                'estado' => $estado,
                'revisado_en' => $estado === EstadoTif::Publicado ? now() : null,
                'publicado_en' => $estado === EstadoTif::Publicado ? now() : null,
            ])->save();

            $tif->tecnologias()->sync(
                collect($tecnologias)->map(fn (string $nombre) => Tecnologia::firstOrCreate(['nombre' => $nombre])->id)
            );
        }
    }
}
