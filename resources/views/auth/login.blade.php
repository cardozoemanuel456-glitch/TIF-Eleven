<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · Eleven</title>
    @include('partials.tema-head')
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 p-6 text-slate-900 antialiased">
<main class="w-full max-w-sm rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
    <h1 class="text-3xl font-semibold text-[#12263F]">Eleven</h1>
    <p class="mb-6 mt-1 text-sm text-slate-600">Portal de la subsede Formosa · Tecnicatura en Programación</p>

    @if (session('estado'))
        <div class="mb-4 rounded-md border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-900">{{ session('estado') }}</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
            @error('email')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium">Contraseña</label>
            <div class="relative mt-1">
                <input id="password" name="password" type="password" required
                       class="w-full rounded-md border border-slate-300 px-3 py-2 pr-10">
                <button type="button" data-mostrar-password="password" aria-label="Mostrar contraseña" aria-pressed="false"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-800">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="recordarme" value="1"> Mantener la sesión iniciada
        </label>

        <button type="submit" class="w-full rounded-md bg-[#1F4E8C] px-4 py-2.5 font-medium text-white hover:bg-[#12263F]">
            Ingresar
        </button>
    </form>

    <p class="mt-5 text-sm">
        <a href="{{ route('password.request') }}" class="text-[#1F4E8C] underline">¿Olvidaste tu contraseña?</a>
    </p>
    <p class="mt-2 text-sm">
        ¿Sos alumno y todavía no tenés cuenta?
        <a href="{{ route('registro.create') }}" class="text-[#1F4E8C] underline">Registrate</a>
    </p>
    <p class="mt-2 text-xs text-slate-600">
        ¿Problemas para entrar? Consultá en preceptoría.
    </p>
</main>
    @include('partials.ojo-password')
</body>
</html>