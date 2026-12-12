<template>
    <form class="filtros-busqueda" @submit.prevent="aplicar" :aria-label="$t('busqueda.filtros')">
        <label>
            <span><i class="fas fa-graduation-cap" aria-hidden="true"></i>{{ $t('busqueda.gradoEtiqueta') }}</span>
            <select v-model="gradoLocal">
                <option value="no">{{ $t('busqueda.todosGrados') }}</option>
                <option v-for="n in 11" :key="n" :value="String(n)">{{ $t('busqueda.gradoOpcion', { n }) }}</option>
            </select>
        </label>
        <label>
            <span><i class="fas fa-book" aria-hidden="true"></i>{{ $t('busqueda.asignatura') }}</span>
            <select v-model="asignaturaLocal">
                <option value="no">{{ $t('busqueda.todasAsignaturas') }}</option>
                <option v-for="a in ASIGNATURAS" :key="a" :value="a">{{ a }}</option>
            </select>
        </label>
        <button type="submit" class="filtros-aplicar"><i class="fas fa-filter" aria-hidden="true"></i>{{ $t('busqueda.aplicar') }}</button>
        <button v-if="grado !== 'no' || asignatura !== 'no'" type="button" class="filtros-limpiar" @click="$emit('limpiar')"><i class="fas fa-eraser" aria-hidden="true"></i>{{ $t('busqueda.limpiar') }}</button>
    </form>
</template>
<script>
// Mismas asignaturas que el filtro anterior (components/filtro/filtro.vue), sin repetidas.
const ASIGNATURAS = [
        'LENGUAJE',
        'MATEMÁTICAS',
        'EDUCACIÓN AMBIENTAL',
        'CÁTEDRA DE LA PAZ',
        'EDUCACIÓN SEXUAL',
        'QUÍMICA',
        'BIOLOGÍA',
        'INGLÉS',
        'CONSTITUCIÓN POLÍTICA',
        'SOCIALES',
        'FILOSOFIA',
        'FÍSICA',
        'URBANIDAD, ÉTICA Y VALORES',
        'TECNOLOGÍA E INFORMÁTICA',
        'RELIGION',
        'EMPRENDIMIENTO',
        'CIENCIAS NATURALES',
        'Competencia Ciudadana',
        'LECTURA CRÍTICA',
        'MATEMATICAS',
        'COMPETENCIAS CIUDADANAS'
];

export default {
    props: { grado: { type: String, default: 'no' }, asignatura: { type: String, default: 'no' } },
    emits: ['aplicar', 'limpiar'],
    data() { return { ASIGNATURAS, gradoLocal: this.grado, asignaturaLocal: this.asignatura }; },
    watch: {
        grado(v) { this.gradoLocal = v; },
        asignatura(v) { this.asignaturaLocal = v; },
    },
    methods: {
        aplicar() { this.$emit('aplicar', { grado: this.gradoLocal, asignatura: this.asignaturaLocal }); },
    },
};
</script>
