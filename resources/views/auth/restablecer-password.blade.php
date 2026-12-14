@extends('layouts.auth')

@section('titulo', 'Nueva contraseña · Eleven')
@section('pagina', 'restablecer-password')
@section('posicion', '-1')

@php
    $campo = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-slate-900 focus:border-[#1F4E8C] focus:outline-none focus:ring-2 focus:ring-[#1F4E8C]/30';
@endphp

@section('contenido')
    <h1 class="text-lg font-semibold text-slate-900">Elegí una contraseña nueva</h1>
    <p class="mb-5 mt-1 text-sm text-slate-600">Mínimo 8 caracteres, con letras y números.</p>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-sm font-medium">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email"
                   class="{{ $campo }}">
            @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium">Nueva contraseña</label>
            <div class="relative">
                <input id="password" name="password" type="password" required autocomplete="new-password" autofocus
                       class="{{ $campo }} pr-11">
                @include('partials.boton-ojo', ['campo' => 'password'])
            </div>
            @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium">Repetir contraseña</label>
            <div class="relative">
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                       class="{{ $campo }} pr-11">
                @include('partials.boton-ojo', ['campo' => 'password_confirmation'])
            </div>
        </div>

        <button type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#0B3A8C] px-4 py-3 font-semibold text-white shadow-sm transition-colors hover:bg-[#12263F] focus:outline-none focus:ring-2 focus:ring-[#1F4E8C]/40 focus:ring-offset-2">
            Guardar contraseña
        </button>
    </form>

    <div class="mt-6 border-t border-slate-100 pt-5 text-sm">
        <a href="{{ route('login') }}" class="text-[#1F4E8C] underline">Volver a ingresar</a>
    </div>
@endsection
