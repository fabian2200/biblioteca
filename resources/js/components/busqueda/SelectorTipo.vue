<template>
    <div class="selector-tipo" ref="raiz">
        <button type="button" id="tipoBusqueda" class="selector-tipo-boton" role="combobox" aria-haspopup="listbox" :aria-expanded="abierto ? 'true' : 'false'"
            aria-controls="lista-tipo" aria-label="Tipo de búsqueda" :aria-activedescendant="abierto ? 'tipo-op-' + activa : null"
            @click="alternar" @keydown="alTeclado" @blur="alPerderFoco">
            <span class="selector-tipo-texto">{{ etiqueta(modelValue) }}</span>
            <i class="fas fa-chevron-down" aria-hidden="true"></i>
        </button>
        <ul v-show="abierto" id="lista-tipo" class="selector-tipo-lista" role="listbox" aria-label="Tipo de búsqueda" tabindex="-1" @mousedown.prevent>
            <li v-for="t in OPCIONES" :key="t.valor" :id="'tipo-op-' + t.valor" role="option" :aria-selected="t.valor === modelValue" :class="{ activa: t.valor === activa, elegida: t.valor === modelValue }"
                @mouseenter="activa = t.valor" @click="elegir(t.valor)">
                <i class="fas" :class="t.icono" aria-hidden="true"></i>{{ t.texto }}
            </li>
        </ul>
    </div>
</template>
<script>
// Selector de tipo de búsqueda al estilo Explora (el <select> nativo no admite esquinas redondeadas ni colores en su lista).
// Patrón ARIA «select-only combobox»: el foco se queda en el botón y la opción activa se indica con aria-activedescendant.
const OPCIONES = [
    { valor: 'contenido', texto: 'Buscar Contenido', icono: 'fa-book-open' },
    { valor: 'imagenes', texto: 'Buscar Imagenes', icono: 'fa-image' },
    { valor: 'videos', texto: 'Buscar Videos', icono: 'fa-video' },
    { valor: 'metafactos', texto: 'Buscar Mentefactos', icono: 'fa-sitemap' },
];

export default {
    props: { modelValue: { type: String, default: 'contenido' } },
    emits: ['update:modelValue'],
    data() { return { OPCIONES, abierto: false, activa: this.modelValue }; },
    methods: {
        etiqueta(v) { return (OPCIONES.find(o => o.valor === v) || OPCIONES[0]).texto; },
        abrir() { this.activa = this.modelValue; this.abierto = true; },
        cerrar() { this.abierto = false; },
        alternar() { this.abierto ? this.cerrar() : this.abrir(); },
        elegir(v) {
            this.$emit('update:modelValue', v);
            this.cerrar();
            this.$refs.raiz.querySelector('button').focus();
        },
        mover(d) {
            const i = OPCIONES.findIndex(o => o.valor === this.activa);
            this.activa = OPCIONES[(i + d + OPCIONES.length) % OPCIONES.length].valor;
        },
        alTeclado(e) {
            const k = e.key;
            if (!this.abierto) {
                if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(k)) { e.preventDefault(); this.abrir(); }
                return;
            }
            if (k === 'ArrowDown') { e.preventDefault(); this.mover(1); }
            else if (k === 'ArrowUp') { e.preventDefault(); this.mover(-1); }
            else if (k === 'Home') { e.preventDefault(); this.activa = OPCIONES[0].valor; }
            else if (k === 'End') { e.preventDefault(); this.activa = OPCIONES[OPCIONES.length - 1].valor; }
            else if (k === 'Enter' || k === ' ') { e.preventDefault(); this.elegir(this.activa); }
            else if (k === 'Escape') { e.preventDefault(); e.stopPropagation(); this.cerrar(); }
            else if (k === 'Tab') this.cerrar();
        },
        alPerderFoco() { this.cerrar(); },
    },
};
</script>
