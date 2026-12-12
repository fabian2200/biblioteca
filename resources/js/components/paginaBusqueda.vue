<template lang="">
    <div id="fondo">
        <div class="portada-escena" ref="escena" aria-hidden="true"></div>
        <div class="portada-ctl" v-if="escenaLista && !enfocada && fase === 'portada'">
            <button type="button" @click="saltarIntro">{{ $t('portada.saltar') }} ▸</button>
        </div>
        <div class="app-content container center-layout mt-2" id="pagina_busqueda">
        <div class="content-overlay"></div>
        <div class="content-wrapper" style="padding: 0rem">
            <div class="content-header row">
            </div>
            <div class="content-body">
                <div class="row full-height-vh-with-nav">
                    <div class="col-12 d-flex align-items-center justify-content-center">
                        <form id="form-data" style="width: 100%; top: -36px; position: relative;" class="d-flex align-items-center justify-content-center"
                            action="{{ route('busqueda') }}" method="GET" @submit.prevent>
                            <div class="col-lg-6 col-10">
                                <img class="mx-auto d-block pb-3 pt-4 width-65-per" id="img_logo_biblioped"
                                :src="`img/logo_1_2.png`" alt="BiblioPED, Tu biblioteca al alcance"
                                :role="fase !== 'portada' ? 'button' : null" :tabindex="fase !== 'portada' ? 0 : null"
                                :aria-label="fase !== 'portada' ? $t('busqueda.volver') : null"
                                @click="fase !== 'portada' && cerrar()" @keydown.enter="fase !== 'portada' && cerrar()" @keydown.space.prevent="fase !== 'portada' && cerrar()">
                                <fieldset class="form-group position-relative" ref="campo" :class="{ 'busca-pulso': fase === 'buscando' }">
                                    <input id="speechToText" name="textoBusqueda" type="text"
                                        class="form-control form-control-lg input-lg round" 
                                        placeholder="Ingresa la palabra clave..." maxlength="100" @keydown.enter.prevent @keyup.enter="BuscarConTexto" @focus="precargar">
                                    <div class="form-control-position" style="right: 16px">
                                        <i ref="microfono" style="cursor: pointer" class="feather icon-mic font-medium-4" id="microfono"
                                        @click.prevent="BuscarConAudio"></i>
                                    </div>
                                </fieldset>
                                <div class="row py-2" :inert="fase !== 'portada'">
                                    <div class="col-12 text-center">
                                        <button type="submit" style="width: 208px; height: 44px; padding-top: 13px;"
                                        @click.prevent="BuscarConTexto" class="btn btn-primary btn-md" :class="{ hundido }" aria-label="Buscar"><i
                                                class="feather icon-search"></i> Buscar</button>
                                        <div class="btn-group mr-1" style="margin-left: 10px">
                                            <select id="tipoBusqueda" name="tipoBusqueda" aria-label="Tipo de búsqueda" style="width: 208px;    background-color: var(--bp-aviso-fondo) !important;width: 208px;border-color: var(--bp-aviso-fondo) !important;" class="btn btn-warning" @change="precargarTipo">
                                                <option class="text-left" value="contenido">Buscar Contenido</option>
                                                <option class="text-left" value="imagenes">Buscar Imagenes</option>
                                                <option class="text-left" value="videos">Buscar Videos</option>
                                                <option class="text-left" value="metafactos">Buscar Mentefactos</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
        <HojaResultados v-if="hojaMontada" ref="hoja" :abierta="hojaAbierta" :esperando="fase === 'buscando'" :libros="cal.libros" :simple="modoV === 'simple'" :corta="corta" :instantanea="restaurada"
            :tipo="consulta.tipo" :estado="busq.estado" :texto="busq.texto" :total="busq.total" :tiempo="busq.tiempo" :sugerido="busq.sugerido"
            :corregido="busq.corregido" :error="busq.error" :grado="consulta.grado" :asignatura="consulta.asignatura" :vacio="vacio"
            :contados="busq.datos.length" :arriba="arriba" :tiempo-agotado="busq.tiempoAgotado"
            @cerrar="cerrar" @cambiar-tipo="cambiarTipo" @reintentar="reintentar" @usar-sugerencia="usarSugerencia" @aplicar-filtros="aplicarFiltros">
            <component :is="listaDe(consulta.tipo)" :datos="busq.datos" :texto="busq.texto" :agotado="busq.agotado" :cargando="busq.cargandoMas" :error-mas="busq.errorMas"
                @mas="busq.masResultados()" @abrir="$refs.hoja.abrirImagen($event)" />
            <template #pie>
                <Paginador v-if="conPaginas" :pagina="consulta.pagina" :paginas="busq.total.paginas_consulta" @ir="irAPagina" />
            </template>
        </HojaResultados>
    </div>
