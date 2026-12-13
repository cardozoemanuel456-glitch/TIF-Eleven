<?php

namespace App\Http\Controllers;

use App\Models\Tecnologia;
use App\Models\Tif;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * SCRUM-34 a SCRUM-38 · Consulta del repositorio académico de TIF.
 * Alumnos, profesores y personal ven solo los trabajos aprobados y publicados.
 */
class TifController extends Controller
{
    /** Parámetros del listado que se conservan al ir a una ficha y volver. */
    public const PARAMETROS_DEL_LISTADO = ['q', 'cohorte', 'tecnologia', 'tutor', 'page'];

    /** SCRUM-34, 35 y 36 · Listado con búsqueda y filtros combinables. */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Tif::class);

        $q = trim((string) $request->query('q', ''));
        $cohorte = ctype_digit((string) $request->query('cohorte')) ? (int) $request->query('cohorte') : null;
        $tecnologia = ctype_digit((string) $request->query('tecnologia')) ? (int) $request->query('tecnologia') : null;
        $tutor = trim((string) $request->query('tutor', ''));

        $tifs = Tif::publicados()
            ->with('tecnologias')
            ->buscar($q)
            ->when($cohorte, fn (Builder $c, int $v) => $c->where('cohorte', $v))
            ->when($tecnologia, fn (Builder $c, int $v) => $c->whereHas('tecnologias', fn (Builder $t) => $t->whereKey($v)))
            ->when($tutor !== '', fn (Builder $c) => $c->where('tutor', $tutor))
            ->orderByDesc('cohorte')
            ->orderBy('titulo')
            ->paginate(12)
            ->withQueryString();

        return view('tif.index', [
            'tifs' => $tifs,
            'q' => $q,
            'cohorte' => $cohorte,
            'tecnologia' => $tecnologia,
            'tutor' => $tutor,
            'hayFiltros' => $q !== '' || $cohorte || $tecnologia || $tutor !== '',
            'hayPublicados' => Tif::publicados()->exists(),
            // Las opciones salen solo de lo publicado: un filtro nunca revela trabajos no habilitados.
            'cohortes' => Tif::publicados()->whereNotNull('cohorte')->distinct()->orderByDesc('cohorte')->pluck('cohorte'),
            'tecnologias' => Tecnologia::whereHas('tifs', fn (Builder $t) => $t->publicados())->orderBy('nombre')->get(['id', 'nombre']),
            'tutores' => Tif::publicados()->whereNotNull('tutor')->distinct()->orderBy('tutor')->pluck('tutor'),
            'parametros' => $request->only(self::PARAMETROS_DEL_LISTADO),
        ]);
    }

    /** SCRUM-37 y SCRUM-38 · Ficha detallada con sus enlaces. */
    public function show(Request $request, Tif $tif): View
    {
        Gate::authorize('view', $tif);

        $desdeGestion = $request->query('desde') === 'gestion' && $request->user()->can('gestionar', Tif::class);

        return view('tif.show', [
            'tif' => $tif->load(['tecnologias', 'revisadoPor']),
            'volver' => $desdeGestion
                ? route('tif.gestion.index')
                : route('tif.index', $request->only(self::PARAMETROS_DEL_LISTADO)),
            'textoVolver' => $desdeGestion ? 'Volver a la gestión' : 'Volver al listado',
        ]);
    }
}
