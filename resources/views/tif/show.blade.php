@extends('layouts.app')

@section('titulo', $tif->titulo.' · Eleven')

@section('contenido')
    @php
        $etiqueta = 'text-slate-500';
        $vacio = '<span class="text-slate-400">Sin información registrada</span>';
        $integrantes = $tif->listaIntegrantes();
        $palabras = $tif->listaPalabrasClave();
        $recursos = [
            ['titulo' => 'Repositorio de código', 'url' => $tif->enlace('repositorio_url')],
            ['titulo' => 'Documentación', 'url' => $tif->enlace('documentacion_url')],
        ];
    @endphp

    <div class="mb-4">
        <a href="{{ $volver }}" class="text-sm text-[#1F4E8C] underline">&larr; {{ $textoVolver }}</a>
    </div>

    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div class="max-w-3xl">
            <h1 class="text-2xl font-semibold">{{ $tif->titulo }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                {{ $tif->cohorte ? 'Cohorte '.$tif->cohorte : 'Cohorte sin registrar' }}
            </p>
        </div>
        @can('seguimiento', $tif)
            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $tif->estado->color() }}">{{ $tif->estado->etiqueta() }}</span>
        @endcan
    </div>

    <div class="grid max-w-5xl gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="mb-2 font-semibold">Descripción y objetivo</h2>
                @if ($tif->descripcion)
                    <p class="whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $tif->descripcion }}</p>
                @else
                    <p class="text-sm">{!! $vacio !!}</p>
                @endif
            </section>

            {{-- SCRUM-38 · Recursos asociados. --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="mb-3 font-semibold">Recursos</h2>
                <ul class="space-y-3 text-sm">
                    @foreach ($recursos as $r)
                        <li class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-medium">{{ $r['titulo'] }}</span>
                            @if ($r['url'])
                                <a href="{{ $r['url'] }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1 rounded-md border border-slate-300 px-3 py-1.5 text-[#1F4E8C] hover:bg-slate-50">
                                    Abrir {{ \Illuminate\Support\Str::lower($r['titulo']) }}
                                    <span class="text-slate-500">({{ parse_url($r['url'], PHP_URL_HOST) }})</span>
                                    <span aria-hidden="true">&#8599;</span>
                                    <span class="sr-only">(se abre en una pestaña nueva)</span>
                                </a>
                            @else
                                <span class="text-slate-400">No hay enlace registrado</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <div class="space-y-4">
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="mb-3 font-semibold">Ficha</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="{{ $etiqueta }}">Integrantes</dt>
                        <dd>
                            @if ($integrantes)
                                <ul class="mt-0.5 space-y-0.5">
                                    @foreach ($integrantes as $i) <li>{{ $i }}</li> @endforeach
                                </ul>
                            @else
                                {!! $vacio !!}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="{{ $etiqueta }}">Tutor</dt>
                        <dd>{!! $tif->tutor ? e($tif->tutor) : $vacio !!}</dd>
                    </div>
                    <div>
                        <dt class="{{ $etiqueta }}">Cohorte</dt>
                        <dd>{!! $tif->cohorte ? e($tif->cohorte) : $vacio !!}</dd>
                    </div>
                    <div>
                        <dt class="{{ $etiqueta }}">Tecnologías</dt>
                        <dd>
                            @if ($tif->tecnologias->isNotEmpty())
                                <ul class="mt-1 flex flex-wrap gap-1.5">
                                    @foreach ($tif->tecnologias as $tec)
                                        <li class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-700">{{ $tec->nombre }}</li>
                                    @endforeach
                                </ul>
                            @else
                                {!! $vacio !!}
                            @endif
                        </dd>
                    </div>
                    @if ($palabras)
                        <div>
                            <dt class="{{ $etiqueta }}">Palabras clave</dt>
                            <dd>{{ implode(', ', $palabras) }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            {{-- Su autor y los profesores ven este panel: estado, devolución y acciones. --}}
            @can('seguimiento', $tif)
                <section class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="mb-3 font-semibold">Revisión</h2>
                    <div class="space-y-3 text-sm">
                        @if ($tif->revisado_en)
                            <p class="text-slate-600">
                                Revisado el {{ $tif->revisado_en->format('d/m/Y') }}
                                @if ($tif->revisadoPor) por {{ $tif->revisadoPor->nombreCompleto() }} @endif
                            </p>
                        @endif

                        @if ($tif->motivo_rechazo)
                            <div class="rounded-md border border-red-200 bg-red-50 p-3 text-red-900">
                                <p class="font-medium">Motivo del rechazo</p>
                                <p class="mt-1 whitespace-pre-line">{{ $tif->motivo_rechazo }}</p>
                            </div>
                        @endif

                        @can('update', $tif)
                            <a href="{{ route('tif.edit', ['tif' => $tif]) }}"
                               class="inline-block rounded-md border border-slate-300 px-4 py-2 hover:bg-slate-50">Editar datos</a>
                        @endcan

                        {{-- Pedido de edición de un TIF publicado: lo pide el alumno y lo responde un profesor. --}}
                        @php
                            $edicionAbierta = $tif->solicitudEdicionEn(\App\Enums\EstadoSolicitudEdicion::Pendiente, \App\Enums\EstadoSolicitudEdicion::Aprobada);
                            $ultimaEdicion = $tif->solicitudesEdicion()->first();
                        @endphp

                        @if ($edicionAbierta?->estado === \App\Enums\EstadoSolicitudEdicion::Pendiente)
                            @can('aprobarEdicion', $tif)
                                <div class="rounded-md border border-amber-200 bg-amber-50 p-3 text-amber-900">
                                    <p class="font-medium">Pedido de edición</p>
                                    <p class="mt-1 whitespace-pre-line">{{ $edicionAbierta->motivo }}</p>
                                    <p class="mt-1 text-xs">
                                        Lo pidió {{ $edicionAbierta->solicitadaPor?->nombreCompleto() ?? 'el autor' }}
                                        el {{ $edicionAbierta->created_at->format('d/m/Y') }}.
                                    </p>
                                </div>

                                <form method="POST" action="{{ route('tif.aprobar-edicion', ['tif' => $tif]) }}">
                                    @csrf
                                    <button type="submit" class="rounded-md bg-[#1F4E8C] px-4 py-2 font-medium text-white hover:bg-[#12263F]">Aprobar edición</button>
                                </form>

                                <form method="POST" action="{{ route('tif.rechazar-edicion', ['tif' => $tif]) }}" class="space-y-2">
                                    @csrf
                                    <label for="motivo_rechazo_edicion" class="block font-medium">Rechazar el pedido</label>
                                    <textarea id="motivo_rechazo_edicion" name="motivo" rows="3" maxlength="1000" required
                                              placeholder="Explicá el motivo para el alumno"
                                              class="w-full rounded-md border border-slate-300 px-3 py-2">{{ old('motivo') }}</textarea>
                                    @error('motivo') <p class="text-red-700">{{ $message }}</p> @enderror
                                    <button type="submit" class="rounded-md border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Rechazar pedido</button>
                                </form>
                            @else
                                <p class="text-slate-600">Pediste la edición de este TIF. Un profesor va a responder.</p>
                            @endcan
                        @elseif ($edicionAbierta?->estado === \App\Enums\EstadoSolicitudEdicion::Aprobada)
                            <p class="rounded-md border border-green-200 bg-green-50 p-3 text-green-900">
                                Tu pedido de edición fue aprobado. Podés editar el TIF una vez; al guardarlo vuelve a revisión.
                            </p>
                        @elseif ($ultimaEdicion?->estado === \App\Enums\EstadoSolicitudEdicion::Rechazada)
                            <div class="rounded-md border border-red-200 bg-red-50 p-3 text-red-900">
                                <p class="font-medium">Pedido de edición rechazado</p>
                                <p class="mt-1 whitespace-pre-line">{{ $ultimaEdicion->respuesta }}</p>
                            </div>
                        @endif

                        @can('solicitarEdicion', $tif)
                            <form method="POST" action="{{ route('tif.solicitar-edicion', ['tif' => $tif]) }}" class="space-y-2">
                                @csrf
                                <label for="motivo_edicion" class="block font-medium">Pedir edición</label>
                                <textarea id="motivo_edicion" name="motivo" rows="3" maxlength="1000" required
                                          placeholder="Contá qué necesitás cambiar"
                                          class="w-full rounded-md border border-slate-300 px-3 py-2">{{ old('motivo') }}</textarea>
                                @error('motivo') <p class="text-red-700">{{ $message }}</p> @enderror
                                <button type="submit" class="rounded-md border border-slate-300 px-4 py-2 hover:bg-slate-50">Pedir edición</button>
                            </form>
                        @endcan

                        @can('aprobar', $tif)
                            <form method="POST" action="{{ route('tif.aprobar', ['tif' => $tif]) }}">
                                @csrf
                                <button type="submit" class="rounded-md bg-[#1F4E8C] px-4 py-2 font-medium text-white hover:bg-[#12263F]">Aprobar y publicar</button>
                            </form>
                        @endcan

                        @can('rechazar', $tif)
                            <form method="POST" action="{{ route('tif.rechazar', ['tif' => $tif]) }}" class="space-y-2">
                                @csrf
                                <label for="motivo" class="block font-medium">
                                    {{ $tif->estaPublicado() ? 'Retirar del repositorio' : 'Rechazar' }}
                                </label>
                                <textarea id="motivo" name="motivo" rows="3" maxlength="1000" required
                                          placeholder="Indicá el motivo"
                                          class="w-full rounded-md border border-slate-300 px-3 py-2">{{ old('motivo') }}</textarea>
                                @error('motivo') <p class="text-red-700">{{ $message }}</p> @enderror
                                <button type="submit" class="rounded-md border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">
                                    {{ $tif->estaPublicado() ? 'Retirar' : 'Rechazar' }}
                                </button>
                            </form>
                        @endcan

                        @if ($tif->estado === \App\Enums\EstadoTif::Pendiente)
                            @cannot('revisar', \App\Models\Tif::class)
                                <p class="text-xs text-slate-600">Un profesor debe revisarlo para que se publique.</p>
                            @endcannot
                        @endif
                    </div>
                </section>
            @endcan
        </div>
    </div>
@endsection
