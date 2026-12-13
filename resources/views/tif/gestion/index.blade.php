@extends('layouts.app')

@section('titulo', 'Gestión de TIF · Eleven')

@section('contenido')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Gestión de TIF</h1>
            <p class="mt-1 text-sm text-slate-600">
                @if ($pendientes > 0)
                    {{ $pendientes }} {{ $pendientes === 1 ? 'trabajo espera' : 'trabajos esperan' }} revisión.
                @else
                    No hay trabajos pendientes de revisión.
                @endif
            </p>
        </div>
        @can('create', \App\Models\Tif::class)
            <a href="{{ route('tif.create') }}"
               class="rounded-md bg-[#1F4E8C] px-4 py-2 text-sm font-medium text-white hover:bg-[#12263F]">Registrar TIF</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('tif.gestion.index') }}" class="mb-4 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $q }}" placeholder="Buscar por título o palabras clave"
               class="w-full max-w-xs rounded-md border border-slate-300 px-3 py-2 text-sm">
        <select name="estado" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Todos los estados</option>
            @foreach ($estados as $e)
                <option value="{{ $e->value }}" @selected($estado === $e->value)>{{ $e->etiqueta() }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">Filtrar</button>
        @if ($q !== '' || $estado !== '')
            <a href="{{ route('tif.gestion.index') }}" class="self-center text-sm text-[#1F4E8C] underline">Quitar filtros</a>
        @endif
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3">Título</th>
                    <th class="px-4 py-3">Cohorte</th>
                    <th class="px-4 py-3">Tutor</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($tifs as $t)
                    <tr class="{{ $t->estado === \App\Enums\EstadoTif::Pendiente ? 'bg-amber-50' : '' }}">
                        <td class="px-4 py-3 font-medium">{{ $t->titulo }}</td>
                        <td class="px-4 py-3">{{ $t->cohorte ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $t->tutor ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium {{ $t->estado->color() }}">{{ $t->estado->etiqueta() }}</span>
                            @if ($t->pide_edicion)
                                <span class="ml-1 whitespace-nowrap rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Pide edición</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <a href="{{ route('tif.show', ['tif' => $t, 'desde' => 'gestion']) }}" class="text-[#1F4E8C] underline">
                                {{ $t->estado === \App\Enums\EstadoTif::Pendiente ? 'Revisar' : 'Ver' }}
                            </a>
                            @can('update', $t)
                                <a href="{{ route('tif.edit', ['tif' => $t]) }}" class="ml-3 text-[#1F4E8C] underline">Editar</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No hay trabajos que coincidan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $tifs->links() }}</div>
@endsection
