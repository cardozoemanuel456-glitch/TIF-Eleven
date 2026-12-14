@php
    $campo = 'mt-1 w-full rounded-md border border-slate-300 px-3 py-2';
    $ayuda = 'mt-1 text-xs text-slate-500';
    $tecnologiasActuales = $tif->exists ? $tif->tecnologias->pluck('nombre')->implode(', ') : '';
@endphp

<p class="text-sm text-slate-600">Los campos marcados con * son obligatorios.</p>

<div>
    <label for="titulo" class="block text-sm font-medium">Título *</label>
    <input id="titulo" name="titulo" type="text" value="{{ old('titulo', $tif->titulo) }}" required maxlength="200" class="{{ $campo }}">
    @error('titulo') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div>
    <label for="descripcion" class="block text-sm font-medium">Descripción y objetivo *</label>
    <textarea id="descripcion" name="descripcion" rows="5" required maxlength="5000" class="{{ $campo }}">{{ old('descripcion', $tif->descripcion) }}</textarea>
    @error('descripcion') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="integrantes" class="block text-sm font-medium">Integrantes *</label>
        <textarea id="integrantes" name="integrantes" rows="4" required maxlength="2000" class="{{ $campo }}">{{ old('integrantes', $tif->integrantes) }}</textarea>
        <p class="{{ $ayuda }}">Un integrante por línea.</p>
        @error('integrantes') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div class="space-y-4">
        <div>
            <label for="cohorte" class="block text-sm font-medium">Cohorte *</label>
            <input id="cohorte" name="cohorte" type="number" min="2000" max="{{ now()->year + 1 }}" required
                   value="{{ old('cohorte', $tif->cohorte) }}" class="{{ $campo }}" placeholder="{{ now()->year }}">
            @error('cohorte') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="tutor" class="block text-sm font-medium">Tutor</label>
            <input id="tutor" name="tutor" type="text" maxlength="150" value="{{ old('tutor', $tif->tutor) }}" class="{{ $campo }}">
            @error('tutor') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
    </div>
</div>

