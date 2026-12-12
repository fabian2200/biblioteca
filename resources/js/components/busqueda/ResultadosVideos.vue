<template>
    <ul class="lista-resultados">
        <li v-for="(item, i) in datos" :key="i" class="fila fila-video" :style="{ '--i': i }">
            <div class="fila-texto">
                <p class="fila-titulo"><a :href="destino(item)" @click.prevent="abrir(item)">{{ item.contenido_busqueda.tema }}</a></p>
            </div>
            <video :key="'v' + i" controls preload="none" height="190">
                <source :src="'/videos/' + item.contenido_busqueda.ruta" type="video/mp4">
                <source :src="'/videos/' + item.contenido_busqueda.ruta.split('.')[0] + '.ogg'" type="video/ogg">
            </video>
            <div class="fila-texto">
                <p class="fila-meta">
                    <strong>{{ item.contenido_busqueda.asignatura }}</strong>
                    <strong>{{ $t('busqueda.grado', { n: item.contenido_busqueda.grado }) }}</strong>
                    <span>{{ item.contenido_busqueda.fecha }}</span>
                </p>
                <p class="fila-parrafo">{{ item.contenido_busqueda.parrafo }}</p>
            </div>
        </li>
    </ul>
</template>
<script>
export default {
    props: { datos: { type: Array, required: true }, texto: { type: String, default: '' } },
    methods: {
        tipoDe(item) { return item.contenido_busqueda.tipo_contenido == 'asignatura' ? 'N' : 'T'; },
        destino(item) { return '/contenido-video/' + item.contenido_busqueda.id_original + '/' + this.tipoDe(item) + '/' + item.contenido_busqueda.ruta; },
        abrir(item) { location.href = this.destino(item); },
    },
};
</script>
