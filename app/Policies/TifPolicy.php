<?php

namespace App\Policies;

use App\Enums\AnioCursada;
use App\Enums\EstadoTif;
use App\Enums\Rol;
use App\Models\Tif;
use App\Models\User;

/**
 * Permisos del repositorio académico de TIF.
 *  - Carga y corrección: solo alumnos de segundo año, sobre su propio TIF.
 *  - Consulta: alumnos de segundo año y profesores, solo lo publicado.
 *  - Revisión (aprobar, rechazar o retirar): profesores.
 * Administración y Preceptoría no cargan ni revisan TIF.
 */
class TifPolicy
{
    public function viewAny(User $actor): bool
    {
        return $this->revisar($actor) || $this->esAlumnoDeSegundo($actor);
    }

    /**
     * Un TIF publicado lo ven quienes consultan el repositorio. Uno sin publicar
     * solo lo ven su autor y los profesores.
     */
    public function view(User $actor, Tif $tif): bool
    {
        if ($tif->estaPublicado()) {
            return $this->viewAny($actor);
        }

        return $this->seguimiento($actor, $tif);
    }

    /** Estado de revisión, motivo y acciones del TIF: su autor o un profesor. */
    public function seguimiento(User $actor, Tif $tif): bool
    {
        return $this->revisar($actor) || $this->esAutor($actor, $tif);
    }

    /** Bandeja de revisión: solo profesores. */
    public function gestionar(User $actor): bool
    {
        return $this->revisar($actor);
    }

    /** Cada alumno de segundo sube un único TIF: si ya tiene uno, lo corrige en lugar de crear otro. */
    public function create(User $actor): bool
    {
        return $this->esAlumnoDeSegundo($actor)
            && ! Tif::where('creado_por', $actor->id)->exists();
    }

    /** Un alumno corrige su TIF mientras esté pendiente o rechazado. */
    public function update(User $actor, Tif $tif): bool
    {
        return $this->esAutor($actor, $tif)
            && in_array($tif->estado, [EstadoTif::Pendiente, EstadoTif::Rechazado], true);
    }

    public function revisar(User $actor): bool
    {
        return $actor->tieneRol(Rol::Profesor);
    }

    public function aprobar(User $actor, Tif $tif): bool
    {
        return $this->revisar($actor) && $tif->estado === EstadoTif::Pendiente;
    }

    /** Se rechaza un pendiente con devolución, o se retira un publicado con motivo. */
    public function rechazar(User $actor, Tif $tif): bool
    {
        return $this->revisar($actor)
            && in_array($tif->estado, [EstadoTif::Pendiente, EstadoTif::Publicado], true);
    }

    private function esAlumnoDeSegundo(User $actor): bool
    {
        return $actor->tieneRol(Rol::Alumno) && $actor->anio_cursada === AnioCursada::Segundo;
    }

    private function esAutor(User $actor, Tif $tif): bool
    {
        return $tif->creado_por !== null && (int) $tif->creado_por === $actor->id;
    }
}
