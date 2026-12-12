@extends('layouts.app')

@section('titulo', 'Repositorio de TIF · Eleven')

@section('contenido')
    @php $campo = 'rounded-md border border-slate-300 bg-white px-3 py-2 text-sm'; @endphp

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Repositorio de TIF</h1>
            <p class="mt-1 text-sm text-slate-600">Trabajos integradores finales aprobados y publicados por la institución.</p>
        </div>
        @can('gestionar', \App\Models\Tif::class)
            <a href="{{ route('tif.gestion.index') }}"
               class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">Revisar TIF</a>
        @endcan
        @can('create', \App\Models\Tif::class)
            <a href="{{ route('tif.create') }}"
               class="rounded-md bg-[#1F4E8C] px-4 py-2 text-sm font-medium text-white hover:bg-[#12263F]">Subir mi TIF</a>
        @endcan
    </div>

    @if ($hayPublicados)
        {{-- SCRUM-35 y SCRUM-36 · Búsqueda y filtros combinables. --}}
        <form method="GET" action="{{ route('tif.index') }}" role="search"
              class="mb-4 grid gap-2 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr_auto]">
            <div>
                <label for="q" class="sr-only">Buscar</label>
                <input id="q" type="search" name="q" value="{{ $q }}" maxlength="100"
                       placeholder="Buscar por título o palabras clave" class="{{ $campo }} w-full">
            </div>
            <div>
                <label for="cohorte" class="sr-only">Cohorte</label>
                <select id="cohorte" name="cohorte" class="{{ $campo }} w-full" @disabled($cohortes->isEmpty())>
                    <option value="">Todas las cohortes</option>
                    @foreach ($cohortes as $c)
                        <option value="{{ $c }}" @selected($cohorte === $c)>Cohorte {{ $c }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tecnologia" class="sr-only">Tecnología</label>
                <select id="tecnologia" name="tecnologia" class="{{ $campo }} w-full" @disabled($tecnologias->isEmpty())>
                    <option value="">Todas las tecnologías</option>
                    @foreach ($tecnologias as $t)
                        <option value="{{ $t->id }}" @selected($tecnologia === $t->id)>{{ $t->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tutor" class="sr-only">Tutor</label>
                <select id="tutor" name="tutor" class="{{ $campo }} w-full" @disabled($tutores->isEmpty())>
                    <option value="">Todos los tutores</option>
                    @foreach ($tutores as $t)
                        <option value="{{ $t }}" @selected($tutor === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-md bg-[#1F4E8C] px-4 py-2 text-sm font-medium text-white hover:bg-[#12263F]">Buscar</button>
                @if ($hayFiltros)
                    <a href="{{ route('tif.index') }}" class="whitespace-nowrap text-sm text-[#1F4E8C] underline">Quitar filtros</a>
                @endif
            </div>
        </form>

        @if ($tifs->total() > 0)
            <p class="mb-3 text-sm text-slate-600">
                {{ $tifs->total() }} {{ $tifs->total() === 1 ? 'trabajo encontrado' : 'trabajos encontrados' }}
            </p>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($tifs as $t)
                    <article class="flex flex-col rounded-xl border border-slate-200 bg-white p-5">
                        <h2 class="font-semibold leading-snug">
                            <a href="{{ route('tif.show', ['tif' => $t] + $parametros) }}" class="hover:text-[#1F4E8C] hover:underline">
                                {{ $t->titulo }}
                            </a>
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $t->cohorte ? 'Cohorte '.$t->cohorte : 'Cohorte sin registrar' }}
                            @if ($t->tutor) · Tutor: {{ $t->tutor }} @endif
                        </p>
                        @if ($t->descripcion)
                            <p class="mt-3 text-sm text-slate-700">{{ \Illuminate\Support\Str::limit($t->descripcion, 180) }}</p>
                        @endif
                        @if ($t->tecnologias->isNotEmpty())
                            <ul class="mt-3 flex flex-wrap gap-1.5" aria-label="Tecnologías">
                                @foreach ($t->tecnologias as $tec)
                                    <li class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-700">{{ $tec->nombre }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <div class="mt-auto pt-4">
                            <a href="{{ route('tif.show', ['tif' => $t] + $parametros) }}"
                               class="text-sm font-medium text-[#1F4E8C] underline">Ver ficha</a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-4">{{ $tifs->links() }}</div>
        @else
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center">
                <p class="font-medium">No encontramos trabajos que coincidan con tu búsqueda.</p>
                <p class="mt-1 text-sm text-slate-600">Probá con otras palabras o quitá algún filtro.</p>
                <a href="{{ route('tif.index') }}" class="mt-3 inline-block text-sm text-[#1F4E8C] underline">Ver todos los trabajos</a>
            </div>
        @endif
    @else
        <div class="rounded-xl border border-slate-200 bg-white p-8 text-center">
            <p class="font-medium">Todavía no hay trabajos publicados en el repositorio.</p>
            <p class="mt-1 text-sm text-slate-600">Cuando se aprueben los primeros TIF, vas a poder consultarlos acá.</p>
        </div>
    @endif
@endsection
