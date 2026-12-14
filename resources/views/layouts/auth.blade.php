{{--
    Layout de las páginas de acceso (login, registro, recuperar y restablecer contraseña).

    Cada página indica su "posición" (-1 izquierda, 0 centro, 1 derecha). Al navegar entre
    ellas, la tarjeta se desliza hacia el lado de la página nueva y el logo del fondo se
    mueve hacia el lado opuesto (View Transitions entre documentos).
--}}
<!DOCTYPE html>
<html lang="es" data-posicion="@yield('posicion', '0')" style="--posicion: @yield('posicion', '0')">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Eleven')</title>
    @include('partials.tema-head')
    @include('partials.ojo-password')
    <script>
        (function () {
            var clave = 'eleven-auth-posicion';
            var posicion = Number(document.documentElement.dataset.posicion);

            function leerAnterior() {
                try {
                    var anterior = sessionStorage.getItem(clave);
                    sessionStorage.removeItem(clave);

                    return anterior;
                } catch (error) {
                    return null;
                }
            }

            window.addEventListener('pagereveal', function (evento) {
                var anterior = leerAnterior();

                if (!evento.viewTransition) {
                    return;
                }

                document.documentElement.classList.add('auth-con-transicion');

                if (anterior === null || !evento.viewTransition.types) {
                    return;
                }

                var diferencia = posicion - Number(anterior);

                if (diferencia > 0) {
                    evento.viewTransition.types.add('adelante');
                } else if (diferencia < 0) {
                    evento.viewTransition.types.add('atras');
                }
            });

            window.addEventListener('pageswap', function () {
                try {
                    sessionStorage.setItem(clave, String(posicion));
                } catch (error) {
                    /* Sin almacenamiento la transición queda como un fundido simple. */
                }
            });
        })();
    </script>
    <style>
        /* Fondo: el logo flota suavemente y las esquinas se desplazan apenas. */
        .auth-logo-fondo {
            transform: translate(calc(-50% + var(--posicion) * min(24vw, 280px)), -50%);
            view-transition-name: auth-logo;
        }

        .auth-logo-flotar {
            animation: auth-flotar 9s ease-in-out infinite;
        }

        .auth-esquina-superior {
            animation: auth-deriva-superior 12s ease-in-out infinite alternate;
        }

        .auth-esquina-inferior {
            transform: rotate(180deg);
            animation: auth-deriva-inferior 12s ease-in-out infinite alternate;
        }

        .auth-tarjeta {
            view-transition-class: tarjeta;
            animation: auth-entrada 500ms cubic-bezier(0, 0, 0.2, 1) both;
        }

        .auth-con-transicion .auth-tarjeta {
            animation: none;
        }

        @keyframes auth-flotar {
            0%, 100% {
                transform: translateY(0) rotate(0deg);
            }

            50% {
                transform: translateY(-14px) rotate(-1.5deg);
            }
        }

        @keyframes auth-deriva-superior {
            to {
                transform: translate(8px, -6px);
            }
        }

        @keyframes auth-deriva-inferior {
            to {
                transform: translate(-8px, 6px) rotate(180deg);
            }
        }

        @keyframes auth-entrada {
            from {
                opacity: 0;
                transform: translateY(16px);
            }
        }

        html.dark .auth-logo-flotar {
            opacity: 0.06;
            filter: brightness(2.2);
        }

        /* Transición entre páginas de acceso. */
        @view-transition {
            navigation: auto;
        }

        ::view-transition-group(auth-logo) {
            animation-duration: 900ms;
            animation-timing-function: cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* Hacia una página a la derecha: la tarjeta actual sale por la izquierda y la nueva entra desde la derecha. */
        html:active-view-transition-type(adelante)::view-transition-old(*.tarjeta) {
            animation: auth-salir-izquierda 320ms cubic-bezier(0.4, 0, 1, 1) both;
        }

        html:active-view-transition-type(adelante)::view-transition-new(*.tarjeta) {
            animation: auth-entrar-derecha 620ms cubic-bezier(0.22, 1, 0.36, 1) 120ms both;
        }

        /* Hacia una página a la izquierda: el movimiento inverso. */
        html:active-view-transition-type(atras)::view-transition-old(*.tarjeta) {
            animation: auth-salir-derecha 320ms cubic-bezier(0.4, 0, 1, 1) both;
        }

        html:active-view-transition-type(atras)::view-transition-new(*.tarjeta) {
            animation: auth-entrar-izquierda 620ms cubic-bezier(0.22, 1, 0.36, 1) 120ms both;
        }

        @keyframes auth-salir-izquierda {
            to {
                opacity: 0;
                transform: translateX(-120px);
            }
        }

        @keyframes auth-salir-derecha {
            to {
                opacity: 0;
                transform: translateX(120px);
            }
        }

        @keyframes auth-entrar-derecha {
            from {
                opacity: 0;
                transform: translateX(120px);
            }
        }

        @keyframes auth-entrar-izquierda {
            from {
                opacity: 0;
                transform: translateX(-120px);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .auth-logo-flotar,
            .auth-esquina-superior,
            .auth-esquina-inferior,
            .auth-tarjeta {
                animation: none;
            }

            ::view-transition-group(*),
            ::view-transition-old(*),
            ::view-transition-new(*) {
                animation: none !important;
            }
        }
    </style>
</head>
<body class="relative flex min-h-screen items-center justify-center bg-white p-6 text-slate-900 antialiased">
    {{-- Fondo decorativo: no aporta contenido, se oculta a los lectores de pantalla. --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden">
        <div class="auth-logo-fondo absolute left-1/2 top-1/2 w-[min(90vw,640px)]">
            <img src="{{ asset('images/logo-eleven-azul.png') }}" alt="" class="auth-logo-flotar w-full opacity-[0.12]">
        </div>

        <svg class="auth-esquina-superior absolute -right-2 -top-2 w-[55vw] max-w-[620px]" viewBox="0 0 400 200" fill="none">
            <defs>
                <linearGradient id="auth-degrade" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#1F4E8C" />
                    <stop offset="1" stop-color="#0B2E66" />
                </linearGradient>
            </defs>
            <path d="M70 0 L150 70 Q160 78 175 78 H280 Q296 78 308 90 L400 182" stroke="#1F4E8C" stroke-width="1.6" />
            <path d="M150 0 L196 40 Q206 50 222 50 H292 Q308 50 320 62 L400 140 V0 Z" fill="url(#auth-degrade)" />
            <path d="M285 0 L400 105 V0 Z" fill="#0B2E66" />
        </svg>

        <svg class="auth-esquina-inferior absolute -bottom-2 -left-2 w-[55vw] max-w-[620px]" viewBox="0 0 400 200" fill="none">
            <path d="M70 0 L150 70 Q160 78 175 78 H280 Q296 78 308 90 L400 182" stroke="#1F4E8C" stroke-width="1.6" />
            <path d="M150 0 L196 40 Q206 50 222 50 H292 Q308 50 320 62 L400 140 V0 Z" fill="url(#auth-degrade)" />
            <path d="M285 0 L400 105 V0 Z" fill="#0B2E66" />
        </svg>
    </div>

    <main class="auth-tarjeta relative z-10 w-full @yield('ancho', 'max-w-md') rounded-2xl border border-slate-200 bg-white p-8 shadow-xl shadow-slate-900/10 sm:p-10"
          style="view-transition-name: tarjeta-@yield('pagina', 'acceso')">
        <div class="mb-6 flex items-center gap-3">
            <img src="{{ asset('images/logo-eleven-azul.png') }}" alt="" class="h-11 w-11 shrink-0">
            <div>
                <p class="text-2xl font-semibold text-[#12263F]">Eleven</p>
                <p class="text-xs text-slate-600">@yield('subtitulo', 'Portal de la subsede Formosa · Tecnicatura en Programación')</p>
            </div>
        </div>

        @yield('contenido')
    </main>
</body>
</html>
