@extends('layouts.auth')

@section('titulo', 'Ingresar · Eleven')
@section('posicion', '0')

@section('contenido')
    <h1 class="mb-4 text-lg font-semibold text-slate-900">Ingresá a tu cuenta</h1>

    @if (session('estado'))
        <div class="mb-4 rounded-md border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-900">{{ session('estado') }}</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="sr-only">Correo electrónico</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-[#1F4E8C]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM3.751 20.105a8.25 8.25 0 0116.498 0 .75.75 0 01-.437.695A18.683 18.683 0 0112 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 01-.437-.695z" clip-rule="evenodd" />
                    </svg>
                </span>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                       autocomplete="username" placeholder="Correo electrónico"
                       class="w-full rounded-lg border border-slate-300 bg-white py-3 pl-12 pr-4 text-slate-900 placeholder:text-slate-500 focus:border-[#1F4E8C] focus:outline-none focus:ring-2 focus:ring-[#1F4E8C]/30">
            </div>
            @error('email')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="sr-only">Contraseña</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-[#1F4E8C]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M12 1.5a5.25 5.25 0 00-5.25 5.25v3a3 3 0 00-3 3v6.75a3 3 0 003 3h10.5a3 3 0 003-3v-6.75a3 3 0 00-3-3v-3c0-2.9-2.35-5.25-5.25-5.25zm3.75 8.25v-3a3.75 3.75 0 10-7.5 0v3h7.5z" clip-rule="evenodd" />
                    </svg>
                </span>
                <input id="password" name="password" type="password" required
                       autocomplete="current-password" placeholder="Contraseña"
                       class="w-full rounded-lg border border-slate-300 bg-white py-3 pl-12 pr-12 text-slate-900 placeholder:text-slate-500 focus:border-[#1F4E8C] focus:outline-none focus:ring-2 focus:ring-[#1F4E8C]/30">
                @include('partials.boton-ojo', ['campo' => 'password', 'relleno' => 'px-4'])
            </div>
            @error('password')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="recordarme" value="1" class="rounded border-slate-300"> Mantener la sesión iniciada
        </label>

        <button type="submit"
                class="group flex w-full items-center justify-center gap-2 rounded-lg bg-[#0B3A8C] px-4 py-3 font-semibold text-white shadow-sm transition-colors hover:bg-[#12263F] focus:outline-none focus:ring-2 focus:ring-[#1F4E8C]/40 focus:ring-offset-2">
            Ingresar
            <svg class="h-5 w-5 transition-transform duration-200 group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
            </svg>
        </button>
    </form>

    <div class="mt-6 space-y-2 border-t border-slate-100 pt-5 text-sm">
        <p>
            <a href="{{ route('password.request') }}" data-auth-enlace class="text-[#1F4E8C] underline">¿Olvidaste tu contraseña?</a>
        </p>
        <p>
            ¿Sos alumno y todavía no tenés cuenta?
            <a href="{{ route('registro.create') }}" data-auth-enlace class="text-[#1F4E8C] underline">Registrate</a>
        </p>
        <p class="text-xs text-slate-600">¿Problemas para entrar? Consultá en preceptoría.</p>
    </div>
@endsection
