@extends('layouts.app')

@section('titulo', 'Calendario académico · Eleven')

@push('estilos')
    <style>
        .fc {
            --fc-border-color: #e2e8f0;
            --fc-button-bg-color: #ffffff;
            --fc-button-border-color: #cbd5e1;
            --fc-button-text-color: #1e293b;
            --fc-button-hover-bg-color: #f8fafc;
            --fc-button-hover-border-color: #94a3b8;
            --fc-button-active-bg-color: #1F4E8C;
            --fc-button-active-border-color: #1F4E8C;
            --fc-today-bg-color: #eff6ff;
            font-family: inherit;
            max-width: 100%;
        }
        .fc .fc-header-toolbar {
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .fc .fc-button {
            white-space: nowrap;
        }
        .fc .fc-button-primary:not(:disabled).fc-button-active,
        .fc .fc-button-primary:not(:disabled):active {
            color: #ffffff;
        }
        .fc .fc-toolbar-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #0f172a;
            text-transform: capitalize;
        }
        .fc .fc-col-header-cell-cushion {
            padding: 0.5rem 0.25rem;
            font-size: 0.8rem;
            font-weight: 600;
            color: #334155;
            text-transform: capitalize;
        }
        .fc .fc-daygrid-event {
            border-radius: 0.375rem;
            padding: 1px 5px;
            font-size: 0.75rem;
            font-weight: 500;
            cursor: pointer;
        }
        .fc .fc-list-event {
            cursor: pointer;
        }
        html.dark .fc {
            --fc-border-color: #334155;
            --fc-page-bg-color: #1e293b;
            --fc-neutral-bg-color: #0f172a;
            --fc-list-event-hover-bg-color: #334155;
            --fc-button-bg-color: #0f172a;
            --fc-button-border-color: #475569;
            --fc-button-text-color: #e2e8f0;
            --fc-button-hover-bg-color: #334155;
            --fc-button-hover-border-color: #64748b;
            --fc-button-active-bg-color: #1F4E8C;
            --fc-button-active-border-color: #1F4E8C;
            --fc-today-bg-color: rgba(37, 99, 235, 0.18);
        }
        html.dark .fc .fc-toolbar-title,
        html.dark .fc .fc-col-header-cell-cushion,
        html.dark .fc .fc-daygrid-day-number,
        html.dark .fc .fc-list-day-text,
        html.dark .fc .fc-list-day-side-text {
            color: #e2e8f0;
        }
        html.dark .fc .fc-theme-standard .fc-list-day-cushion,
        html.dark .fc-theme-standard .fc-list-day-cushion {
            background-color: #0f172a;
        }
        .fc .fc-daygrid-day {
            transition: background-color 150ms ease;
        }
        .fc .fc-daygrid-day:hover {
            background-color: #f1f5f9;
        }
        html.dark .fc .fc-daygrid-day:hover {
            background-color: rgba(51, 65, 85, 0.45);
        }
        .fc-puede-crear .fc-daygrid-day {
            cursor: pointer;
        }
        .fc-puede-crear .fc-daygrid-day-frame {
            position: relative;
        }
        .fc-puede-crear .fc-daygrid-day-frame::before {
            content: '+';
            position: absolute;
            top: 6px;
            left: 6px;
            width: 20px;
            height: 20px;
            border-radius: 0.375rem;
            background-color: #1F4E8C;
            color: #ffffff;
            font-size: 0.85rem;
            font-weight: 600;
            line-height: 18px;
            text-align: center;
            opacity: 0;
            transform: scale(0.85);
            transition: opacity 150ms ease, transform 150ms ease;
            pointer-events: none;
            z-index: 4;
        }
        .fc-puede-crear .fc-daygrid-day:hover .fc-daygrid-day-frame::before {
            opacity: 0.9;
            transform: scale(1);
        }
        @media (max-width: 767px) {
            #calendario-eleven {
                min-height: 360px;
            }
            .fc .fc-header-toolbar {
                flex-wrap: wrap;
                gap: 0.5rem;
                margin-bottom: 1rem;
            }
            .fc .fc-header-toolbar .fc-toolbar-chunk:nth-child(2) {
                order: -1;
                flex: 1 0 100%;
                text-align: center;
            }
            .fc .fc-header-toolbar .fc-toolbar-chunk:nth-child(1),
            .fc .fc-header-toolbar .fc-toolbar-chunk:nth-child(3) {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.35rem;
                max-width: 100%;
            }
            .fc .fc-header-toolbar .fc-toolbar-chunk:nth-child(3) {
                margin-left: auto;
            }
            .fc .fc-toolbar-title {
                font-size: 1.1rem;
                line-height: 1.3;
            }
            .fc .fc-button {
                padding: 0.35rem 0.6rem;
                font-size: 0.8125rem;
                line-height: 1.25;
                white-space: nowrap;
            }
            .fc .fc-col-header-cell-cushion {
                padding: 0.35rem 0.125rem;
                font-size: 0.72rem;
            }
            .fc .fc-daygrid-day-number {
                font-size: 0.75rem;
                padding: 2px 4px;
            }
            .fc .fc-daygrid-event {
                font-size: 0.7rem;
                padding: 1px 3px;
            }
        }
    </style>
