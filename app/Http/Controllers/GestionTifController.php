<?php

namespace App\Http\Controllers;

use App\Enums\EstadoSolicitudEdicion;
use App\Enums\EstadoTif;
use App\Http\Requests\Tif\GuardarTifRequest;
use App\Http\Requests\Tif\RechazarSolicitudEdicionRequest;
use App\Http\Requests\Tif\RechazarTifRequest;
use App\Http\Requests\Tif\SolicitarEdicionTifRequest;
use App\Models\Tif;
use App\Services\RepositorioTifService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * SCRUM-39 y SCRUM-40 · Gestión y revisión del repositorio de TIF.
 * Cada acción pasa por TifPolicy: aunque se escriba la URL, sin permiso hay 403.
 */
class GestionTifController extends Controller
{
    /** Lleva al alumno a su único TIF: si todavía no subió ninguno, a la pantalla de carga. */
    public function miTif(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', Tif::class);

        $tif = Tif::where('creado_por', $request->user()->id)->first();

        if ($tif) {
            return redirect()->route('tif.show', ['tif' => $tif, 'desde' => 'gestion']);
        }

        return Gate::allows('create', Tif::class)
            ? redirect()->route('tif.create')
            : redirect()->route('tif.index');
    }

    /** Todos los trabajos, con los pendientes de revisión primero. */
    public function index(Request $request): View
    {
        Gate::authorize('gestionar', Tif::class);

        $q = trim((string) $request->query('q', ''));
        $estado = EstadoTif::tryFrom((string) $request->query('estado', ''));

        $tifs = Tif::query()
            ->buscar($q)
            ->when($estado, fn (Builder $c, EstadoTif $e) => $c->where('estado', $e->value))
            ->withExists(['solicitudesEdicion as pide_edicion' => fn (Builder $c) => $c->where('estado', EstadoSolicitudEdicion::Pendiente->value)])
            ->orderByRaw("case estado when 'pendiente' then 0 when 'rechazado' then 1 else 2 end")
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('tif.gestion.index', [
            'tifs' => $tifs,
            'q' => $q,
            'estado' => $estado?->value ?? '',
            'estados' => EstadoTif::cases(),
            'pendientes' => Tif::where('estado', EstadoTif::Pendiente->value)->count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Tif::class);

        return view('tif.gestion.create', ['tif' => new Tif]);
    }

    public function store(GuardarTifRequest $request, RepositorioTifService $servicio): RedirectResponse
    {
        $tif = $servicio->registrar($request->datosDelTif(), $request->tecnologias(), $request->user());

        return redirect()->route('tif.show', ['tif' => $tif, 'desde' => 'gestion'])
            ->with('estado', 'El TIF se registró y quedó pendiente de revisión.');
    }

    public function edit(Tif $tif): View
    {
        Gate::authorize('update', $tif);

        return view('tif.gestion.edit', ['tif' => $tif->load('tecnologias')]);
    }

    public function update(GuardarTifRequest $request, Tif $tif, RepositorioTifService $servicio): RedirectResponse
    {
        $requiereRevision = $tif->estado !== EstadoTif::Pendiente;
        $servicio->actualizar($tif, $request->datosDelTif(), $request->tecnologias(), $request->user());

        return redirect()->route('tif.show', ['tif' => $tif, 'desde' => 'gestion'])
            ->with('estado', $requiereRevision
                ? 'Se guardaron los cambios y el TIF volvió a quedar pendiente de revisión.'
                : 'Se guardaron los cambios del TIF.');
    }

    public function aprobar(Request $request, Tif $tif, RepositorioTifService $servicio): RedirectResponse
    {
        Gate::authorize('aprobar', $tif);
        $servicio->aprobar($tif, $request->user());

        return back()->with('estado', 'El TIF fue aprobado y ya está publicado en el repositorio.');
    }

    public function rechazar(RechazarTifRequest $request, Tif $tif, RepositorioTifService $servicio): RedirectResponse
    {
        $estabaPublicado = $tif->estaPublicado();
        $servicio->rechazar($tif, $request->validated('motivo'), $request->user());

        return back()->with('estado', $estabaPublicado
            ? 'El TIF se retiró del repositorio y quedó como rechazado.'
            : 'El TIF fue rechazado. El motivo queda registrado en su ficha.');
    }

    /** El autor de un TIF publicado pide poder editarlo. */
    public function solicitarEdicion(SolicitarEdicionTifRequest $request, Tif $tif, RepositorioTifService $servicio): RedirectResponse
    {
        $servicio->solicitarEdicion($tif, $request->validated('motivo'), $request->user());

        return back()->with('estado', 'Pediste la edición del TIF. Un profesor va a responder tu pedido.');
    }

    public function aprobarEdicion(Request $request, Tif $tif, RepositorioTifService $servicio): RedirectResponse
    {
        Gate::authorize('aprobarEdicion', $tif);
        $servicio->aprobarEdicion($tif, $request->user());

        return back()->with('estado', 'Aprobaste la edición. El alumno ya puede editar el TIF una vez.');
    }

    public function rechazarEdicion(RechazarSolicitudEdicionRequest $request, Tif $tif, RepositorioTifService $servicio): RedirectResponse
    {
        $servicio->rechazarEdicion($tif, $request->validated('motivo'), $request->user());

        return back()->with('estado', 'Rechazaste el pedido de edición. La devolución quedó en la ficha.');
    }
}
