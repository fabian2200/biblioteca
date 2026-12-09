<template>
    <div class="content-center p-5" style="background-color: #f5f7fa">
        <div class="content-wrapper">
            <h1 id="titulo-uso">{{ $t('uso.titulo') }}</h1>
            <p class="text-muted">{{ $t('uso.descripcion', { desde: datos ? datos.desde : '…' }) }}</p>
            <div class="btn-group mb-2" role="group" :aria-label="$t('uso.periodo')">
                <button v-for="d in periodos" :key="d" type="button" class="btn" :class="d === dias ? 'btn-primary' : 'btn-outline-primary'"
                    :data-dias="d" @click="cargar(d)">{{ $t('uso.ultimosDias', { dias: d }) }}</button>
            </div>

            <div v-if="cargando" class="text-muted">{{ $t('uso.cargando') }}</div>
            <div v-else-if="error" class="alert alert-danger">{{ $t('uso.error') }}</div>
            <div v-else-if="datos" class="row">
                <div v-for="seccion in secciones" :key="seccion.clave" class="col-lg-6 mb-2">
                    <div class="card h-100" :id="'uso-' + seccion.clave">
                        <div class="card-header"><h4 class="card-title">{{ seccion.titulo }}</h4></div>
                        <div class="card-body">
                            <p v-if="!filas(seccion).length" class="text-muted vacio">{{ $t('uso.vacio') }}</p>
                            <div v-for="(fila, i) in filas(seccion)" :key="i" class="mb-1">
                                <div class="d-flex justify-content-between">
                                    <span class="texto-fila">{{ fila.etiqueta }}</span><strong>{{ fila.valor }}</strong>
                                </div>
                                <div class="progress" style="height: 6px"><div class="progress-bar" role="progressbar" :style="{ width: fila.porcentaje + '%' }" :aria-label="fila.etiqueta" :aria-valuenow="fila.porcentaje" aria-valuemin="0" aria-valuemax="100"></div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { estadisticasUso } from '../services/admin';

export default {
    name: 'estadisticasUso',
    data() {
        return {
            periodos: [7, 30, 90],
            dias: 30,
            datos: null,
            cargando: true,
            error: false,
        };
    },
    computed: {
        secciones() {
            return [
                { clave: 'sin_resultado', titulo: this.$t('uso.sin_resultado.titulo'), etiqueta: f => f.texto, valor: f => f.veces },
                { clave: 'mas_buscadas', titulo: this.$t('uso.mas_buscadas.titulo'), etiqueta: f => f.texto, valor: f => f.veces },
                { clave: 'mas_consultado', titulo: this.$t('uso.mas_consultado.titulo'), etiqueta: f => f.titulo || this.$t('uso.contenido', { id: f.id }), valor: f => f.veces },
                { clave: 'por_curso', titulo: this.$t('uso.por_curso.titulo'), etiqueta: f => this.$t('uso.curso', { asignatura: f.asignatura, grado: f.grado }), valor: f => f.consultas },
            ];
        },
    },
    mounted() {
        this.cargar(30);
    },
    methods: {
        async cargar(dias) {
            this.dias = dias;
            this.cargando = true;
            this.error = false;
            try {
                this.datos = (await estadisticasUso(dias)).data;
            } catch (e) {
                this.error = true;
            } finally {
                this.cargando = false;
            }
        },
        // Una fila por elemento, con la barra proporcional al mayor valor de su lista.
        filas(seccion) {
            const lista = (this.datos && this.datos[seccion.clave]) || [];
            const maximo = Math.max(1, ...lista.map(seccion.valor));
            return lista.map(f => ({ etiqueta: seccion.etiqueta(f), valor: seccion.valor(f), porcentaje: Math.round(100 * seccion.valor(f) / maximo) }));
        },
    },
};
</script>
