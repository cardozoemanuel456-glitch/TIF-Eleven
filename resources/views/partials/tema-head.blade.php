{{-- Motor de tema claro/oscuro/sistema anti-parpadeo (se ejecuta antes de pintar el body) --}}
<script>
    (function () {
        var STORAGE_KEY = 'eleven-tema';
        var MODOS_VALIDOS = ['sistema', 'claro', 'oscuro'];
        var mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

        function leerModo() {
            try {
                var guardado = window.localStorage.getItem(STORAGE_KEY);
                return MODOS_VALIDOS.indexOf(guardado) !== -1 ? guardado : 'sistema';
            } catch (e) {
                return 'sistema';
            }
        }

        function esOscuro(modo) {
            if (modo === 'oscuro') {
                return true;
            }
            if (modo === 'claro') {
                return false;
            }
            return mediaQuery ? mediaQuery.matches : false;
        }

        function aplicarEnDom(modo) {
            var oscuro = esOscuro(modo);
            var root = document.documentElement;
            root.classList.toggle('dark', oscuro);
            root.style.colorScheme = oscuro ? 'dark' : 'light';
            root.dataset.tema = modo;
        }

        var modoInicial = leerModo();
        aplicarEnDom(modoInicial);

        window.ElevenTema = {
            obtener: leerModo,
            aplicar: function (nuevoModo) {
                var modo = MODOS_VALIDOS.indexOf(nuevoModo) !== -1 ? nuevoModo : 'sistema';
                try {
                    window.localStorage.setItem(STORAGE_KEY, modo);
                } catch (e) {}
                aplicarEnDom(modo);
                window.dispatchEvent(new CustomEvent('eleven:tema-cambiado', { detail: { modo: modo } }));
                return modo;
            }
        };

        if (mediaQuery) {
            var alCambiarSistema = function () {
                if (leerModo() === 'sistema') {
                    aplicarEnDom('sistema');
                }
            };
            if (typeof mediaQuery.addEventListener === 'function') {
                mediaQuery.addEventListener('change', alCambiarSistema);
            } else if (typeof mediaQuery.addListener === 'function') {
                mediaQuery.addListener(alCambiarSistema);
            }
        }
    })();
</script>
{{-- Tailwind por CDN, igual que el prototipo. En producción conviene compilarlo con Vite. --}}
<script src="https://cdn.tailwindcss.com"></script>
<script>
    if (typeof tailwind !== 'undefined') {
        tailwind.config = { darkMode: 'class' };
    }
