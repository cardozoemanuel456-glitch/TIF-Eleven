@extends('layouts.auth')

@section('titulo', 'Registro · Eleven')
@section('pagina', 'registro')
@section('posicion', '1')
@section('subtitulo', 'Registro de alumnos · Tecnicatura en Programación, subsede Formosa')

@php
    $campo = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-slate-900 focus:border-[#1F4E8C] focus:outline-none focus:ring-2 focus:ring-[#1F4E8C]/30';
@endphp

@section('contenido')
    <h1 class="mb-4 text-lg font-semibold text-slate-900">Creá tu cuenta de alumno</h1>

    <form method="POST" action="{{ route('registro.store') }}" class="space-y-4">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="nombre" class="block text-sm font-medium">Nombre</label>
                <input id="nombre" name="nombre" type="text" value="{{ old('nombre') }}" required autofocus autocomplete="given-name"
                       class="{{ $campo }}">
                @error('nombre') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="apellido" class="block text-sm font-medium">Apellido</label>
                <input id="apellido" name="apellido" type="text" value="{{ old('apellido') }}" required autocomplete="family-name"
                       class="{{ $campo }}">
                @error('apellido') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="dni" class="block text-sm font-medium">DNI</label>
            <input id="dni" name="dni" type="text" inputmode="numeric" value="{{ old('dni') }}" required
                   class="{{ $campo }}">
            <p class="mt-1 text-xs text-slate-500">7 u 8 dígitos, sin puntos.</p>
            @error('dni') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                   class="{{ $campo }}">
            @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="anio_cursada" class="block text-sm font-medium">Aula</label>
            <select id="anio_cursada" name="anio_cursada" required class="{{ $campo }}">
                <option value="">Elegí tu aula</option>
                @foreach ($anios as $a)
                    <option value="{{ $a->value }}" @selected((string) old('anio_cursada') === (string) $a->value)>{{ $a->etiqueta() }}</option>
                @endforeach
            </select>
            @error('anio_cursada') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium">Contraseña</label>
            <div class="relative">
                <input id="password" name="password" type="password" required autocomplete="new-password"
                       class="{{ $campo }} pr-11">
                @include('partials.boton-ojo', ['campo' => 'password'])
            </div>
            <p class="mt-1 text-xs text-slate-500">Mínimo 8 caracteres, con letras y números.</p>
            @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium">Repetí la contraseña</label>
            <div class="relative">
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                       class="{{ $campo }} pr-11">
                @include('partials.boton-ojo', ['campo' => 'password_confirmation'])
            </div>
        </div>

        <button type="submit"
                class="group flex w-full items-center justify-center gap-2 rounded-lg bg-[#0B3A8C] px-4 py-3 font-semibold text-white shadow-sm transition-colors hover:bg-[#12263F] focus:outline-none focus:ring-2 focus:ring-[#1F4E8C]/40 focus:ring-offset-2">
            Registrarme
            <svg class="h-5 w-5 transition-transform duration-200 group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
            </svg>
        </button>
    </form>

    <div class="mt-6 space-y-2 border-t border-slate-100 pt-5 text-sm">
        <p>
            ¿Ya tenés cuenta? <a href="{{ route('login') }}" class="text-[#1F4E8C] underline">Ingresar</a>
        </p>
        <p class="text-xs text-slate-600">
            Tu cuenta quedará pendiente hasta que verifiques tu correo y Preceptoría la apruebe.
        </p>
    </div>
@endsection
