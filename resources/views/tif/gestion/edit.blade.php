@extends('layouts.app')

@section('titulo', 'Editar TIF · Eleven')

@section('contenido')
    <h1 class="text-2xl font-semibold">Editar TIF</h1>
    <p class="mb-6 mt-1 text-sm text-slate-600">
        @if ($tif->estado === \App\Enums\EstadoTif::Rechazado)
            Al guardar, el trabajo vuelve a quedar pendiente de revisión.
        @else
            Los cambios se ven enseguida en la ficha del trabajo.
        @endif
    </p>

    <form method="POST" action="{{ route('tif.update', ['tif' => $tif]) }}" class="max-w-3xl space-y-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-6">
        @csrf
        @method('PUT')
        @include('tif.gestion._form')

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-md bg-[#1F4E8C] px-4 py-2.5 font-medium text-white hover:bg-[#12263F]">Guardar cambios</button>
            <a href="{{ route('tif.show', ['tif' => $tif, 'desde' => 'gestion']) }}" class="text-sm text-slate-700 underline">Cancelar</a>
        </div>
    </form>
@endsection
