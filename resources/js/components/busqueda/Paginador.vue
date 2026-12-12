<template>
    <nav v-if="paginas > 1" class="paginador" :aria-label="$t('busqueda.paginas')">
        <button v-if="pagina > 1" type="button" class="pg" :aria-label="$t('busqueda.anterior')" @click="$emit('ir', pagina - 1)">«</button>
        <template v-if="primera > 1">
            <button type="button" class="pg" :aria-label="$t('busqueda.pagina', { n: 1 })" @click="$emit('ir', 1)">1</button>
            <span class="pg-puntos" aria-hidden="true">…</span>
        </template>
        <button v-for="n in visibles" :key="n" type="button" class="pg" :class="{ activa: n === pagina }"
            :aria-current="n === pagina ? 'page' : null" @click="$emit('ir', n)">{{ n }}</button>
        <template v-if="ultima < paginas">
            <span class="pg-puntos" aria-hidden="true">…</span>
            <button type="button" class="pg" :aria-label="$t('busqueda.pagina', { n: paginas })" @click="$emit('ir', paginas)">{{ paginas }}</button>
        </template>
        <button v-if="pagina < paginas" type="button" class="pg" :aria-label="$t('busqueda.siguiente')" @click="$emit('ir', pagina + 1)">»</button>
    </nav>
</template>
<script>
export default {
    props: { pagina: { type: Number, required: true }, paginas: { type: Number, required: true } },
    emits: ['ir'],
    computed: {
        primera() { return Math.max(1, this.pagina - 4); },
        ultima() { return Math.min(this.paginas, this.pagina + 4); },
        visibles() { const r = []; for (let n = this.primera; n <= this.ultima; n++) r.push(n); return r; },
    },
};
</script>
