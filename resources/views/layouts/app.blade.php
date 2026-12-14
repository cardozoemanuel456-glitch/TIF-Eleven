<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Eleven')</title>
    @include('partials.tema-head')
    <script>
        /* Barra lateral minimizada: se aplica antes de pintar para que no salte al cambiar de sección. */
        (function () {
            var CLAVE = 'eleven-barra-mini';
            var raiz = document.documentElement;

            try {
                raiz.classList.toggle('barra-mini', window.localStorage.getItem(CLAVE) === '1');
            } catch (e) {}

            function sincronizarBoton() {
                var mini = raiz.classList.contains('barra-mini');
                var boton = document.getElementById('barra-alternar');

                if (boton) {
                    boton.setAttribute('aria-expanded', mini ? 'false' : 'true');
                    boton.setAttribute('aria-label', mini ? 'Expandir barra lateral' : 'Minimizar barra lateral');
                    boton.title = mini ? 'Expandir barra lateral' : 'Minimizar barra lateral';
                }

                /* Con el texto oculto, cada ícono conserva su nombre (tooltip y lector de pantalla). */
                document.querySelectorAll('#barra-lateral a').forEach(function (enlace) {
                    var texto = enlace.querySelector('.barra-texto');

                    if (!texto) {
                        return;
                    }

                    if (mini) {
                        enlace.title = texto.textContent.trim();
                        enlace.setAttribute('aria-label', texto.textContent.trim());
                    } else {
                        enlace.removeAttribute('title');
                        enlace.removeAttribute('aria-label');
                    }
                });
            }

            window.ElevenBarra = {
                alternar: function () {
                    var mini = raiz.classList.toggle('barra-mini');

                    try {
                        window.localStorage.setItem(CLAVE, mini ? '1' : '0');
                    } catch (e) {}

                    sincronizarBoton();
                },
            };

            document.addEventListener('DOMContentLoaded', sincronizarBoton);
        })();
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <style>
        [x-cloak] {
            display: none !important;
        }

        body {
            overflow-x: clip;
        }

        /* Barra lateral: en escritorio se puede minimizar y quedan solo los íconos. */
        @media (min-width: 768px) {
            .barra-lateral {
                transition: width 200ms cubic-bezier(0.4, 0, 0.2, 1), padding 200ms cubic-bezier(0.4, 0, 0.2, 1);
            }

            .barra-alternar-icono {
                transition: transform 200ms cubic-bezier(0.4, 0, 0.2, 1);
            }

            html.barra-mini .barra-lateral {
                width: 4.5rem;
                padding-left: 0.75rem;
                padding-right: 0.75rem;
            }

            html.barra-mini .barra-texto {
                display: none;
            }

            html.barra-mini .barra-lateral a,
            html.barra-mini .barra-lateral .barra-alternar {
                justify-content: center;
                padding-left: 0;
                padding-right: 0;
            }

            html.barra-mini .barra-lateral .barra-logo {
                padding-left: 0;
                padding-right: 0;
                text-align: center;
            }

            html.barra-mini .barra-alternar-icono {
                transform: rotate(180deg);
            }
        }

        /*
         * Transición entre secciones (View Transitions entre páginas).
         * Solo se anima el contenido: la barra lateral y el encabezado quedan quietos.
         * Los navegadores sin soporte usan la animación de entrada de abajo.
         */
        @view-transition {
            navigation: auto;
        }

        .contenido-seccion {
            view-transition-name: contenido-seccion;
        }

        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation: none;
        }

        /* La sección actual sale hacia la izquierda y la nueva entra desde la derecha. */
        ::view-transition-group(contenido-seccion) {
            overflow: hidden;
        }

        ::view-transition-old(contenido-seccion) {
            animation: seccion-salida 200ms cubic-bezier(0.4, 0, 1, 1) both;
        }

        ::view-transition-new(contenido-seccion) {
            animation: seccion-entrada 280ms cubic-bezier(0, 0, 0.2, 1) both;
        }

        @keyframes seccion-salida {
            to {
                opacity: 0;
                transform: translateX(-40px);
            }
        }

        @keyframes seccion-entrada {
            from {
                opacity: 0;
                transform: translateX(40px);
            }
        }

        @supports not (view-transition-name: none) {
            .contenido-seccion {
                animation: seccion-entrada 280ms cubic-bezier(0, 0, 0.2, 1) both;
            }
        }

        /* Desplegables (menús de Alpine con x-transition y bloques <details>). */
        .desplegable-entrar {
            transition: opacity 160ms cubic-bezier(0, 0, 0.2, 1), transform 160ms cubic-bezier(0, 0, 0.2, 1);
        }

        .desplegable-salir {
            transition: opacity 110ms cubic-bezier(0.4, 0, 1, 1), transform 110ms cubic-bezier(0.4, 0, 1, 1);
        }

        .desplegable-oculto {
            opacity: 0;
            transform: translateY(-6px) scale(0.97);
        }

        .desplegable-visible {
            opacity: 1;
            transform: translateY(0) scale(1);
        }

        details[open] > :not(summary) {
            animation: desplegable-abrir 200ms cubic-bezier(0, 0, 0.2, 1) both;
        }

        @keyframes desplegable-abrir {
            from {
                opacity: 0;
                transform: translateY(-6px);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            @view-transition {
                navigation: none;
            }

            .contenido-seccion,
            details[open] > :not(summary) {
                animation: none !important;
            }

            .desplegable-entrar,
            .desplegable-salir {
                transition: none !important;
            }
        }
    </style>
    @stack('estilos')
</head>

<body class="bg-slate-100 text-slate-900 antialiased">
    @php
        $enlace = 'flex items-center gap-3 rounded-md px-3 py-2 text-sm text-slate-200 transition-colors duration-150 hover:bg-white/10';
        $activo = 'flex items-center gap-3 rounded-md px-3 py-2 text-sm bg-[#1F4E8C] text-white font-medium transition-colors duration-150';
        $usuarioActual = auth()->user();
        $campanaNoLeidas = $campanaNoLeidas ?? 0;
        $campanaUltimas = $campanaUltimas ?? collect();
    @endphp
    <div class="flex min-h-screen flex-col md:flex-row">
        <nav id="barra-lateral" x-data="{ menuAbierto: false }"
            class="barra-lateral flex flex-col justify-between overflow-hidden bg-[#12263F] p-3 sm:p-4 md:w-60 md:flex-none md:whitespace-nowrap">
            <div>
                <div class="barra-logo flex items-center justify-between gap-2 px-2 md:block md:px-3 md:pb-6">
                    <a href="{{ route('inicio') }}" class="flex items-center gap-3 text-2xl font-semibold text-white">
                        <img src="{{ asset('images/logo-eleven-blanco.png') }}" alt="" class="h-9 w-9 shrink-0">
                        <span class="barra-texto">Eleven</span>
                    </a>
                    <button type="button" @click="menuAbierto = !menuAbierto"
                        aria-controls="menu-navegacion-movil"
                        :aria-expanded="menuAbierto.toString()"
                        aria-label="Abrir menú de navegación"
                        class="inline-flex items-center justify-center rounded-lg border border-white/15 p-2 text-slate-200 transition hover:bg-white/10 hover:text-white md:hidden">
                        <svg x-show="!menuAbierto" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                            stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                        <svg x-cloak x-show="menuAbierto" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                            stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div id="menu-navegacion-movil"
                    :class="menuAbierto ? 'mt-3 flex flex-col gap-1 md:mt-0' : 'hidden md:flex md:flex-col md:gap-1'">
                    <a href="{{ route('inicio') }}"
                        class="{{ request()->routeIs('inicio') ? $activo : $enlace }}">@include('partials.icono', ['nombre' => 'inicio'])<span class="barra-texto">Inicio</span></a>

                    {{-- Cada acceso aparece solo si la Policy lo permite y la ruta ya existe. --}}
                    @can('viewAny', \App\Models\Acta::class)
                        @if (Route::has('actas.index'))
                            <a href="{{ route('actas.index') }}"
                                class="{{ request()->routeIs('actas.*') ? $activo : $enlace }}">@include('partials.icono', ['nombre' => 'actas'])<span class="barra-texto">Actas</span></a>
                        @endif
                    @endcan

                    @if (Route::has('avisos.index'))
                        <a href="{{ route('avisos.index') }}"
                            class="{{ request()->routeIs('avisos.*', 'gestion.avisos.*') ? $activo : $enlace }}">@include('partials.icono', ['nombre' => 'avisos'])<span class="barra-texto">Avisos</span></a>
                    @endif

                    @if (Route::has('calendario.index'))
                        <a href="{{ route('calendario.index') }}"
                            class="{{ request()->routeIs('calendario.*', 'gestion.eventos.*') ? $activo : $enlace }}">@include('partials.icono', ['nombre' => 'calendario'])<span class="barra-texto">Calendario</span></a>
                    @endif

                    @can('listarAlumnos', \App\Models\User::class)
                        @if (Route::has('alumnos.index'))
                            <a href="{{ route('alumnos.index') }}"
                                class="{{ request()->routeIs('alumnos.*') ? $activo : $enlace }}">@include('partials.icono', ['nombre' => 'alumnos'])<span class="barra-texto">Alumnos</span></a>
                        @endif
                    @endcan

                    @if ($usuarioActual->esAlumno() && Route::has('perfil.edit'))
                        <a href="{{ route('perfil.edit') }}"
                            class="{{ request()->routeIs('perfil.*') ? $activo : $enlace }}">@include('partials.icono', ['nombre' => 'perfil'])<span class="barra-texto">Mi perfil</span></a>
                    @endif

                    @can('viewAny', \App\Models\Tif::class)
                        @if (Route::has('tif.index'))
                            <a href="{{ route('tif.index') }}"
                                class="{{ request()->routeIs('tif.index', 'tif.show') ? $activo : $enlace }}">@include('partials.icono', ['nombre' => 'repositorio'])<span class="barra-texto">Repositorio TIF</span></a>
                        @endif
                    @endcan

                    @can('viewAny', \App\Models\Tif::class)
                        @if ($usuarioActual->esAlumno() && Route::has('tif.mio'))
                            <a href="{{ route('tif.mio') }}"
                                class="{{ request()->routeIs('tif.create', 'tif.edit') ? $activo : $enlace }}">@include('partials.icono', ['nombre' => 'mi-tif'])<span class="barra-texto">Mi TIF</span></a>
                        @endif
                    @endcan

                    @can('gestionar', \App\Models\Tif::class)
                        @if (Route::has('tif.gestion.index'))
                            <a href="{{ route('tif.gestion.index') }}"
                                class="{{ request()->routeIs('tif.gestion.*', 'tif.create', 'tif.edit') ? $activo : $enlace }}">@include('partials.icono', ['nombre' => 'gestion'])<span class="barra-texto">Gestión de TIF</span></a>
                        @endif
                    @endcan

                    @can('viewAny', \App\Models\User::class)
                        @if (Route::has('admin.usuarios.index'))
                            <a href="{{ route('admin.usuarios.index') }}"
                                class="{{ request()->routeIs('admin.usuarios.*') ? $activo : $enlace }}">@include('partials.icono', ['nombre' => 'usuarios'])<span class="barra-texto">Usuarios</span></a>
                        @endif
                    @endcan
                </div>
            </div>

            <div :class="menuAbierto ? 'mt-4 border-t border-white/10 pt-3 md:mt-6 md:pt-4' : 'hidden md:mt-6 md:block md:border-t md:border-white/10 md:pt-4'">
                <div class="barra-texto px-3 text-xs text-slate-300">
                    <span class="block truncate font-medium text-white">{{ $usuarioActual->nombreCompleto() }}</span>
                    <span class="block truncate">
                        {{ $usuarioActual->role?->nombre?->etiqueta() }}
                        @if ($usuarioActual->anio_cursada)
                            · {{ $usuarioActual->anio_cursada->etiqueta() }}
                        @endif
                    </span>
                </div>

                <button type="button" id="barra-alternar" onclick="ElevenBarra.alternar()"
                    aria-controls="barra-lateral" aria-expanded="true" aria-label="Minimizar barra lateral"
                    title="Minimizar barra lateral"
                    class="barra-alternar mt-3 hidden w-full items-center gap-3 rounded-md px-3 py-2 text-sm text-slate-300 transition-colors duration-150 hover:bg-white/10 hover:text-white md:flex">
                    <svg class="barra-alternar-icono h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                        stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5l-7.5-7.5 7.5-7.5m-6 15L5.25 12l7.5-7.5" />
                    </svg>
                    <span class="barra-texto">Minimizar</span>
                </button>
            </div>
        </nav>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Barra superior: campana de notificaciones + engranaje de configuración en la esquina --}}
            <header class="relative flex items-center justify-end gap-3 border-b border-slate-200 bg-white px-4 py-2.5 sm:px-6 sm:py-3 md:px-10">
                @if (Route::has('notificaciones.index'))
                    <div x-data="{ abierto: false }" class="sm:relative">
                        <button type="button" @click="abierto = !abierto" @keydown.escape.window="abierto = false"
                            aria-label="Notificaciones"
                            class="relative inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-sm font-medium transition {{ $campanaNoLeidas > 0 ? 'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                            <svg class="h-5 w-5 {{ $campanaNoLeidas > 0 ? 'text-amber-700' : 'text-slate-600' }}"
                                fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                            </svg>
                            @if ($campanaNoLeidas > 0)
                                <span class="text-xs font-semibold">
                                    <span class="hidden sm:inline">Notificaciones · </span>{{ $campanaNoLeidas }}<span class="hidden sm:inline"> {{ $campanaNoLeidas === 1 ? 'nueva' : 'nuevas' }}</span>
                                </span>
                            @else
                                <span class="hidden sm:inline text-xs">Notificaciones</span>
                            @endif
                        </button>

                        <div x-cloak x-show="abierto" @click.outside="abierto = false"
                            x-transition:enter="desplegable-entrar" x-transition:enter-start="desplegable-oculto"
                            x-transition:enter-end="desplegable-visible" x-transition:leave="desplegable-salir"
                            x-transition:leave-start="desplegable-visible" x-transition:leave-end="desplegable-oculto"
                            class="absolute left-3 right-3 top-full z-50 mt-2 origin-top rounded-xl border border-slate-200 bg-white shadow-lg sm:left-auto sm:right-0 sm:w-96 sm:origin-top-right">
                            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                                <span class="text-sm font-semibold text-slate-900">
                                    Notificaciones
                                    @if ($campanaNoLeidas > 0)
                                        · {{ $campanaNoLeidas }} {{ $campanaNoLeidas === 1 ? 'nueva' : 'nuevas' }}
                                    @endif
                                </span>
                                @if ($campanaNoLeidas > 0)
                                    <form method="POST" action="{{ route('notificaciones.leer') }}">
                                        @csrf
                                        <button type="submit"
                                            class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                            Marcar todas
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                                @forelse ($campanaUltimas as $notif)
                                    <div class="px-4 py-3 {{ $notif['leida'] ? 'bg-white' : 'bg-blue-50/50' }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2">
                                                    @if (!$notif['disponible'])
                                                        <p class="text-sm font-medium italic text-slate-500">Aviso no disponible</p>
                                                    @elseif ($notif['url'])
                                                        <a href="{{ $notif['url'] }}"
                                                            class="truncate text-sm font-medium text-slate-900 hover:text-[#1F4E8C] hover:underline">
                                                            {{ $notif['titulo'] }}
                                                        </a>
                                                    @else
                                                        <p class="truncate text-sm font-medium text-slate-900">
                                                            {{ $notif['titulo'] }}</p>
                                                    @endif
                                                    @if (!$notif['leida'])
                                                        <span
                                                            class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Nuevo</span>
                                                    @endif
                                                </div>
                                                @if ($notif['disponible'])
                                                    <p class="mt-0.5 line-clamp-2 text-xs text-slate-600">{{ $notif['mensaje'] }}
                                                    </p>
                                                @endif
                                            </div>
                                            @if (!$notif['leida'])
                                                <form method="POST" action="{{ route('notificaciones.leer.una', $notif['id']) }}">
                                                    @csrf
                                                    <button type="submit" title="Marcar como leída"
                                                        class="rounded px-1.5 py-0.5 text-xs font-medium text-[#1F4E8C] hover:bg-blue-100">
                                                        Leída
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <p class="px-4 py-6 text-center text-sm text-slate-500">No tenés notificaciones todavía.</p>
                                @endforelse
                            </div>

                            <div class="border-t border-slate-100 px-4 py-2 text-[11px] text-slate-500">
                                Se muestran las últimas 10. La campana aparece siempre, aunque desactives los correos.
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Apartado de Configuración con símbolo de engranaje en la esquina --}}
                <div x-data="{ abierto: false, tema: window.ElevenTema ? window.ElevenTema.obtener() : 'sistema' }"
                    @eleven:tema-cambiado.window="tema = $event.detail.modo"
                    class="relative">
                    <button type="button" @click="abierto = !abierto" @keydown.escape.window="abierto = false"
                        aria-label="Configuración" title="Configuración"
                        class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-sm font-medium transition {{ request()->routeIs('configuracion.*', 'admin.usuarios.*', 'password.*') ? 'border-[#1F4E8C] bg-[#1F4E8C] text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <span class="hidden sm:inline text-xs">Configuración</span>
                    </button>

                    <div x-cloak x-show="abierto" @click.outside="abierto = false"
                        x-transition:enter="desplegable-entrar" x-transition:enter-start="desplegable-oculto"
                        x-transition:enter-end="desplegable-visible" x-transition:leave="desplegable-salir"
                        x-transition:leave-start="desplegable-visible" x-transition:leave-end="desplegable-oculto"
                        class="absolute right-0 z-50 mt-2 w-64 max-w-[calc(100vw-1.5rem)] origin-top-right rounded-xl border border-slate-200 bg-white py-2 shadow-lg">
                        <div class="border-b border-slate-100 px-4 py-2.5">
                            <p class="truncate text-sm font-semibold text-slate-900">
                                {{ $usuarioActual->nombreCompleto() }}</p>
                            <p class="text-xs text-slate-500">{{ $usuarioActual->role?->nombre?->etiqueta() }}</p>
                        </div>

                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-2">
                            <label for="selector-tema-menu" class="text-xs font-medium text-slate-600">Tema</label>
                            <select id="selector-tema-menu"
                                x-model="tema"
                                @change="window.ElevenTema && window.ElevenTema.aplicar($event.target.value)"
                                class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs text-slate-800">
                                <option value="sistema">Según dispositivo</option>
                                <option value="claro">Claro</option>
                                <option value="oscuro">Oscuro</option>
                            </select>
                        </div>

                        <div class="py-1">
                            @if (Route::has('configuracion.index'))
                                <a href="{{ route('configuracion.index') }}"
                                    class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                    Configuración y colores de eventos
                                </a>
                            @endif

                            <a href="{{ route('password.cambiar') }}"
                                class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                Cambiar contraseña
                            </a>
                        </div>

                        <div class="border-t border-slate-100 pt-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                    class="block w-full px-4 py-2 text-left text-sm font-medium text-red-700 hover:bg-red-50">
                                    Cerrar sesión
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="contenido-seccion min-w-0 flex-1 p-4 sm:p-6 md:p-10">
                @if (session('estado'))
                    <div class="mb-4 rounded-md border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-900">
                        {{ session('estado') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('contenido')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>

</html>