<div>
    <label for="tecnologias" class="block text-sm font-medium">Tecnologías</label>
    <input id="tecnologias" name="tecnologias" type="text" maxlength="800" value="{{ old('tecnologias', $tecnologiasActuales) }}"
           class="{{ $campo }}" placeholder="Laravel, MySQL, Tailwind">
    <p class="{{ $ayuda }}">Separadas por comas.</p>
    @error('tecnologias') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div x-data="etiquetasPalabrasClave(@js(old('palabras_clave', $tif->palabras_clave)))">
    <label for="palabras_clave_nueva" class="block text-sm font-medium">Palabras clave</label>
    <div data-contenedor-etiquetas
         class="mt-1 flex flex-wrap items-center gap-2 rounded-md border border-slate-300 bg-white px-2.5 py-2 focus-within:border-[#1F4E8C] focus-within:ring-2 focus-within:ring-[#1F4E8C]/20">
        <template x-for="(etiqueta, indice) in etiquetas" :key="etiqueta + '-' + indice">
            <span class="inline-flex max-w-full items-center gap-1 rounded-full bg-slate-200 px-3 py-1 text-sm text-slate-800">
                <span class="break-words" x-text="etiqueta"></span>
                <button type="button" @click="quitar(indice)" aria-label="Quitar palabra clave"
                        class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-slate-500 hover:bg-slate-300/60 hover:text-slate-900">&times;</button>
            </span>
        </template>
        <div class="flex min-w-[11rem] flex-1 items-center gap-2">
            <input id="palabras_clave_nueva" type="text" x-ref="campoNueva" x-model="nueva" maxlength="60"
                   data-campo-etiqueta enterkeyhint="done" autocomplete="off" autocapitalize="none"
                   @input="procesarEntrada()"
                   @keydown.enter.prevent="agregar(true)"
                   @keydown="if ($event.key === ',' || $event.key === ';') { $event.preventDefault(); agregar(true); } if ($event.key === 'Backspace') { borrarUltimaSiVacia(); }"
                   @blur="agregar(false)"
                   class="min-w-0 flex-1 border-0 bg-transparent p-1 text-sm focus:outline-none focus:ring-0"
                   placeholder="Ej.: gestión, web">
            <button type="button" @mousedown.prevent @click="agregar(true)" :disabled="nueva.trim() === ''"
                    class="shrink-0 rounded-md bg-[#1F4E8C] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#12263F] disabled:cursor-not-allowed disabled:opacity-40">
                Agregar
            </button>
        </div>
    </div>
    <input type="hidden" name="palabras_clave" x-ref="valorOculto" :value="etiquetas.join(', ')">
    <p class="{{ $ayuda }}">Escribí cada palabra y tocá Agregar, Enter o coma (,). Ayudan a encontrar el trabajo en la búsqueda.</p>
    @error('palabras_clave') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<script>
    document.addEventListener('alpine:init', function () {
        Alpine.data('etiquetasPalabrasClave', function (inicial) {
            return {
                etiquetas: (inicial || '').split(',').map(function (etiqueta) { return etiqueta.trim(); }).filter(function (etiqueta) { return etiqueta !== ''; }),
                nueva: '',
                init() {
                    var self = this;
                    var formulario = this.$el.closest('form');
                    if (formulario) {
                        formulario.addEventListener('submit', function () {
                            self.agregar(false);
                            if (self.$refs.valorOculto) {
                                self.$refs.valorOculto.value = self.etiquetas.join(', ');
                            }
                        });
                    }
                },
                agregarValor(texto) {
                    var valor = (texto || '').trim().slice(0, 60);
                    var repetida = this.etiquetas.some(function (etiqueta) {
                        return etiqueta.toLowerCase() === valor.toLowerCase();
                    });

                    if (valor !== '' && ! repetida) {
                        this.etiquetas.push(valor);
                    }
                },
                procesarEntrada() {
                    if (/[,;\n]/.test(this.nueva)) {
                        var partes = this.nueva.split(/[,;\n]/);
                        this.nueva = partes.pop() || '';
                        partes.forEach(function (parte) {
                            this.agregarValor(parte);
                        }, this);
                        if (this.$refs.valorOculto) {
                            this.$refs.valorOculto.value = this.etiquetas.join(', ');
                        }
                    }
                },
                agregar(mantenerFoco) {
                    var self = this;
                    if (this.nueva.trim() !== '') {
                        this.nueva.split(/[,;\n]+/).forEach(function (parte) {
                            self.agregarValor(parte);
                        });
                    }
                    this.nueva = '';
                    if (this.$refs.valorOculto) {
                        this.$refs.valorOculto.value = this.etiquetas.join(', ');
                    }
                    if (mantenerFoco && this.$refs.campoNueva) {
                        this.$nextTick(function () {
                            self.$refs.campoNueva.focus();
                        });
                    }
                },
                quitar(indice) {
                    this.etiquetas.splice(indice, 1);
                },
                borrarUltimaSiVacia() {
                    if (this.nueva === '' && this.etiquetas.length > 0) {
                        this.etiquetas.pop();
                    }
                },
            };
        });
    });
</script>

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="repositorio_url" class="block text-sm font-medium">Repositorio de código</label>
        <input id="repositorio_url" name="repositorio_url" type="url" maxlength="500" value="{{ old('repositorio_url', $tif->repositorio_url) }}"
               class="{{ $campo }}" placeholder="https://github.com/...">
        @error('repositorio_url') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="documentacion_url" class="block text-sm font-medium">Documentación</label>
        <input id="documentacion_url" name="documentacion_url" type="url" maxlength="500" value="{{ old('documentacion_url', $tif->documentacion_url) }}"
               class="{{ $campo }}" placeholder="https://...">
        @error('documentacion_url') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
</div>
