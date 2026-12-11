@extends('layouts.app')

@section('titulo', 'Registrar TIF · Eleven')

@section('contenido')
    <h1 class="text-2xl font-semibold">Registrar TIF</h1>
    <p class="mb-6 mt-1 text-sm text-slate-600">
        El trabajo queda pendiente de revisión y no se publica hasta que Administración lo apruebe.
    </p>

    <form method="POST" action="{{ route('tif.store') }}" class="max-w-3xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @include('tif.gestion._form')

        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-md bg-[#1F4E8C] px-4 py-2.5 font-medium text-white hover:bg-[#12263F]">Registrar TIF</button>
            <a href="{{ route('tif.gestion.index') }}" class="text-sm text-slate-700 underline">Cancelar</a>
        </div>
    </form>
@endsection
