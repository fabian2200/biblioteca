<template>
    <div>
        <p v-if="imagenes.length === 0" class="hoja-vacio">{{ $t('busqueda.vacio', { texto }) }}</p>
        <div class="contenedor_imagenes">
            <figure v-for="(img, i) in imagenes" :key="i" class="imagen_busqueda" :style="{ '--i': i }">
                <button type="button" class="imagen-boton" :aria-label="$t('busqueda.ampliar') + ': ' + img.titulo" @click="$emit('abrir', { src: img.src, titulo: img.titulo })">
                    <img :src="img.src" :alt="img.titulo" loading="lazy">
                </button>
                <figcaption class="texto_imagen"><router-link :to="img.ruta">{{ img.titulo }}</router-link></figcaption>
            </figure>
        </div>
        <p v-if="errorMas" class="hoja-detalle" role="alert">{{ $t('busqueda.error') }}</p>
        <div class="mas" v-if="!agotado && imagenes.length > 0">
            <button type="button" class="btn-mas" :disabled="cargando" @click="$emit('mas')">{{ $t('busqueda.masResultados') }}</button>
        </div>
        <p v-else-if="agotado" class="final">{{ $t('busqueda.final') }}</p>
    </div>
</template>
<script>
export default {
    props: { datos: { type: Array, required: true }, texto: { type: String, default: '' }, agotado: Boolean, cargando: Boolean, errorMas: { type: String, default: '' } },
    emits: ['mas', 'abrir'],
    computed: {
        // Cada contenido trae un documento HTML: se leen sus <img> en un documento inerte (no ejecuta scripts ni carga imágenes).
        imagenes() {
            const r = [];
            for (const e of this.datos) {
                const doc = new DOMParser().parseFromString(e.datos.cont_documento || '', 'text/html');
                doc.querySelectorAll('img').forEach(el => {
                    const src = el.getAttribute('src');
                    if (src) r.push({ src, titulo: e.datos.titulo, ruta: '/contenido/' + e.datos.id_contenido + '/' + e.datos.tipo_contenido });
                });
            }
            return r;
        },
    },
};
</script>
