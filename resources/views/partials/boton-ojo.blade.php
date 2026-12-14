{{-- Botón para mostrar u ocultar la contraseña del campo $campo. Necesita partials.ojo-password en la página. --}}
<button type="button" data-mostrar-password="{{ $campo }}" aria-label="Mostrar contraseña" aria-pressed="false"
        class="ojo-password absolute inset-y-0 right-0 flex items-center {{ $relleno ?? 'px-3' }} text-slate-500 hover:text-slate-800">
    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
        <g class="ojo-abierto">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        </g>
        <g class="ojo-cerrado">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 10.5c2.4 3.3 5.6 5 9.5 5s7.1-1.7 9.5-5" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15.5v3M7.4 14.6l-1.2 2.6M16.6 14.6l1.2 2.6M4.3 12.6l-2 1.9M19.7 12.6l2 1.9" />
        </g>
    </svg>
</button>
