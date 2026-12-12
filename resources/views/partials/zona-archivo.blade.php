{{--
    Zona de carga de archivos con arrastrar y soltar.
    Variables: $id (id del input), $nombre (name del input), $etiqueta, $accept (extensiones, ej. ".pdf,.xlsx"),
    $requerido (bool), $ayuda (texto opcional). Usa el input nativo: el archivo soltado se asigna a ese mismo input.
--}}
<div x-data="zonaArchivo(@js($accept))" data-zona-archivo>
    <label for="{{ $id }}" class="block text-sm font-medium">{{ $etiqueta }}</label>

    <label for="{{ $id }}"
           x-on:dragover.prevent="arrastrando = true"
           x-on:dragleave.prevent="arrastrando = false"
           x-on:drop.prevent="soltar($event)"
           :class="arrastrando ? 'border-[#1F4E8C] ring-2 ring-[#1F4E8C]/30' : 'border-slate-300'"
           class="mt-1 flex min-h-28 cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed px-4 py-6 text-center transition">
        <span x-show="!nombreArchivo" class="text-sm text-slate-600">
            Arrastrá el archivo acá o <span class="font-medium text-[#1F4E8C] underline">elegilo desde tu equipo</span>
        </span>
        <span x-show="nombreArchivo" x-cloak class="break-all text-sm font-medium" x-text="nombreArchivo"></span>
        <span x-show="error" x-cloak class="text-sm text-red-700" x-text="error"></span>
    </label>

    <input id="{{ $id }}" name="{{ $nombre }}" type="file" accept="{{ $accept }}" @required($requerido)
           class="sr-only" x-ref="input" x-on:change="marcar()">

    @if (! empty($ayuda))
        <p class="mt-1 text-xs text-slate-600">{{ $ayuda }}</p>
    @endif
    @error($nombre) <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

@once
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('zonaArchivo', (accept) => ({
                arrastrando: false,
                nombreArchivo: '',
                error: '',
                extensiones: accept.split(',').map((e) => e.trim().toLowerCase()).filter(Boolean),

                marcar() {
                    const archivo = this.$refs.input.files[0];
                    this.error = '';
                    this.nombreArchivo = archivo ? archivo.name : '';
                },

                soltar(evento) {
                    this.arrastrando = false;
                    const archivos = evento.dataTransfer.files;
                    if (! archivos.length) {
                        return;
                    }

                    const archivo = archivos[0];
                    const nombre = archivo.name.toLowerCase();
                    if (this.extensiones.length && ! this.extensiones.some((e) => nombre.endsWith(e))) {
                        this.error = 'Ese tipo de archivo no sirve acá. Tiene que ser ' + this.extensiones.join(' o ') + '.';
                        return;
                    }

                    this.$refs.input.files = archivos;
                    this.marcar();
                },
            }));
        });
    </script>
@endonce
