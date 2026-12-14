@extends('layouts.auth')

@section('titulo', 'Recuperar contraseña · Eleven')
@section('pagina', 'olvide-password')
@section('posicion', '-1')

@section('contenido')
    <h1 class="text-lg font-semibold text-slate-900">Recuperar contraseña</h1>
    <p class="mb-5 mt-1 text-sm text-slate-600">Ingresá tu correo y te enviamos un enlace para elegir una contraseña nueva.</p>

    @if (session('estado'))
        <div class="mb-4 rounded-md border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-900">{{ session('estado') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                   class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-slate-900 focus:border-[#1F4E8C] focus:outline-none focus:ring-2 focus:ring-[#1F4E8C]/30">
            @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <button type="submit"
                class="group flex w-full items-center justify-center gap-2 rounded-lg bg-[#0B3A8C] px-4 py-3 font-semibold text-white shadow-sm transition-colors hover:bg-[#12263F] focus:outline-none focus:ring-2 focus:ring-[#1F4E8C]/40 focus:ring-offset-2">
            Enviar enlace
            <svg class="h-5 w-5 transition-transform duration-200 group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
            </svg>
        </button>
    </form>

    <div class="mt-6 space-y-2 border-t border-slate-100 pt-5 text-sm">
        <p><a href="{{ route('login') }}" class="text-[#1F4E8C] underline">Volver a ingresar</a></p>
        <p class="text-xs text-slate-600">¿No tenés correo registrado? Pedí una contraseña temporal en preceptoría.</p>
    </div>
@endsection
