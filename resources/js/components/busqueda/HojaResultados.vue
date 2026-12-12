<template>
    <section class="hoja" :class="['hoja-' + patron, { abierta: abierta && entro, simple, corta }]" role="region" :aria-label="$t('busqueda.hoja')"
        :style="{ top: arriba + 'px' }" @keydown.esc.stop="cerrarZoom ? cerrarImagen() : $emit('cerrar')">
        <div v-for="p in ['libros', 'fotos', 'cine']" :key="p" class="hoja-fondo" :class="'fondo-' + p" :data-activo="p === patron" aria-hidden="true"></div>
        <div class="hoja-cuerpo" ref="cuerpo">
            <header class="hoja-cabecera">
                <h2 ref="titulo" tabindex="-1">{{ $t('busqueda.titulo') }}</h2>
                <p v-if="estado === 'listo' && total && !esperando" class="hoja-contador">{{ $t('busqueda.cerca', { registros: total.numero_registros, segundos: tiempo }) }}</p>
                <button type="button" class="hoja-cerrar" :aria-label="$t('busqueda.cerrar')" @click="$emit('cerrar')">✕</button>
            </header>
            <div class="hoja-tabs" role="tablist" :aria-label="$t('busqueda.tipos')" @keydown.left.prevent="mover(-1)" @keydown.right.prevent="mover(1)"
                @keydown.home.prevent="irA(0)" @keydown.end.prevent="irA(TIPOS.length - 1)">
                <button v-for="t in TIPOS" :key="t" type="button" role="tab" :id="'tab-' + t" :aria-selected="t === tipo" aria-controls="panel-resultados"
                    :tabindex="t === tipo ? 0 : -1" @click="$emit('cambiar-tipo', t)"><i class="fas" :class="ICONOS[t]" aria-hidden="true"></i>{{ $t('busqueda.tipo.' + t) }}</button>
            </div>
            <i18n-t v-if="corregido && estado === 'listo'" keypath="busqueda.quizasQuerias" tag="h3" class="hoja-aviso"><template #texto><strong>{{ texto }}</strong></template></i18n-t>
            <i18n-t v-else-if="sugerido && estado === 'listo'" keypath="busqueda.quisisteDecir" tag="h3" class="hoja-aviso" id="sugerencia-ortografica"><template #sugerido><a href="#" @click.prevent="$emit('usar-sugerencia')"><strong>{{ sugerido }}</strong></a></template></i18n-t>
            <FiltrosBusqueda v-if="conFiltros" :grado="grado" :asignatura="asignatura" @aplicar="$emit('aplicar-filtros', $event)" @limpiar="$emit('aplicar-filtros', { grado: 'no', asignatura: 'no' })" />
            <div class="hoja-lista" id="panel-resultados" role="tabpanel" :aria-labelledby="'tab-' + tipo"                 :aria-busy="esperando || estado === 'cargando'">
                <div v-if="esperando && libros" class="hoja-libros-carga" role="status">
                    <div class="portada-libros-hoja" aria-hidden="true"><span class="portada-libro libro-a"></span><span class="portada-libro libro-b"></span><span class="portada-libro libro-c"></span></div>
                    <span class="solo-lectores">{{ $t('busqueda.cargando') }}</span>
                </div>
                <div v-else-if="esperando || estado === 'cargando'" class="esqueleto" aria-hidden="true"><span v-for="n in 3" :key="n"></span></div>
                <div v-else-if="estado === 'error'" class="hoja-error" role="alert">
                    <p>{{ tiempoAgotado ? $t('busqueda.tardo') : $t('busqueda.error') }}</p>
                    <p v-if="error" class="hoja-detalle">{{ error }}</p>
                    <button type="button" class="btn-mas" @click="$emit('reintentar')">{{ $t('busqueda.reintentar') }}</button>
                </div>
                <div v-else-if="vacio" class="hoja-vacio">
                    <p>{{ $t('busqueda.vacio', { texto }) }}</p>
                    <p>{{ $t('busqueda.sugerencias') }}</p>
                    <ul><li>{{ $t('busqueda.sugerencia1') }}</li><li>{{ $t('busqueda.sugerencia2') }}</li><li>{{ $t('busqueda.sugerencia3') }}</li><li>{{ $t('busqueda.sugerencia4') }}</li></ul>
                </div>
                <slot v-else></slot>
            </div>
            <slot name="pie"></slot>
        </div>
        <p class="solo-lectores" role="status" aria-live="polite">{{ anuncio }}</p>
        <div v-if="zoom" class="zoom" role="dialog" aria-modal="true" :aria-label="zoom.titulo" @click.self="cerrarImagen" @keydown.tab="atrapar">
            <div class="zoom-caja">
                <h3>{{ zoom.titulo }}</h3>
                <img :src="zoom.src" :alt="zoom.titulo">
                <div class="zoom-acciones">
                    <button type="button" class="btn-mas" @click="descargar">{{ $t('busqueda.descargar') }}</button>
                    <button type="button" class="btn-mas sec" ref="cancelarZoom" @click="cerrarImagen">{{ $t('busqueda.cancelar') }}</button>
                </div>
            </div>
        </div>
    </section>
