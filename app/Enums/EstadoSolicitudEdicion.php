<?php

namespace App\Enums;

/**
 * Ciclo de un pedido de edición de un TIF publicado. Solo puede haber un pedido
 * abierto (pendiente o aprobado) por TIF. Aprobado, el alumno edita una vez; al guardar, queda usado.
 */
enum EstadoSolicitudEdicion: string
{
    case Pendiente = 'pendiente';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';
    case Usada = 'usada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Esperando respuesta',
            self::Aprobada => 'Aprobada',
            self::Rechazada => 'Rechazada',
            self::Usada => 'Usada',
        };
    }
}