</template>
<script>
import { defineAsyncComponent } from 'vue';
import * as busquedaService from "../services/busqueda";
import { modoPortada, modoViaje, calendarioBusqueda } from "../portada/decidir.js";
import { leerConsulta, aQuery, claveCache, esCanonica, TIPOS_CON_FILTRO } from "../portada/busqueda.js";
import { useBusqueda, cacheBusqueda } from "../stores/busqueda.ts";
import "../../css/portada.css";

const CLAVE_INTRO = 'portada.introVista';

// La hoja y sus listas se cargan aparte (y se precargan al enfocar el buscador): no pesan en la portada inicial.
const cargadores = {
    hoja: () => import('./busqueda/HojaResultados.vue'),
    paginador: () => import('./busqueda/Paginador.vue'),
    contenido: () => import('./busqueda/ResultadosContenido.vue'),
    imagenes: () => import('./busqueda/ResultadosImagenes.vue'),
    videos: () => import('./busqueda/ResultadosVideos.vue'),
    metafactos: () => import('./busqueda/ResultadosMentefactos.vue'),
};
const asincrono = c => defineAsyncComponent(c);
const LISTAS = { contenido: asincrono(cargadores.contenido), imagenes: asincrono(cargadores.imagenes), videos: asincrono(cargadores.videos), metafactos: asincrono(cargadores.metafactos) };
const esperar = ms => new Promise(r => setTimeout(r, ms));

