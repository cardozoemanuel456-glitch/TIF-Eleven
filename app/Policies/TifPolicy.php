<?php

namespace App\Policies;

use App\Enums\EstadoTif;
use App\Enums\Rol;
use App\Models\Tif;
use App\Models\User;

/**
 * Permisos del repositorio académico de TIF (SCRUM-34 a SCRUM-40).
 *  - Consulta: cualquier usuario activo con rol (alumnos, profesores y personal), solo lo publicado.
 *  - Gestión (registrar y editar): Administración y Preceptoría.
 *  - Revisión (aprobar, rechazar o retirar): Administración.
 */
class TifPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role !== null;
    }

    /** Un TIF no publicado solo lo ve quien gestiona el repositorio. */
    public function view(User $actor, Tif $tif): bool
    {
        return ($tif->estaPublicado() && $this->viewAny($actor)) || $this->gestionar($actor);
    }

    public function gestionar(User $actor): bool
    {
        return $actor->tieneRol(Rol::Administrador, Rol::Preceptor);
    }

    public function create(User $actor): bool
    {
        return $this->gestionar($actor);
    }

    public function update(User $actor, Tif $tif): bool
    {
        return $this->gestionar($actor);
    }

    public function revisar(User $actor): bool
    {
        return $actor->tieneRol(Rol::Administrador);
    }

    public function aprobar(User $actor, Tif $tif): bool
    {
        return $this->revisar($actor) && $tif->estado === EstadoTif::Pendiente;
    }

    /** Se rechaza un pendiente o se retira uno ya publicado, siempre con motivo. */
    public function rechazar(User $actor, Tif $tif): bool
    {
        return $this->revisar($actor)
            && in_array($tif->estado, [EstadoTif::Pendiente, EstadoTif::Publicado], true);
    }
}