</template>
<script>
import FiltrosBusqueda from './FiltrosBusqueda.vue';
import { TIPOS, TIPOS_CON_FILTRO } from '../../portada/busqueda.js';
import { tinteDe } from '../../portada/decidir.js';
import { urlSegura } from '../../portada/busqueda.js';

export default {
    components: { FiltrosBusqueda },
    props: {
        abierta: Boolean, esperando: Boolean, libros: Boolean, simple: Boolean, corta: Boolean, instantanea: Boolean,
        tipo: { type: String, default: 'contenido' }, estado: { type: String, default: 'cargando' },
        texto: String, total: Object, tiempo: Number, sugerido: String, corregido: Boolean, error: String,
        grado: { type: String, default: 'no' }, asignatura: { type: String, default: 'no' },
        vacio: Boolean, tiempoAgotado: Boolean, contados: { type: Number, default: 0 }, arriba: { type: Number, default: 92 },
    },
    emits: ['cerrar', 'cambiar-tipo', 'reintentar', 'usar-sugerencia', 'aplicar-filtros'],
    data() { return { TIPOS, ICONOS: { contenido: 'fa-book-open', imagenes: 'fa-image', videos: 'fa-video', metafactos: 'fa-sitemap' }, zoom: null, anuncio: '', entro: this.instantanea, focoPrevio: null }; },
    computed: {
        patron() { return tinteDe(this.tipo).patron; },
        conFiltros() { return TIPOS_CON_FILTRO.includes(this.tipo); },
        cerrarZoom() { return !!this.zoom; },
    },
    watch: {
        // Al llegar resultados el foco pasa al encabezado y se anuncia el total.
        estado(nuevo, viejo) {
            if (nuevo !== 'listo' || viejo === 'listo') return;
            this.anuncio = this.$t('busqueda.anuncio', { n: this.total ? this.total.numero_registros : this.contados });
            // El foco pasa al encabezado solo si no estaba ya dentro de la hoja (si no, se rompe la navegación con flechas entre pestañas).
            this.$nextTick(() => { if (this.$refs.titulo && !this.$el.contains(document.activeElement)) this.$refs.titulo.focus({ preventScroll: true }); });
        },
        total() { if (this.estado === 'listo' && this.total) this.anuncio = this.$t('busqueda.anuncio', { n: this.total.numero_registros }); },
    },
    mounted() {
        // La hoja nace abajo y sube un fotograma después (transform/opacity); restaurada desde caché ya nace arriba.
        if (!this.entro) requestAnimationFrame(() => requestAnimationFrame(() => { this.entro = true; }));
        if (this.estado === 'listo') {
            this.anuncio = this.$t('busqueda.anuncio', { n: this.total ? this.total.numero_registros : '' });
            this.$nextTick(() => this.$refs.titulo && this.$refs.titulo.focus({ preventScroll: true }));
        }
    },
    methods: {
        // Flechas, Inicio y Fin mueven el foco entre pestañas; se activan con Intro o Espacio (así recorrerlas no llena el historial).
        mover(d) {
            const actual = TIPOS.indexOf(document.activeElement?.id?.replace('tab-', '') ?? this.tipo);
            this.irA((Math.max(actual, 0) + d + TIPOS.length) % TIPOS.length);
        },
        irA(i) {
            const el = document.getElementById('tab-' + TIPOS[i]);
            if (el) { el.tabIndex = 0; el.focus(); }
        },
        abrirImagen(z) {
            this.focoPrevio = document.activeElement;
            this.zoom = z;
            this.$nextTick(() => this.$refs.cancelarZoom?.focus());
        },
        cerrarImagen() {
            this.zoom = null;
            this.$nextTick(() => { if (this.focoPrevio && document.contains(this.focoPrevio)) this.focoPrevio.focus(); this.focoPrevio = null; });
        },
        // El visor es modal: Tab no sale de él.
        atrapar(e) {
            const f = [...e.currentTarget.querySelectorAll('button, [href], [tabindex]:not([tabindex="-1"])')];
            if (!f.length) return;
            const i = f.indexOf(document.activeElement);
            const siguiente = e.shiftKey ? (i <= 0 ? f.length - 1 : i - 1) : (i === f.length - 1 ? 0 : i + 1);
            e.preventDefault();
            f[siguiente].focus();
        },
        descargar() {
            if (!urlSegura(this.zoom.src)) return;
            const a = document.createElement('a');
            a.href = this.zoom.src; a.download = this.zoom.titulo + '.png';
            document.body.appendChild(a); a.click(); document.body.removeChild(a);
        },
        subir() { if (this.$refs.cuerpo) this.$refs.cuerpo.scrollTop = 0; },
    },
};
</script>
