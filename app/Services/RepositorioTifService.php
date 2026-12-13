<?php

namespace App\Services;

use App\Enums\EstadoSolicitudEdicion;
use App\Enums\EstadoTif;
use App\Models\SolicitudEdicionTif;
use App\Models\Tecnologia;
use App\Models\Tif;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * SCRUM-39 y SCRUM-40 · Registro, edición y revisión de TIF. Los controladores
 * validan y autorizan; acá vive la lógica. Los logs registran quién, qué y cuándo.
 */
class RepositorioTifService
{
    /**
     * Todo TIF nuevo queda pendiente de revisión: nada se publica sin aprobación.
     *
     * @param  array<string, mixed>  $datos
     * @param  array<int, string>  $tecnologias
     */
    public function registrar(array $datos, array $tecnologias, User $actor): Tif
    {
        $tif = DB::transaction(function () use ($datos, $tecnologias, $actor) {
            $tif = new Tif($datos);
            $tif->forceFill([
                'estado' => EstadoTif::Pendiente,
                'creado_por' => $actor->id,
                'actualizado_por' => $actor->id,
            ])->save();

            $tif->tecnologias()->sync($this->idsDeTecnologias($tecnologias));

            return $tif;
        });

        Log::info('tif.registrado', ['actor' => $actor->id, 'tif' => $tif->id]);

        return $tif;
    }

    /**
     * Los cambios se ven enseguida en la ficha. Un TIF rechazado o publicado que se corrige
     * vuelve a quedar pendiente para una nueva revisión. Si se corrige con una edición aprobada,
     * ese pedido queda usado.
     *
     * @param  array<string, mixed>  $datos
     * @param  array<int, string>  $tecnologias
     */
    public function actualizar(Tif $tif, array $datos, array $tecnologias, User $actor): void
    {
        DB::transaction(function () use ($tif, $datos, $tecnologias, $actor) {
            $edicionAprobada = $tif->solicitudEdicionEn(EstadoSolicitudEdicion::Aprobada);

            $tif->fill($datos)->forceFill(['actualizado_por' => $actor->id]);

            if ($tif->estado !== EstadoTif::Pendiente) {
                $tif->forceFill([
                    'estado' => EstadoTif::Pendiente,
                    'motivo_rechazo' => null,
                    'publicado_en' => null,
                ]);
            }

            $tif->save();
            $tif->tecnologias()->sync($this->idsDeTecnologias($tecnologias));

            $edicionAprobada?->forceFill(['estado' => EstadoSolicitudEdicion::Usada])->save();
        });

        Log::info('tif.actualizado', ['actor' => $actor->id, 'tif' => $tif->id]);
    }

    /** El autor de un TIF publicado pide poder editarlo. Queda a la espera de un profesor. */
    public function solicitarEdicion(Tif $tif, string $motivo, User $actor): void
    {
        $solicitud = new SolicitudEdicionTif(['motivo' => $motivo]);
        $solicitud->forceFill([
            'tif_id' => $tif->id,
            'solicitado_por' => $actor->id,
            'estado' => EstadoSolicitudEdicion::Pendiente,
        ])->save();

        Log::info('tif.edicion_solicitada', ['actor' => $actor->id, 'tif' => $tif->id]);
    }

    public function aprobarEdicion(Tif $tif, User $actor): void
    {
        $solicitud = $tif->solicitudEdicionEn(EstadoSolicitudEdicion::Pendiente);
        if ($solicitud === null) {
            return;
        }

        $solicitud->forceFill([
            'estado' => EstadoSolicitudEdicion::Aprobada,
            'resuelta_por' => $actor->id,
            'resuelta_en' => now(),
        ])->save();

        Log::info('tif.edicion_aprobada', ['actor' => $actor->id, 'tif' => $tif->id]);
    }

    public function rechazarEdicion(Tif $tif, string $motivo, User $actor): void
    {
        $solicitud = $tif->solicitudEdicionEn(EstadoSolicitudEdicion::Pendiente);
        if ($solicitud === null) {
            return;
        }

        $solicitud->forceFill([
            'estado' => EstadoSolicitudEdicion::Rechazada,
            'respuesta' => $motivo,
            'resuelta_por' => $actor->id,
            'resuelta_en' => now(),
        ])->save();

        Log::info('tif.edicion_rechazada', ['actor' => $actor->id, 'tif' => $tif->id]);
    }

    public function aprobar(Tif $tif, User $actor): void
    {
        $tif->forceFill([
            'estado' => EstadoTif::Publicado,
            'motivo_rechazo' => null,
            'revisado_por' => $actor->id,
            'revisado_en' => now(),
            'publicado_en' => now(),
        ])->save();

        Log::info('tif.aprobado', ['actor' => $actor->id, 'tif' => $tif->id]);
    }

    /** Rechazar un pendiente o retirar uno publicado: deja de estar disponible para consulta. */
    public function rechazar(Tif $tif, string $motivo, User $actor): void
    {
        $tif->forceFill([
            'estado' => EstadoTif::Rechazado,
            'motivo_rechazo' => $motivo,
            'revisado_por' => $actor->id,
            'revisado_en' => now(),
            'publicado_en' => null,
        ])->save();

        Log::info('tif.rechazado', ['actor' => $actor->id, 'tif' => $tif->id]);
    }

    /**
     * Reutiliza las tecnologías ya cargadas (sin distinguir mayúsculas) y crea las nuevas.
     *
     * @param  array<int, string>  $nombres
     * @return array<int, int>
     */
    private function idsDeTecnologias(array $nombres): array
    {
        return collect($nombres)
            ->map(function (string $nombre) {
                $existente = Tecnologia::whereRaw('lower(nombre) = ?', [Str::lower($nombre)])->first();

                return ($existente ?? Tecnologia::create(['nombre' => $nombre]))->id;
            })
            ->unique()
            ->values()
            ->all();
    }
}
