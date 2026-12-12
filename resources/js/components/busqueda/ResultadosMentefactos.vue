<template>
    <div>
        <div class="contenedor_imagenes">
            <figure v-for="(m, i) in datos" :key="i" class="imagen_busqueda" :style="{ '--i': i }">
                <button type="button" class="imagen-boton" :aria-label="$t('busqueda.ampliar') + ': ' + m.datos.tema" @click="$emit('abrir', { src: '/metafactos/' + m.datos.ruta, titulo: m.datos.tema })">
                    <img :src="'/metafactos/' + m.datos.ruta" :alt="m.datos.tema" loading="lazy">
                </button>
                <figcaption class="texto_imagen">{{ m.datos.tema }}</figcaption>
            </figure>
        </div>
        <p v-if="errorMas" class="hoja-detalle" role="alert">{{ $t('busqueda.error') }}</p>
        <div class="mas" v-if="!agotado && datos.length > 0">
            <button type="button" class="btn-mas" :disabled="cargando" @click="$emit('mas')">{{ $t('busqueda.masResultados') }}</button>
        </div>
        <p v-else-if="agotado" class="final">{{ $t('busqueda.final') }}</p>
    </div>
</template>
<script>
export default {
    props: { datos: { type: Array, required: true }, agotado: Boolean, cargando: Boolean, errorMas: { type: String, default: '' } },
    emits: ['mas', 'abrir'],
};
</script>
