<?php

namespace App\Enums;

/**
 * SCRUM-40 · Ciclo de revisión de un TIF. Solo los publicados forman parte del
 * repositorio consultable; los pendientes y los rechazados los ve únicamente
 * quien gestiona el repositorio.
 */
enum EstadoTif: string
{
    case Pendiente = 'pendiente';
    case Publicado = 'publicado';
    case Rechazado = 'rechazado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente de revisión',
            self::Publicado => 'Aprobado y publicado',
            self::Rechazado => 'Rechazado',
        };
    }

    /** Clases de Tailwind para la etiqueta de estado. */
    public function color(): string
    {
        return match ($this) {
            self::Pendiente => 'bg-amber-100 text-amber-800',
            self::Publicado => 'bg-green-100 text-green-800',
            self::Rechazado => 'bg-red-100 text-red-800',
        };
    }
}
