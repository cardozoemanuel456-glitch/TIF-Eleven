<style>
    /*
     * Ojo de "mostrar contraseña": cerrado mientras la contraseña está oculta,
     * abierto cuando se ve. Al alternar, el ojo parpadea hacia el estado nuevo.
     */
    .ojo-password .ojo-abierto,
    .ojo-password .ojo-cerrado {
        transform-box: view-box;
        transform-origin: 50% 50%;
        transition: transform 220ms cubic-bezier(0.4, 0, 0.2, 1), opacity 180ms ease;
    }

    .ojo-password[aria-pressed="false"] .ojo-abierto {
        opacity: 0;
        transform: scaleY(0.1);
    }

    .ojo-password[aria-pressed="false"] .ojo-cerrado {
        opacity: 1;
        transform: none;
        transition-delay: 90ms;
    }

    .ojo-password[aria-pressed="true"] .ojo-abierto {
        opacity: 1;
        transform: none;
        transition-delay: 90ms;
    }

    .ojo-password[aria-pressed="true"] .ojo-cerrado {
        opacity: 0;
        transform: translateY(-2px) scaleY(0.6);
    }

    @media (prefers-reduced-motion: reduce) {
        .ojo-password .ojo-abierto,
        .ojo-password .ojo-cerrado {
            transition: none;
        }
    }
</style>
<script>
    /* Delegado en el documento: también sirve para botones agregados después de cargar la página. */
    document.addEventListener('click', function (evento) {
        var boton = evento.target.closest('[data-mostrar-password]');

        if (!boton) {
            return;
        }

        var campo = boton.parentElement.querySelector('#' + boton.dataset.mostrarPassword)
            || document.getElementById(boton.dataset.mostrarPassword);
        var mostrar = campo.type === 'password';

        campo.type = mostrar ? 'text' : 'password';
        boton.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
        boton.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });
</script>