</script>
<style>
    /* Adaptación global al modo oscuro para mantener coherencia en todos los módulos */
    html.dark body.bg-slate-100 {
        background-color: #0b1120 !important;
        color: #e2e8f0 !important;
    }

    html.dark .bg-white {
        background-color: #1e293b !important;
    }

    html.dark .bg-slate-50 {
        background-color: #0f172a !important;
    }

    html.dark .bg-slate-100:not(body),
    html.dark .bg-slate-200 {
        background-color: #334155 !important;
    }

    html.dark .hover\:bg-slate-50:hover,
    html.dark .hover\:bg-slate-100:hover {
        background-color: #334155 !important;
    }

    html.dark .border-slate-100 {
        border-color: #1e293b !important;
    }

    html.dark .border-slate-200 {
        border-color: #334155 !important;
    }

    html.dark .border-slate-300 {
        border-color: #475569 !important;
    }

    html.dark .divide-slate-100 > :not([hidden]) ~ :not([hidden]) {
        border-color: #334155 !important;
    }

    html.dark .text-slate-900,
    html.dark .text-\[\#12263F\] {
        color: #f1f5f9 !important;
    }

    html.dark .text-slate-800 {
        color: #e2e8f0 !important;
    }

    html.dark .text-slate-700 {
        color: #cbd5e1 !important;
    }

    html.dark .text-slate-600,
    html.dark .text-slate-500,
    html.dark .text-slate-400 {
        color: #94a3b8 !important;
    }

    html.dark .text-\[\#1F4E8C\],
    html.dark .hover\:text-\[\#1F4E8C\]:hover {
        color: #60a5fa !important;
    }

    html.dark input:not([type="checkbox"]):not([type="radio"]):not([type="color"]):not([type="submit"]):not([type="button"]),
    html.dark select,
    html.dark textarea {
        background-color: #0f172a !important;
        color: #f1f5f9 !important;
        border-color: #475569 !important;
    }

    html.dark [data-contenedor-etiquetas] {
        background-color: #0f172a !important;
        border-color: #475569 !important;
    }

    html.dark input[data-campo-etiqueta] {
        background-color: transparent !important;
        border-color: transparent !important;
    }

    html.dark input::placeholder,
    html.dark textarea::placeholder {
        color: #64748b !important;
    }

    /* Alertas, filas destacadas y badges semánticos */
    html.dark .bg-green-50 {
        background-color: rgba(20, 83, 45, 0.35) !important;
    }

    html.dark .bg-green-100 {
        background-color: rgba(22, 101, 52, 0.45) !important;
    }

    html.dark .text-green-900,
    html.dark .text-green-800,
    html.dark .text-green-700 {
        color: #86efac !important;
    }

    html.dark .border-green-300,
    html.dark .border-green-200 {
        border-color: rgba(34, 197, 94, 0.4) !important;
    }

    html.dark .bg-amber-50,
    html.dark .bg-amber-50\/40 {
        background-color: rgba(120, 53, 15, 0.3) !important;
    }

    html.dark .bg-amber-100 {
        background-color: rgba(146, 64, 14, 0.45) !important;
    }

    html.dark .hover\:bg-amber-100:hover {
        background-color: rgba(146, 64, 14, 0.6) !important;
    }

    html.dark .text-amber-900,
    html.dark .text-amber-800,
    html.dark .text-amber-700 {
        color: #fcd34d !important;
    }

    html.dark .border-amber-300,
    html.dark .border-amber-200 {
        border-color: rgba(245, 158, 11, 0.45) !important;
    }

    html.dark .bg-red-50 {
        background-color: rgba(127, 29, 29, 0.35) !important;
    }

    html.dark .bg-red-100 {
        background-color: rgba(153, 27, 27, 0.45) !important;
    }

    html.dark .hover\:bg-red-50:hover {
        background-color: rgba(127, 29, 29, 0.45) !important;
    }

    html.dark .text-red-900,
    html.dark .text-red-800,
    html.dark .text-red-700 {
        color: #fca5a5 !important;
    }

    html.dark .border-red-300,
    html.dark .border-red-200 {
        border-color: rgba(239, 68, 68, 0.45) !important;
    }

    html.dark .bg-blue-50,
    html.dark .bg-blue-50\/50,
    html.dark .bg-blue-50\/30 {
        background-color: rgba(30, 58, 138, 0.32) !important;
    }

    html.dark .bg-blue-100 {
        background-color: rgba(30, 64, 175, 0.45) !important;
    }

    html.dark .hover\:bg-blue-100:hover {
        background-color: rgba(30, 64, 175, 0.6) !important;
    }

    html.dark .text-blue-900,
    html.dark .text-blue-800 {
        color: #93c5fd !important;
    }

    html.dark .border-blue-300,
    html.dark .border-blue-200 {
        border-color: rgba(59, 130, 246, 0.45) !important;
    }

    html.dark .bg-purple-100 {
        background-color: rgba(107, 33, 168, 0.45) !important;
    }

    html.dark .text-purple-800 {
        color: #d8b4fe !important;
    }

    html.dark .border-purple-200 {
        border-color: rgba(168, 85, 247, 0.45) !important;
    }

    html.dark .bg-teal-100 {
        background-color: rgba(17, 94, 89, 0.45) !important;
    }

    html.dark .text-teal-800 {
        color: #5eead4 !important;
    }

    html.dark .border-teal-200 {
        border-color: rgba(20, 184, 166, 0.45) !important;
    }

    html.dark nav.bg-\[\#12263F\] {
        border-right: 1px solid #1e293b;
    }
</style>
