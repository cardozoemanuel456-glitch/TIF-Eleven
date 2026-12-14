<?php

namespace App\Http\Controllers\Calendario;

use App\Http\Controllers\Controller;
use App\Models\Aviso;
use App\Models\AvisoLectura;
use App\Services\CalendarioAvisosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AvisoController extends Controller
{
    public function __construct(private readonly CalendarioAvisosService $servicio) {}

    /**
     * M2-08: listado paginado de 10 en 10, del más reciente al más antiguo,
     * con visibilidad por año, buscador, filtro de no leídos y marca de lectura.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Aviso::class);

        $usuario = $request->user()->loadMissing('role');
        $filtroAnio = $usuario->esPersonal() ? (string) $request->query('anio', '') : '';
        $q = trim((string) $request->query('q', ''));
        $soloSinLeer = $request->boolean('sin_leer');

        $sinLeerTotal = Aviso::query()
            ->publicados()
            ->visiblesPara($usuario)
            ->whereDoesntHave('lecturas', fn ($lectura) => $lectura->where('user_id', $usuario->id))
            ->count();

        $avisos = Aviso::query()
            ->publicados()
            ->visiblesPara($usuario)
            ->when($usuario->esPersonal(), fn ($query) => $query->filtrarAnio($filtroAnio))
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w
                    ->where('titulo', 'like', $like)
                    ->orWhere('contenido', 'like', $like));
            })
            ->when($soloSinLeer, fn ($query) => $query->whereDoesntHave('lecturas', fn ($lectura) => $lectura->where('user_id', $usuario->id)))
            ->with(['autor', 'evento'])
            ->orderByDesc('fijado')
            ->orderByDesc('publicado_en')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $leidosIds = AvisoLectura::query()
            ->where('user_id', $usuario->id)
            ->whereIn('aviso_id', $avisos->pluck('id'))
            ->pluck('aviso_id')
            ->flip();

        $puedeGestionar = $usuario->can('gestionar', Aviso::class);
        $noPublicadosCount = $puedeGestionar
            ? Aviso::whereNull('publicado_en')->count()
            : 0;

        return view('avisos.index', [
            'usuario' => $usuario,
            'avisos' => $avisos,
            'leidosIds' => $leidosIds,
            'filtroAnio' => $filtroAnio,
            'q' => $q,
            'soloSinLeer' => $soloSinLeer,
            'sinLeerTotal' => $sinLeerTotal,
            'puedeGestionar' => $puedeGestionar,
            'noPublicadosCount' => $noPublicadosCount,
        ]);
    }

    public function marcarTodosComoLeidos(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', Aviso::class);

        $usuario = $request->user()->loadMissing('role');
        $marcados = $this->servicio->marcarTodosLosAvisosComoLeidos($usuario);

        $mensaje = $marcados > 0
            ? 'Todos los avisos se marcaron como leídos.'
            : 'No tenías avisos pendientes de lectura.';

        return back()->with('estado', $mensaje);
    }

    public function show(Request $request, Aviso $aviso): View
    {
        Gate::authorize('view', $aviso);

        $usuario = $request->user()->loadMissing('role');

        if ($aviso->estaPublicado()) {
            $this->servicio->marcarAvisoComoLeido($aviso, $usuario);
        }

        return view('avisos.show', [
            'usuario' => $usuario,
            'aviso' => $aviso->loadMissing(['autor', 'evento']),
            'puedeGestionar' => $usuario->can('gestionar', Aviso::class),
        ]);
    }
}
