<?php

namespace App\Models;

use App\Enums\EstadoSolicitudEdicion;
use App\Enums\EstadoTif;
use Database\Factories\TifFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Trabajo Integrador Final del repositorio académico (SCRUM-34 a SCRUM-40).
 * El estado y los datos de revisión se asignan con forceFill desde el servicio,
 * nunca desde un formulario.
 */
class Tif extends Model
{
    /** @use HasFactory<TifFactory> */
    use HasFactory;

    protected $fillable = [
        'titulo',
        'descripcion',
        'integrantes',
        'cohorte',
        'tutor',
        'palabras_clave',
        'repositorio_url',
        'documentacion_url',
    ];

    protected $attributes = [
        'estado' => 'pendiente',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoTif::class,
            'cohorte' => 'integer',
            'revisado_en' => 'datetime',
            'publicado_en' => 'datetime',
        ];
    }

    // ---------------------------------------------------------------- Relaciones

    public function tecnologias(): BelongsToMany
    {
        return $this->belongsToMany(Tecnologia::class)->orderBy('nombre');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function revisadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }

    public function solicitudesEdicion(): HasMany
    {
        return $this->hasMany(SolicitudEdicionTif::class)->latest('id');
    }

    // ------------------------------------------------------------------- Estado

    public function estaPublicado(): bool
    {
        return $this->estado === EstadoTif::Publicado;
    }

    /**
     * Pedido de edición más reciente en alguno de los estados dados, si existe.
     */
    public function solicitudEdicionEn(EstadoSolicitudEdicion ...$estados): ?SolicitudEdicionTif
    {
        return $this->solicitudesEdicion()
            ->whereIn('estado', array_map(fn (EstadoSolicitudEdicion $estado) => $estado->value, $estados))
            ->first();
    }

    // ----------------------------------------------------------------- Consultas

    /** Solo lo habilitado para consulta: aprobado y publicado. */
    public function scopePublicados(Builder $query): Builder
    {
        return $query->where('estado', EstadoTif::Publicado->value);
    }

    /** SCRUM-35 · Coincidencias en el título y en los campos descriptivos. */
    public function scopeBuscar(Builder $query, string $texto): Builder
    {
        $texto = trim($texto);
        if ($texto === '') {
            return $query;
        }

        $like = '%'.addcslashes($texto, '%_\\').'%';

        return $query->where(function (Builder $w) use ($like) {
            $w->where('titulo', 'like', $like)
                ->orWhere('descripcion', 'like', $like)
                ->orWhere('palabras_clave', 'like', $like)
                ->orWhere('integrantes', 'like', $like)
                ->orWhere('tutor', 'like', $like)
                ->orWhereHas('tecnologias', fn (Builder $t) => $t->where('nombre', 'like', $like));
        });
    }

    // ------------------------------------------------------------------- Enlaces

    /**
     * SCRUM-38 · Devuelve el enlace solo si es una dirección http(s) bien formada;
     * si no hay dato o no es válido, null (la ficha lo informa en lugar de enlazarlo).
     */
    public function enlace(string $campo): ?string
    {
        $url = trim((string) $this->getAttribute($campo));
        $esquema = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return $url !== ''
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array($esquema, ['http', 'https'], true)
                ? $url
                : null;
    }

    // -------------------------------------------------------------------- Listas

    /** @return array<int, string> */
    public function listaIntegrantes(): array
    {
        return self::separar($this->integrantes, "\n");
    }

    /** @return array<int, string> */
    public function listaPalabrasClave(): array
    {
        return self::separar($this->palabras_clave, ',');
    }

    /** @return array<int, string> */
    private static function separar(?string $valor, string $separador): array
    {
        $partes = array_map('trim', explode($separador, (string) $valor));

        return array_values(array_filter($partes, fn (string $v) => $v !== ''));
    }
}
