{{--
    Layout de las páginas de acceso (login, registro, recuperar y restablecer contraseña).

    Cada página indica su "posición" (-1 izquierda, 0 centro, 1 derecha). Los enlaces con
    data-auth-enlace no recargan la página: se trae la tarjeta nueva y las dos se desplazan
    juntas hacia el costado, mientras el logo del fondo se mueve hacia el lado opuesto.
    Sin JavaScript (o si algo falla) los enlaces navegan de la forma normal.
--}}
<!DOCTYPE html>
<html lang="es" data-posicion="@yield('posicion', '0')" style="--posicion: @yield('posicion', '0')">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Eleven')</title>
    @include('partials.tema-head')
    @include('partials.ojo-password')
    <style>
        body {
            overflow-x: clip;
        }

        /* Fondo: el logo flota suavemente y se corre hacia el lado opuesto a la tarjeta. */
        .auth-logo-fondo {
            transform: translate(calc(-50% + var(--posicion) * min(24vw, 280px)), -50%);
            transition: transform 900ms cubic-bezier(0.65, 0, 0.35, 1);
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

        /* Las tarjetas comparten la misma celda: durante el desplazamiento quedan una al lado de la otra. */
        .auth-escenario {
            display: grid;
            place-items: center;
        }

        .auth-escenario > .auth-tarjeta {
            grid-area: 1 / 1;
        }

        .auth-tarjeta {
            animation: auth-entrada 500ms cubic-bezier(0, 0, 0.2, 1) both;
        }

        .auth-tarjeta.auth-sin-entrada {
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

        @media (prefers-reduced-motion: reduce) {
            .auth-logo-flotar,
            .auth-esquina-superior,
            .auth-esquina-inferior,
            .auth-tarjeta {
                animation: none;
            }

            .auth-logo-fondo {
                transition: none;
            }
        }
    </style>
</head>
<body class="relative flex min-h-screen items-center justify-center bg-white p-4 text-slate-900 antialiased sm:p-6">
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

    <div id="auth-escenario" class="auth-escenario relative z-10 w-full">
        <main class="auth-tarjeta w-full @yield('ancho', 'max-w-md') rounded-2xl border border-slate-200 bg-white p-5 shadow-xl shadow-slate-900/10 sm:p-10">
            <div class="mb-6 flex items-center gap-3">
                <img src="{{ asset('images/logo-eleven-azul.png') }}" alt="" class="h-11 w-11 shrink-0">
                <div>
                    <p class="text-2xl font-semibold text-[#12263F]">Eleven</p>
                    <p class="text-xs text-slate-600">@yield('subtitulo', 'Portal de la subsede Formosa · Tecnicatura en Programación')</p>
                </div>
            </div>

            @yield('contenido')
        </main>
    </div>

    <script>
        (function () {
            var escenario = document.getElementById('auth-escenario');
            var raiz = document.documentElement;
            var duracion = 750;
            var curva = 'cubic-bezier(0.65, 0, 0.35, 1)';
            var animando = false;

            if (!window.fetch || !window.DOMParser || !history.pushState || !Element.prototype.animate) {
                return;
            }

            history.replaceState({ auth: true }, '', location.href);

            var precargadas = {};

            function navegarNormal(url) {
                location.href = url;
            }

            function traer(url) {
                return fetch(url, { headers: { Accept: 'text/html' }, credentials: 'same-origin' })
                    .then(function (respuesta) {
                        if (!respuesta.ok || respuesta.redirected) {
                            throw new Error('navegación normal');
                        }

                        return respuesta.text();
                    });
            }

            /* Trae de antemano las páginas enlazadas para que el desplazamiento empiece sin espera. */
            function precargarEnlaces() {
                escenario.querySelectorAll('a[data-auth-enlace]').forEach(function (enlace) {
                    if (!precargadas[enlace.href]) {
                        precargadas[enlace.href] = traer(enlace.href);
                        precargadas[enlace.href].catch(function () {
                            delete precargadas[enlace.href];
                        });
                    }
                });
            }

            function moverHacia(url, agregarAlHistorial) {
                if (animando) {
                    return;
                }

                animando = true;

                var pedido = precargadas[url] || traer(url);
                delete precargadas[url];

                pedido
                    .then(function (html) {
                        var documento = new DOMParser().parseFromString(html, 'text/html');
                        var nueva = documento.querySelector('.auth-tarjeta');
                        var actual = escenario.querySelector('.auth-tarjeta');

                        if (!nueva || !actual) {
                            throw new Error('navegación normal');
                        }

                        var posicionNueva = Number(documento.documentElement.dataset.posicion);
                        var direccion = Math.sign(posicionNueva - Number(raiz.dataset.posicion)) || 1;
                        var reducir = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        var distancia = window.innerWidth / 2 + Math.max(actual.offsetWidth, 448) / 2 + 48;

                        nueva = document.importNode(nueva, true);
                        nueva.classList.add('auth-sin-entrada');
                        actual.classList.add('auth-sin-entrada');
                        actual.inert = true;
                        /*
                         * La tarjeta que entra flota sobre la actual (no la empuja) y ya ocupa la altura
                         * donde va a quedar: centrada en la pantalla, o arriba si es más alta que ella.
                         */
                        nueva.style.position = 'absolute';
                        nueva.style.left = '0';
                        nueva.style.right = '0';
                        nueva.style.marginInline = 'auto';
                        escenario.appendChild(nueva);

                        var relleno = parseFloat(getComputedStyle(document.body).paddingTop) || 0;
                        var arribaFinal = Math.max(relleno, (window.innerHeight - nueva.offsetHeight) / 2);
                        var arribaEscenario = escenario.getBoundingClientRect().top + window.scrollY;

                        nueva.style.top = (arribaFinal - arribaEscenario) + 'px';

                        document.title = documento.title;
                        raiz.dataset.posicion = String(posicionNueva);
                        raiz.style.setProperty('--posicion', String(posicionNueva));

                        if (agregarAlHistorial) {
                            history.pushState({ auth: true }, '', url);
                        }

                        var terminar = function () {
                            actual.remove();
                            ['position', 'left', 'right', 'top', 'marginInline'].forEach(function (propiedad) {
                                nueva.style[propiedad] = '';
                            });
                            animando = false;

                            var foco = nueva.querySelector('[autofocus]');

                            if (foco) {
                                foco.focus({ preventScroll: true });
                            }

                            precargarEnlaces();
                        };

                        if (reducir) {
                            terminar();

                            return;
                        }

                        window.scrollTo({ top: 0, behavior: 'smooth' });

                        var opciones = { duration: duracion, easing: curva };

                        actual.animate(
                            [{ transform: 'translateX(0)' }, { transform: 'translateX(' + (-direccion * distancia) + 'px)' }],
                            opciones
                        );

                        nueva.animate(
                            [{ transform: 'translateX(' + (direccion * distancia) + 'px)' }, { transform: 'translateX(0)' }],
                            opciones
                        ).finished.then(terminar, terminar);
                    })
                    .catch(function () {
                        animando = false;
                        navegarNormal(url);
                    });
            }

            document.addEventListener('click', function (evento) {
                var enlace = evento.target.closest('a[data-auth-enlace]');

                if (!enlace || evento.defaultPrevented || evento.button !== 0
                    || evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey) {
                    return;
                }

                evento.preventDefault();
                moverHacia(enlace.href, true);
            });

            window.addEventListener('load', precargarEnlaces);

            window.addEventListener('popstate', function (evento) {
                if (evento.state && evento.state.auth) {
                    moverHacia(location.href, false);
                } else {
                    location.reload();
                }
            });
        })();
    </script>
</body>
</html>
