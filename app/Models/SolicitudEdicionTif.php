<?php

namespace App\Models;

use App\Enums\EstadoSolicitudEdicion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pedido de un alumno para editar su TIF publicado. Lo asigna el servicio, nunca un formulario directo.
 */
class SolicitudEdicionTif extends Model
{
    protected $table = 'solicitudes_edicion_tif';

    protected $fillable = [
        'motivo',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoSolicitudEdicion::class,
            'resuelta_en' => 'datetime',
        ];
    }

    public function tif(): BelongsTo
    {
        return $this->belongsTo(Tif::class);
    }

    public function solicitadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitado_por');
    }

    public function resueltaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelta_por');
    }
}