@endpush

@section('contenido')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Calendario académico</h1>
            <p class="mt-1 text-sm text-slate-600">
                @if ($usuario->esAlumno())
                    Fechas institucionales generales
                    @if ($usuario->anio_cursada) y de {{ $usuario->anio_cursada->etiqueta() }} @endif
                @else
                    Fechas académicas generales y por año de cursada
                @endif
            </p>
        </div>

        @if ($puedeGestionar)
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('gestion.eventos.index') }}"
                   class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Listado de eventos
                </a>
                <a href="{{ route('gestion.eventos.create') }}"
                   class="rounded-lg bg-[#1F4E8C] px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-[#12263F]">
                    Nuevo evento
                </a>
            </div>
        @endif
    </div>

    {{-- Filtros de visualización (M2-02 y M2-03) --}}
    <form id="form-filtros-calendario" method="GET" action="{{ route('calendario.index') }}"
          class="mb-5 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm sm:p-4">
        @if ($usuario->esPersonal())
            <div class="w-full sm:w-auto">
                <label for="filtro-anio" class="block text-xs font-medium text-slate-600">Año</label>
                <select id="filtro-anio" name="anio" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm sm:w-auto">
                    <option value="" @selected($filtroAnio === '')>Todos</option>
                    <option value="general" @selected($filtroAnio === 'general')>Solo generales</option>
                    @foreach (\App\Enums\AnioCursada::cases() as $anioCaso)
                        <option value="{{ $anioCaso->value }}" @selected($filtroAnio === (string) $anioCaso->value)>
                            {{ $anioCaso->etiqueta() }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="w-full sm:w-auto">
            <label for="filtro-tipo" class="block text-xs font-medium text-slate-600">Tipo de fecha</label>
            <select id="filtro-tipo" name="tipo" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm sm:w-auto">
                <option value="" @selected($filtroTipo === '')>Todos los tipos</option>
                @foreach ($tipos as $tipoCaso)
                    <option value="{{ $tipoCaso->value }}" @selected($filtroTipo === $tipoCaso->value)>
                        {{ $tipoCaso->etiqueta() }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="w-full rounded-md bg-[#1F4E8C] px-4 py-1.5 text-sm font-medium text-white hover:bg-[#12263F] sm:w-auto">
            Filtrar
        </button>

        <a id="btn-limpiar-filtros-calendario"
           href="{{ route('calendario.index') }}"
           class="px-2 py-1.5 text-sm text-slate-600 underline {{ ($filtroAnio !== '' || $filtroTipo !== '') ? '' : 'hidden' }}">Limpiar</a>
    </form>

    {{-- Tarjeta principal del calendario (Maqueta 12) --}}
    <div class="grid gap-6 overflow-hidden rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm sm:p-5 lg:grid-cols-3 md:p-7">
        <div class="lg:col-span-2 min-w-0">
            <div id="calendario-eleven" class="min-h-[520px]{{ $puedeGestionar ? ' fc-puede-crear' : '' }}"></div>
            <p class="mt-3 text-xs text-slate-500">
                Los tipos se distinguen por color y por rótulo: feriado, receso, inicio y fin de clases, parcial, mesa de examen. Sin año elegido, el evento es general.
            </p>
        </div>

        <aside class="flex flex-col gap-6 border-t border-slate-100 pt-5 lg:border-l lg:border-t-0 lg:pl-6 lg:pt-0">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Próximas fechas</h2>
                <div id="contenedor-proximos-eventos">
                    @if ($proximosEventos->isEmpty())
                        <p class="mt-2 text-sm text-slate-600">No hay eventos vigentes con los filtros actuales.</p>
                    @else
                        <ul class="mt-3 space-y-3">
                            @foreach ($proximosEventos as $ev)
                                <li>
                                    <button type="button"
                                            data-evento-lateral="{{ json_encode([
                                                'titulo' => $ev->titulo,
                                                'tipo_etiqueta' => $ev->tipo->etiqueta(),
                                                'clases_badge' => $ev->tipo->clasesBadge(),
                                                'color' => $ev->tipo->color(),
                                                'destinatario' => $ev->etiquetaDestinatario(),
                                                'descripcion' => $ev->descripcion ?? '',
                                                'rango_fechas' => $ev->rangoFechasTexto(),
                                                'puede_gestionar' => $puedeGestionar,
                                                'url_editar' => $puedeGestionar ? route('gestion.eventos.edit', $ev) : null,
                                                'url_eliminar' => $puedeGestionar ? route('gestion.eventos.destroy', $ev) : null,
                                            ]) }}"
                                            class="flex w-full items-start gap-3 rounded-lg p-2 text-left transition hover:bg-slate-50">
                                        <span class="mt-1.5 h-3 w-3 shrink-0 rounded-full"
                                              style="background-color: {{ $ev->tipo->color() }}"></span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-medium text-slate-900">{{ $ev->titulo }}</p>
                                            <p class="text-xs text-slate-600">
                                                {{ $ev->tipo->etiqueta() }} · {{ $ev->rangoFechasTexto() }}
                                            </p>
                                            <p class="text-[11px] text-slate-500">{{ $ev->etiquetaDestinatario() }}</p>
                                        </div>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Leyenda de colores</h2>
                    <a href="{{ route('configuracion.index') }}" class="text-xs font-medium text-[#1F4E8C] underline">
                        Personalizar
                    </a>
                </div>
                <ul class="mt-2.5 grid grid-cols-2 gap-2 text-xs text-slate-700">
                    @foreach ($tipos as $tipoCaso)
                        <li class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $tipoCaso->color() }}"></span>
                            <span>{{ $tipoCaso->etiqueta() }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </aside>
    </div>

    {{-- Modal de detalle del evento --}}
    <div id="modal-evento" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
        <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl border border-slate-200 bg-white p-5 shadow-xl sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span id="modal-evento-tipo" class="inline-block rounded-full border px-2.5 py-0.5 text-xs font-medium"></span>
                    <h3 id="modal-evento-titulo" class="mt-2 text-lg font-semibold text-slate-900"></h3>
                </div>
                <button type="button" id="cerrar-modal-evento" aria-label="Cerrar" class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    ✕
                </button>
            </div>

            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex gap-2">
                    <dt class="font-medium text-slate-600">Fecha:</dt>
                    <dd id="modal-evento-fecha" class="text-slate-900"></dd>
                </div>
                <div class="flex gap-2">
                    <dt class="font-medium text-slate-600">Destinatario:</dt>
                    <dd id="modal-evento-destinatario" class="text-slate-900"></dd>
                </div>
                <div id="modal-evento-descripcion-bloque" class="pt-2">
                    <dt class="font-medium text-slate-600">Descripción:</dt>
                    <dd id="modal-evento-descripcion" class="mt-1 whitespace-pre-line rounded-md bg-slate-50 p-3 text-slate-800"></dd>
                </div>
            </dl>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                <div id="modal-evento-acciones" class="hidden items-center gap-3">
                    <a id="modal-evento-editar" href="#" class="rounded-md bg-[#1F4E8C] px-3.5 py-2 text-sm font-medium text-white hover:bg-[#12263F]">
                        Editar
                    </a>
                    <form id="modal-evento-eliminar-form" method="POST" action="#"
                          onsubmit="return confirm('¿Seguro que querés eliminar este evento del calendario?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-md border border-red-300 bg-white px-3.5 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                            Eliminar
                        </button>
                    </form>
                </div>
                <button type="button" id="cerrar-modal-evento-pie" class="ml-auto rounded-md border border-slate-300 bg-white px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/es.global.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const contenedor = document.getElementById('calendario-eleven');
            const modal = document.getElementById('modal-evento');
            const endpointBase = @json(route('calendario.eventos'));
            const urlCalendario = @json(route('calendario.index'));
            const urlCrearEvento = @json($puedeGestionar ? route('gestion.eventos.create') : null);
            const formFiltros = document.getElementById('form-filtros-calendario');
            const selectAnio = document.getElementById('filtro-anio');
            const selectTipo = document.getElementById('filtro-tipo');
            const btnLimpiar = document.getElementById('btn-limpiar-filtros-calendario');
            const contenedorProximos = document.getElementById('contenedor-proximos-eventos');
            let calendario = null;

            function abrirModalEvento(props) {
                document.getElementById('modal-evento-titulo').textContent = props.titulo || '';
                const badge = document.getElementById('modal-evento-tipo');
                badge.textContent = props.tipo_etiqueta || 'Evento';
                badge.className = 'inline-block rounded-full border px-2.5 py-0.5 text-xs font-medium ' + (props.clases_badge || 'bg-slate-100 text-slate-800 border-slate-200');

                document.getElementById('modal-evento-fecha').textContent = props.rango_fechas || '';
                document.getElementById('modal-evento-destinatario').textContent = props.destinatario || 'General';

                const bloqueDesc = document.getElementById('modal-evento-descripcion-bloque');
                const textoDesc = document.getElementById('modal-evento-descripcion');
                if (props.descripcion && props.descripcion.trim() !== '') {
                    textoDesc.textContent = props.descripcion;
                    bloqueDesc.classList.remove('hidden');
                } else {
                    textoDesc.textContent = '';
                    bloqueDesc.classList.add('hidden');
                }

                const acciones = document.getElementById('modal-evento-acciones');
                if (props.puede_gestionar && props.url_editar && props.url_eliminar) {
                    document.getElementById('modal-evento-editar').setAttribute('href', props.url_editar);
                    document.getElementById('modal-evento-eliminar-form').setAttribute('action', props.url_eliminar);
                    acciones.classList.remove('hidden');
                    acciones.classList.add('flex');
                } else {
                    acciones.classList.add('hidden');
                    acciones.classList.remove('flex');
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }

            function cerrarModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }

            document.getElementById('cerrar-modal-evento').addEventListener('click', cerrarModal);
            document.getElementById('cerrar-modal-evento-pie').addEventListener('click', cerrarModal);
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    cerrarModal();
                }
            });

            function vincularBotonesLaterales(raiz) {
                raiz.querySelectorAll('[data-evento-lateral]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        try {
                            abrirModalEvento(JSON.parse(btn.getAttribute('data-evento-lateral')));
                        } catch (_) {}
                    });
                });
            }

            function renderizarProximosEventos(proximos) {
                if (!contenedorProximos) {
                    return;
                }

                contenedorProximos.innerHTML = '';

                if (!Array.isArray(proximos) || proximos.length === 0) {
                    const vacio = document.createElement('p');
                    vacio.className = 'mt-2 text-sm text-slate-600';
                    vacio.textContent = 'No hay eventos vigentes con los filtros actuales.';
                    contenedorProximos.appendChild(vacio);
                    return;
                }

                const lista = document.createElement('ul');
                lista.className = 'mt-3 space-y-3';

                proximos.forEach(function (ev) {
                    const item = document.createElement('li');
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'flex w-full items-start gap-3 rounded-lg p-2 text-left transition hover:bg-slate-50';
                    btn.addEventListener('click', function () {
                        abrirModalEvento(ev);
                    });

                    const punto = document.createElement('span');
                    punto.className = 'mt-1.5 h-3 w-3 shrink-0 rounded-full';
                    punto.style.backgroundColor = ev.color || '#475569';

                    const cuerpo = document.createElement('div');
                    cuerpo.className = 'min-w-0 flex-1';

                    const titulo = document.createElement('p');
                    titulo.className = 'truncate text-sm font-medium text-slate-900';
                    titulo.textContent = ev.titulo || '';

                    const detalle = document.createElement('p');
                    detalle.className = 'text-xs text-slate-600';
                    detalle.textContent = (ev.tipo_etiqueta || '') + ' · ' + (ev.rango_fechas || '');

                    const destino = document.createElement('p');
                    destino.className = 'text-[11px] text-slate-500';
                    destino.textContent = ev.destinatario || 'General';

                    cuerpo.appendChild(titulo);
                    cuerpo.appendChild(detalle);
                    cuerpo.appendChild(destino);
                    btn.appendChild(punto);
                    btn.appendChild(cuerpo);
                    item.appendChild(btn);
                    lista.appendChild(item);
                });

                contenedorProximos.appendChild(lista);
            }

            function actualizarProximosEventos(params) {
                if (!contenedorProximos) {
                    return;
                }

                const qs = params.toString();
                fetch(urlCalendario + (qs ? '?' + qs : ''), {
                    headers: { 'Accept': 'application/json' },
                })
                    .then(function (resp) {
                        if (!resp.ok) {
                            throw new Error('Error al actualizar próximos eventos');
                        }
                        return resp.json();
                    })
                    .then(function (datos) {
                        renderizarProximosEventos(datos.proximos);
                    })
                    .catch(function () {});
            }

            function aplicarFiltrosEnVivo() {
                const params = new URLSearchParams();
                if (selectAnio && selectAnio.value) {
                    params.set('anio', selectAnio.value);
                }
                if (selectTipo && selectTipo.value) {
                    params.set('tipo', selectTipo.value);
                }

                const qs = params.toString();
                window.history.replaceState({}, '', urlCalendario + (qs ? '?' + qs : ''));

                if (btnLimpiar) {
                    btnLimpiar.classList.toggle('hidden', qs === '');
                }

                if (calendario) {
                    calendario.refetchEvents();
                }

                actualizarProximosEventos(params);
            }

            vincularBotonesLaterales(document);

            if (selectAnio) {
                selectAnio.addEventListener('change', aplicarFiltrosEnVivo);
            }
            if (selectTipo) {
                selectTipo.addEventListener('change', aplicarFiltrosEnVivo);
            }
            if (formFiltros) {
                formFiltros.addEventListener('submit', function (e) {
                    e.preventDefault();
                    aplicarFiltrosEnVivo();
                });
            }
            if (btnLimpiar) {
                btnLimpiar.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (selectAnio) {
                        selectAnio.value = '';
                    }
                    if (selectTipo) {
                        selectTipo.value = '';
                    }
                    aplicarFiltrosEnVivo();
                });
            }

            if (typeof FullCalendar !== 'undefined' && contenedor) {
                function textosBotonesCalendario() {
                    const esMovil = window.innerWidth < 640;
                    return {
                        today: 'Hoy',
                        month: esMovil ? 'Mes' : 'Vista mensual',
                        list: esMovil ? 'Lista' : 'Vista de lista',
                    };
                }

                calendario = new FullCalendar.Calendar(contenedor, {
                    locale: 'es',
                    initialView: window.innerWidth < 640 ? 'listMonth' : 'dayGridMonth',
                    firstDay: 1,
                    height: 'auto',
                    dayMaxEvents: 3,
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,listMonth',
                    },
                    buttonText: textosBotonesCalendario(),
                    windowResize: function () {
                        calendario.setOption('buttonText', textosBotonesCalendario());
                    },
                    noEventsContent: 'No hay eventos académicos en este período.',
                    events: function (info, successCallback, failureCallback) {
                        const params = new URLSearchParams({
                            start: info.startStr,
                            end: info.endStr,
                        });
                        if (selectAnio && selectAnio.value) {
                            params.set('anio', selectAnio.value);
                        }
                        if (selectTipo && selectTipo.value) {
                            params.set('tipo', selectTipo.value);
                        }

                        fetch(endpointBase + '?' + params.toString(), {
                            headers: { 'Accept': 'application/json' },
                        })
                            .then(function (resp) {
                                if (!resp.ok) {
                                    throw new Error('Error al cargar eventos');
                                }
                                return resp.json();
                            })
                            .then(function (datos) {
                                successCallback(datos);
                            })
                            .catch(function (err) {
                                failureCallback(err);
                            });
                    },
                    eventClick: function (info) {
                        info.jsEvent.preventDefault();
                        abrirModalEvento(info.event.extendedProps);
                    },
                    dateClick: function (info) {
                        if (urlCrearEvento) {
                            window.location.href = urlCrearEvento + '?fecha=' + encodeURIComponent(info.dateStr);
                        }
                    },
                });

                calendario.render();
            }
        });
    </script>
@endpush
