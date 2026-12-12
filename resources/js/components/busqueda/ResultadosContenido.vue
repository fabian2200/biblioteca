<template>
    <ul class="lista-resultados">
        <li v-for="(item, i) in filas" :key="item.contenido_busqueda.id_contenido + '-' + i" class="fila" :style="{ '--i': i }">
            <div class="fila-texto">
                <p class="fila-titulo">
                    <router-link :to="'/contenido/' + item.contenido_busqueda.id_contenido + '/' + item.contenido_busqueda.tipo_contenido">{{ item.contenido_busqueda.titulo }}</router-link>
                </p>
                <p class="fila-parrafo" v-html="$sanear(item.parrafo)"></p>
                <p class="fila-meta">
                    <span>{{ $t('busqueda.grado', { n: item.contenido_busqueda.grado }) }}</span>
                    <strong>{{ item.contenido_busqueda.tipo_contenido == 'N' ? $t('busqueda.asignatura') : $t('busqueda.modulo') }}</strong>
                    <span>{{ item.contenido_busqueda.asignatura }}</span>
                </p>
            </div>
            <img v-if="item.contenido_busqueda.imagen" class="fila-imagen" :src="item.contenido_busqueda.imagen" alt="" loading="lazy">
        </li>
    </ul>
</template>
<script>
export default {
    props: { datos: { type: Array, required: true }, texto: { type: String, default: '' } },
    computed: {
        // Con la búsqueda moderna el servidor ya entrega el fragmento recortado y con <mark>; si no, se recorta a 70 palabras y se resalta.
        filas() {
            return this.datos.map(item => {
                let p = item.parrafo;
                if (p != null && !p.includes('<mark>')) {
                    p = p.split(' ').slice(0, 70).join(' ') + '...';
                    if (this.texto) p = p.replace(this.texto, '<strong>' + this.texto + '</strong>');
                }
                return { ...item, parrafo: p };
            });
        },
    },
};
</script>