export default {
    components: { HojaResultados: asincrono(cargadores.hoja), Paginador: asincrono(cargadores.paginador) },
    data() {
        return {
        text: '',
        correctedText: '',
        hunspell: null,
        escenaLista: false,
        enfocada: false,
        escena3d: null,
        modoV: 'simple',
        fase: 'portada', // portada → buscando → resultados
        cal: { viaje: false, libros: false, minMs: 0, maxMs: 8000 },
        consulta: { texto: '', tipo: 'contenido', pagina: 1, grado: 'no', asignatura: 'no' },
        filtrosMemo: { grado: 'no', asignatura: 'no' },
        hojaMontada: false,
        hojaAbierta: false,
        corta: false,
        restaurada: false,
        arriba: 92,
        hundido: false,
        turno: 0,
        tCierre: null,
        tSoltar: null,
        tHundido: null,
        rafResize: 0,
        origenPendiente: null,
        t0Envio: 0,
        };
    },
    computed: {
        busq() { return useBusqueda(); },
        vacio() { return this.busq.estado === 'listo' && this.busq.datos.length === 0; },
        conPaginas() {
            return this.busq.estado === 'listo' && TIPOS_CON_FILTRO.includes(this.consulta.tipo) && !!this.busq.total && this.busq.total.paginas_consulta > 1;
        },
    },
    watch: {
        '$route.query'() { this.sincronizar(); },
    },
    mounted() {
        this.modoV = modoViaje({ webgl: this.hayWebgl(), reducido: matchMedia('(prefers-reduced-motion: reduce)').matches });
        this.verificarConexion();
        this.iniciarPortada();
        document.addEventListener('keydown', this.alTeclado);
        addEventListener('resize', this.alRedimensionar);
        this.sincronizar();
    },
    beforeUnmount() {
        document.removeEventListener('keydown', this.alTeclado);
        removeEventListener('resize', this.alRedimensionar);
        this.turno++;
        clearTimeout(this.tCierre); clearTimeout(this.tSoltar); clearTimeout(this.tHundido); cancelAnimationFrame(this.rafResize);
        this.detenerPortada();
    },
    methods: {
        // Portada: fondo 3D con intro. Sin WebGL, con "reducir movimiento" o si falla la carga, queda la imagen de siempre.
        async iniciarPortada() {
            const body = document.body;
            body.classList.add('portada');
            const conBusqueda = !!leerConsulta(this.$route.query); // entrada directa o vuelta: sin intro y con la cámara ya adelantada
            const modo = modoPortada({
                webgl: this.hayWebgl(),
                reducido: matchMedia('(prefers-reduced-motion: reduce)').matches,
                introVista: this.introVista() || conBusqueda,
            });
            if (modo === 'estatica') { this.enfocar(true); this.listaPortada(); return; }
            // El fondo crema y la píldora se ven ya; la escena aparece encima en cuanto carga.
            body.classList.add(modo === 'intro' ? 'portada-intro' : 'portada-3d-sin-intro', 'portada-3d');
            this.listaPortada();
            try {
                const { crearEscena } = await import('../portada/escena.js');
                if (!body.classList.contains('portada')) return; // ya se salió de la portada mientras cargaba
                this.escena3d = crearEscena(this.$refs.escena, { modo, alEnfocar: this.enfocar, adelantada: conBusqueda });
                this.escenaLista = true;
                body.classList.add('portada-escena-lista');
                this.aplicarEstadoEscena();
                try { sessionStorage.setItem(CLAVE_INTRO, '1'); } catch (e) { /* modo privado: la intro volverá a verse */ }
            } catch (e) {
                console.warn('Portada 3D no disponible', e);
                body.classList.remove('portada-intro', 'portada-3d-sin-intro', 'portada-3d', 'portada-escena-lista');
                this.enfocar(true);
            }
        },
        // La escena puede cargar después de que la búsqueda ya empezó: se le cuenta en qué punto está.
        aplicarEstadoEscena() {
            const e = this.escena3d;
            if (!e || this.fase === 'portada') return;
            e.ambiente(this.consulta.tipo);
            if (this.fase === 'buscando' && this.cal.viaje) e.viajar(true);
            e.reposo(this.fase === 'resultados');
        },
        // Ya está decidido qué se ve (3D o respaldo): se levanta el velo de carga del blade.
        listaPortada() {
            // Dos fotogramas después: así el CSS de la portada ya se pintó y no se ve ni un instante el estilo anterior.
            requestAnimationFrame(() => requestAnimationFrame(() => document.documentElement.classList.remove('portada-cargando')));
        },
        detenerPortada() {
            this.listaPortada();
            if (this.escena3d) this.escena3d.destruir();
            this.escena3d = null;
            document.body.classList.remove('portada', 'portada-3d', 'portada-intro', 'portada-3d-sin-intro', 'portada-enfocada', 'portada-escena-lista', 'portada-buscando', 'portada-resultados');
        },
        enfocar(valor) {
            this.enfocada = valor;
            document.body.classList.toggle('portada-enfocada', valor);
        },
        saltarIntro() { if (this.escena3d) this.escena3d.saltar(); },
        hayWebgl() {
            try {
                const c = document.createElement('canvas');
                return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl')));
            } catch (e) { return false; }
        },
        introVista() {
            try { return sessionStorage.getItem(CLAVE_INTRO) === '1'; } catch (e) { return false; }
        },

        // ---------- Búsqueda dentro de la portada ----------
        listaDe(tipo) { return LISTAS[tipo] || LISTAS.contenido; },
        precargar() { cargadores.hoja(); cargadores.paginador(); cargadores.contenido(); },
        precargarTipo(e) { const c = cargadores[e.target.value]; if (c) c(); },
        // Lee ?q= y deja la portada en el estado que corresponde (cerrada, buscando o con la hoja abierta).
        async sincronizar() {
            const c = leerConsulta(this.$route.query);
            if (!c) { this.cerrarVista(); return; }
            // Tipo o página inválidos, parámetros de más o texto largo: se reemplaza la URL por la canónica y el cambio de ruta vuelve a sincronizar.
            if (!esCanonica(this.$route.query)) { this.$router.replace({ path: '/', query: aQuery(c) }); return; }
            const b = this.busq;
            const igual = this.hojaAbierta && b.estado !== 'inactivo' && claveCache(c) === claveCache({ texto: b.texto, tipo: b.tipo, pagina: b.pagina, grado: b.grado, asignatura: b.asignatura });
            if (igual) { this.consulta = c; this.sincronizarCampos(c); return; } // p. ej. el texto corregido que acabamos de poner en la URL
            this.consulta = c;
            if (TIPOS_CON_FILTRO.includes(c.tipo)) this.filtrosMemo = { grado: c.grado, asignatura: c.asignatura };
            this.sincronizarCampos(c);
            const mio = ++this.turno;
            if (this.escena3d) this.escena3d.ambiente(c.tipo);
            if (this.hojaAbierta) {
                await b.buscar(c);
                if (mio === this.turno) this.despues(c);
                return;
            }
            const enCache = !!cacheBusqueda.get(claveCache(c));
            const origen = this.origenPendiente || (enCache ? 'restaurar' : 'directa');
            this.origenPendiente = null;
            await this.comenzar(origen, c, enCache, mio);
        },
        async comenzar(origen, c, enCache, mio) {
            const b = this.busq;
            this.cal = calendarioBusqueda({ modo: this.modoV, origen, enCache });
            this.corta = origen !== 'envio';
            this.restaurada = origen === 'restaurar';
            const t0 = origen === 'envio' && this.t0Envio ? this.t0Envio : performance.now();
            this.fase = 'buscando';
            // La hoja se abre ya, con la espera (libros o esqueleto) dentro; el viaje de cámara y el logo en la esquina ocurren a la vez.
            clearTimeout(this.tCierre);
            this.hojaMontada = true;
            this.hojaAbierta = true;
            document.body.classList.toggle('portada-buscando', this.cal.viaje);
            document.body.classList.add('portada-resultados');
            if (this.escena3d) {
                this.escena3d.ambiente(c.tipo);
                if (this.cal.viaje) this.escena3d.viajar(true);
            }
            // En una recarga el logo y las fuentes aún pueden estar cargando: medir ahora dejaría el logo fuera de pantalla.
            await this.layoutEstable();
            if (mio !== this.turno) return;
            this.colocarLogo(origen === 'envio' && this.cal.viaje, true);
            let tope = 0;
            const limite = new Promise(res => { tope = setTimeout(() => res('tope'), Math.max(0, this.cal.maxMs - (performance.now() - t0))); });
            const r = await Promise.race([b.buscar(c), limite]);
            clearTimeout(tope);
            if (mio !== this.turno) return;
            if (r === 'tope') b.agotarTiempo('');
            const falta = this.cal.minMs - (performance.now() - t0);
            if (falta > 0) await esperar(falta);
            if (mio !== this.turno) return;
            this.mostrarResultados();
            this.despues(c);
        },
        // Termina la espera: la hoja (ya abierta) deja paso a los resultados y la escena baja a reposo.
        mostrarResultados() {
            this.colocarLogo(false, true); // por si el diseño cambió durante la espera (imagen, fuentes, tamaño de ventana)
            this.fase = 'resultados';
            document.body.classList.remove('portada-buscando');
            document.body.classList.add('portada-resultados');
            if (this.escena3d) this.escena3d.reposo(true);
        },
        // Si el corrector cambió el texto, la URL pasa al texto corregido (sin añadir historial) y se precarga la página siguiente.
        despues(c) {
            const b = this.busq;
            if (b.estado !== 'listo') return;
            if (b.corregido && b.texto !== c.texto) this.$router.replace({ path: '/', query: aQuery({ ...c, texto: b.texto }) });
            if (b.total && TIPOS_CON_FILTRO.includes(c.tipo) && c.pagina < b.total.paginas_consulta) b.precargar({ ...c, texto: b.texto, pagina: c.pagina + 1 });
        },
        cerrarVista() {
            this.turno++;
            this.busq.cerrar();
            if (this.fase === 'portada' && !this.hojaMontada) return;
            this.hojaAbierta = false;
            this.fase = 'portada';
            document.body.classList.remove('portada-buscando', 'portada-resultados');
            if (this.escena3d) { this.escena3d.reposo(false); this.escena3d.viajar(false); this.escena3d.ambiente('contenido'); }
            this.soltar();
            const campo = document.getElementById('speechToText');
            if (campo) campo.focus({ preventScroll: true });
            clearTimeout(this.tCierre);
            this.tCierre = setTimeout(() => { if (!this.hojaAbierta) this.hojaMontada = false; }, 600);
        },
        cerrar() { this.$router.push({ path: '/' }); },
        alTeclado(e) {
            if (e.key === 'Escape' && this.fase !== 'portada') this.cerrar(); // también durante la espera: cancela la búsqueda
        },
        alRedimensionar() {
            if (this.rafResize) return;
            this.rafResize = requestAnimationFrame(() => { this.rafResize = 0; if (this.fase !== 'portada') this.colocarLogo(false, this.fase === 'resultados'); });
        },
        sincronizarCampos(c) {
            const campo = document.getElementById('speechToText');
            const tipo = document.getElementById('tipoBusqueda');
            if (campo) campo.value = c.texto;
            if (tipo) tipo.value = c.tipo;
        },
        // Logo a la esquina (y el buscador arriba cuando la hoja ya está): solo transform, sin tocar el layout.
        // Espera a la imagen del logo y a las fuentes (con tope de 1,5 s) y a un fotograma: solo entonces las medidas son las finales.
        async layoutEstable() {
            const logo = document.getElementById('img_logo_biblioped');
            const esperas = [];
            if (logo && !(logo.complete && logo.naturalWidth)) esperas.push(new Promise(res => { logo.addEventListener('load', res, { once: true }); logo.addEventListener('error', res, { once: true }); }));
            if (document.fonts && document.fonts.status !== 'loaded') esperas.push(document.fonts.ready);
            if (esperas.length) await Promise.race([Promise.all(esperas), esperar(1500)]);
            await new Promise(res => requestAnimationFrame(() => res()));
        },
        colocarLogo(animar, conBuscador = false) {
            const logo = document.getElementById('img_logo_biblioped');
            const campo = this.$refs.campo;
            if (!logo || !campo) return;
            [logo, campo].forEach(el => { el.style.transition = 'none'; el.style.transform = ''; });
            const lr = logo.getBoundingClientRect();
            const fr = campo.getBoundingClientRect();
            const ancho = innerWidth >= 1280;
            const dl = ancho ? { x: 18, y: 12, w: 150 } : { x: 12, y: 10, w: 110 };
            const sl = dl.w / lr.width;
            const sf = ancho ? .78 : Math.min(.9, (innerWidth - 24) / fr.width);
            const df = ancho ? { x: 190, y: 14 } : { x: 12, y: dl.y + lr.height * sl + 8 };
            this.arriba = ancho ? 92 : Math.round(df.y + fr.height * sf + 10);
            void logo.offsetWidth;
            const anim = animar ? 'transform .7s cubic-bezier(.2,.8,.2,1)' : 'none';
            logo.style.transition = anim; logo.style.transformOrigin = '0 0';
            logo.style.transform = `translate(${dl.x - lr.left}px, ${dl.y - lr.top}px) scale(${sl})`;
            campo.style.transition = anim; campo.style.transformOrigin = '0 0';
            if (conBuscador) campo.style.transform = `translate(${df.x - fr.left}px, ${df.y - fr.top}px) scale(${sf})`;
        },
        soltar() {
            const logo = document.getElementById('img_logo_biblioped');
            const campo = this.$refs.campo;
            [logo, campo].forEach(el => { if (el) { el.style.transition = 'transform .6s cubic-bezier(.2,.8,.2,1)'; el.style.transform = ''; } });
            clearTimeout(this.tSoltar);
            this.tSoltar = setTimeout(() => { [logo, campo].forEach(el => { if (el && this.fase === 'portada') { el.style.transition = ''; el.style.transformOrigin = ''; } }); }, 700);
        },
        cambiarTipo(tipo) {
            const f = this.filtrosMemo;
            this.$router.push({ path: '/', query: aQuery({ texto: this.consulta.texto, tipo, grado: f.grado, asignatura: f.asignatura }) });
        },
        aplicarFiltros({ grado, asignatura }) {
            this.$router.replace({ path: '/', query: aQuery({ ...this.consulta, pagina: 1, grado, asignatura }) });
        },
        irAPagina(n) {
            this.$router.replace({ path: '/', query: aQuery({ ...this.consulta, pagina: n }) });
            if (this.$refs.hoja) this.$refs.hoja.subir();
        },
        usarSugerencia() {
            this.$router.push({ path: '/', query: aQuery({ ...this.consulta, texto: this.busq.sugerido, pagina: 1 }) });
        },
        reintentar() { const mio = ++this.turno; this.busq.buscar(this.consulta).then(() => { if (mio === this.turno) this.despues(this.consulta); }); },
        async lanzar(texto, tipo) {
            if (!texto.trim()) { toastr.warning(this.$t('busqueda.escribe')); return; }
            this.origenPendiente = this.hojaAbierta ? null : 'envio';
            this.t0Envio = performance.now();
            this.hundido = true;
            clearTimeout(this.tHundido);
            this.tHundido = setTimeout(() => { this.hundido = false; }, 220);
            const fallo = await this.$router.push({ path: '/', query: aQuery({ texto, tipo }) });
            if (fallo) this.origenPendiente = null; // misma URL: no hay navegación, nada que animar
        },
        async BuscarConAudio() {
            var elemento = this.$refs.microfono;
            var self = this;
            elemento.style.color = "green";
            var recognition = new webkitSpeechRecognition();
            recognition.lang = "es-US";

            recognition.onresult = function (event) {
                var resultadovoz = document.getElementById('speechToText').value = event.results[0][0].transcript;
                elemento.style.color = "#404e67";
                if (resultadovoz != "") {
                    var tipo = document.getElementById("tipoBusqueda").value;
                    setTimeout(() => self.lanzar(resultadovoz, tipo), 1000);
                }
            }
            recognition.start();
        },
        async BuscarConTexto() {
            await this.lanzar(document.getElementById("speechToText").value, document.getElementById("tipoBusqueda").value);
        },
        async verificarConexion() {
            await busquedaService.verificarConexion().then(response => { 
                if (response.data == 0) {
                    document.getElementById("microfono").style.display = "none";
                    return 0;
                }else{
                    return 1;
                }
            });
        },
    }
}
</script>
<style>
    #fondo{
        background-image: url('/img/fondo_inicio.png') !important; 
        background-size: 100% 100%;
    }

    #pagina_busqueda {
        max-width: 100%; 
        height: 90vh; 
        margin-top: 0.5rem !important;
        backdrop-filter: blur(4px);
    }

    .pt-4, .py-4 {
        padding-top: 4.5rem !important;
    }
    .pb-3, .py-3 {
        padding-bottom: 1rem !important;
    }

    #img_logo_biblioped {
        position: relative; 
        left: -2%;
        width: 740px !important;
    }

    @media (max-width: 1370px) {
        #img_logo_biblioped {
           width: 100% !important;
        }  
    }
</style>