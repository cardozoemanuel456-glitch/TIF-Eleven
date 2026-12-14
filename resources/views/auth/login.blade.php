<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · Eleven</title>
    @include('partials.tema-head')
    <style>
        /* Movimiento sutil del fondo: el logo flota y las esquinas se desplazan apenas. */
        .login-logo-fondo {
            transform: translate(-50%, -50%);
            animation: login-flotar 9s ease-in-out infinite;
        }

        .login-esquina-superior {
            animation: login-deriva-superior 12s ease-in-out infinite alternate;
        }

        .login-esquina-inferior {
            transform: rotate(180deg);
            animation: login-deriva-inferior 12s ease-in-out infinite alternate;
        }

        .login-tarjeta {
            animation: login-entrada 500ms cubic-bezier(0, 0, 0.2, 1) both;
        }

        @keyframes login-flotar {
            0%, 100% {
                transform: translate(-50%, -50%) rotate(0deg);
            }

            50% {
                transform: translate(-50%, calc(-50% - 14px)) rotate(-1.5deg);
            }
        }

        @keyframes login-deriva-superior {
            to {
                transform: translate(8px, -6px);
            }
        }

        @keyframes login-deriva-inferior {
            to {
                transform: translate(-8px, 6px) rotate(180deg);
            }
        }

        @keyframes login-entrada {
            from {
                opacity: 0;
                transform: translateY(16px);
            }
        }

        html.dark .login-logo-fondo {
            opacity: 0.06;
            filter: brightness(2.2);
        }

        @media (prefers-reduced-motion: reduce) {
            .login-logo-fondo,
            .login-esquina-superior,
            .login-esquina-inferior,
            .login-tarjeta {
                animation: none;
            }
        }
    </style>
</head>
<body class="relative flex min-h-screen items-center justify-center overflow-hidden bg-white p-6 text-slate-900 antialiased">
    {{-- Fondo decorativo: no aporta contenido, se oculta a los lectores de pantalla. --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0">
        <img src="{{ asset('images/logo-eleven-azul.png') }}" alt=""
             class="login-logo-fondo absolute left-1/2 top-1/2 w-[min(90vw,640px)] opacity-[0.12]">

        <svg class="login-esquina-superior absolute -right-2 -top-2 w-[55vw] max-w-[620px]" viewBox="0 0 400 200" fill="none">
            <defs>
                <linearGradient id="login-degrade" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#1F4E8C" />
                    <stop offset="1" stop-color="#0B2E66" />
                </linearGradient>
            </defs>
            <path d="M70 0 L150 70 Q160 78 175 78 H280 Q296 78 308 90 L400 182" stroke="#1F4E8C" stroke-width="1.6" />
            <path d="M150 0 L196 40 Q206 50 222 50 H292 Q308 50 320 62 L400 140 V0 Z" fill="url(#login-degrade)" />
            <path d="M285 0 L400 105 V0 Z" fill="#0B2E66" />
        </svg>

        <svg class="login-esquina-inferior absolute -bottom-2 -left-2 w-[55vw] max-w-[620px]" viewBox="0 0 400 200" fill="none">
            <path d="M70 0 L150 70 Q160 78 175 78 H280 Q296 78 308 90 L400 182" stroke="#1F4E8C" stroke-width="1.6" />
            <path d="M150 0 L196 40 Q206 50 222 50 H292 Q308 50 320 62 L400 140 V0 Z" fill="url(#login-degrade)" />
            <path d="M285 0 L400 105 V0 Z" fill="#0B2E66" />
        </svg>
    </div>

    <main class="login-tarjeta relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-xl shadow-slate-900/10 sm:p-10">
        <div class="mb-6 flex items-center gap-3">
            <img src="{{ asset('images/logo-eleven-azul.png') }}" alt="" class="h-11 w-11 shrink-0">
            <div>
                <h1 class="text-2xl font-semibold text-[#12263F]">Eleven</h1>
                <p class="text-xs text-slate-600">Portal de la subsede Formosa · Tecnicatura en Programación</p>
            </div>
        </div>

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
                    <button type="button" data-mostrar-password="password" aria-label="Mostrar contraseña" aria-pressed="false"
                            class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-500 hover:text-slate-800">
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
                <a href="{{ route('password.request') }}" class="text-[#1F4E8C] underline">¿Olvidaste tu contraseña?</a>
            </p>
            <p>
                ¿Sos alumno y todavía no tenés cuenta?
                <a href="{{ route('registro.create') }}" class="text-[#1F4E8C] underline">Registrate</a>
            </p>
            <p class="text-xs text-slate-600">¿Problemas para entrar? Consultá en preceptoría.</p>
        </div>
    </main>

    @include('partials.ojo-password')
</body>
</html>
