import { createRouter, createWebHistory } from 'vue-router'
import { pinia } from './pinia'
import { useSesion } from './stores/sesion'
import { queryDesdeRutaVieja } from './portada/busqueda.js'
import { claseDeRuta, aplicarClase } from './shell/estilo.js'


// Las pantallas de resultados ya no existen: la búsqueda vive en la portada (/?q=...). Las URL viejas redirigen.
const aBusqueda = to => ({ path: '/', query: queryDesdeRutaVieja(to.params) })

const routes = [
  { path: '/resultado-busqueda/:texto/:tipo/:pagina', redirect: aBusqueda },
  { path: '/resultado-imagenes/:texto/:tipo', redirect: aBusqueda },
  { path: '/resultado-videos/:texto/:tipo/:pagina', redirect: aBusqueda },
  { path: '/resultado-metafactos/:texto/:tipo/:pagina', redirect: aBusqueda },
  {
    path: '/',
    name: 'paginaBusqueda',
    component: () => import('./components/paginaBusqueda.vue')
  },
  {
    path: '/contenido/:id/:tipo',
    name: 'ContenidoBusqueda',
    component: () => import('./components/contenido.vue')
  },
  {
    path: '/historial',
    name: 'historial',
    component: () => import('./components/historial.vue')
  },
  {
    path: '/mis-favoritos',
    name: 'favoritos',
    component: () => import('./components/misFavoritos.vue')
  },
  {
    path: '/mi-perfil',
    name: 'miPerfil',
    component: () => import('./components/miPerfil.vue')
  },
  {
    path: '/admin',
    name: 'admin',
    component: () => import('./components/admin.vue'),
    meta: { roles: ['administrador'] }
  },
  {
    path: '/sitioProhibido',
    name: 'sitioProhibido',
    component: () => import('./components/admin/sitioProhibido.vue')
  },
  {
    path: '/recomendaciones-docente',
    name: 'recomendacionesDocente',
    component: () => import('./components/recomendacionesDocente.vue'),
    meta: { roles: ['docente', 'administrador'] }
  },
  {
    path: '/recomendaciones-estudiante',
    name: 'recomendacionesEstudiante',
    component: () => import('./components/recomendacionesEstudiante.vue')
  },
  {
    path: '/foros',
    name: 'listaForos',
    component: () => import('./components/foros/listaForos.vue')
  },
  {
    path: '/foro/:id',
    name: 'Foro',
    component: () => import('./components/foros/foro.vue'),
    props: true
  },
  {
    path: '/foros-profesor',
    name: 'listaForosProfesor',
    component: () => import('./components/foros/listaForosProfesor.vue'),
    meta: { roles: ['docente', 'administrador'] }
  },
  {
    path: '/estadisticas-uso',
    name: 'estadisticasUso',
    component: () => import('./components/estadisticasUso.vue'),
    meta: { roles: ['docente', 'administrador'] }
  },
  {
    path: '/apuntes',
    name: 'listaApuntes',
    component: () => import('./components/listaApuntes.vue')
  },
  {
    path: '/lista-contenido',
    name: 'listaContenido',
    component: () => import('./components/contenido/listaContenido.vue'),
    meta: { roles: ['docente', 'administrador'] }
  },
  {
    path: '/agregar-contenido',
    name: 'agregarContenido',
    component: () => import('./components/contenido/agregarContenido.vue'),
    meta: { roles: ['docente', 'administrador'] }
  },
  {
    path: '/editar-contenido',
    name: 'editarContenido',
    component: () => import('./components/contenido/editarContenido.vue'),
    meta: { roles: ['docente', 'administrador'] }
  },
  {
    path: '/mi-comunidad',
    name: 'miComunidad',
    component: () => import('./components/miComunidad/miComunidad.vue')
  },
  {
    path: '/publicacion/:id',
    name: 'publicacion',
    component: () => import('./components/miComunidad/publicacion.vue')
  },
  {
    path: '/dashboard',
    name: 'dashboard',
    component: () => import('./components/admin.vue'),
    meta: { roles: ['administrador'] }
  },
  {
    path: '/banco-mentefactos',
    name: 'bancoMentefactos',
    component: () => import('./components/mentefactos.vue')
  },
  {
    path: '/ver-apunte/:id/:tipo',
    name: 'verApuntes',
    component: () => import('./components/apuntes.vue')
  },
  {
    path: '/contenido-video/:id/:tipo/:ruta_video',
    name: 'contenidoVideo',
    component: () => import('./components/contenido_video.vue'),
  },
  {
    path: '/manuales',
    name: 'manuales',
    component: () => import('./components/manuales.vue')
  },
  {
    path: '/modulo-3d',
    name: 'adminModulo3d',
    component: () => import('./components/modulo3d/adminModulo3d.vue'),
  },
  // /inicio fue el nombre antiguo de la portada; cualquier otra ruta desconocida también vuelve a ella
  // (antes quedaba el armazón de la página con el contenido vacío).
  { path: '/inicio', redirect: '/' },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

// Guardia de rol: sin sesión vuelve al inicio; con sesión pero sin el rol, a /sitioProhibido.
// La autorización real la hace la API (401/403); esto solo evita mostrar pantallas vacías.
router.beforeEach(async to => {
  if (!to.meta.roles) return true
  try {
    const data = await useSesion(pinia).cargar()
    if (!data || data.id == null) return { path: '/' }
    return to.meta.roles.includes(data.tipo_registro) ? true : { path: '/sitioProhibido' }
  } catch (e) {
    return { path: '/' }
  }
})

router.afterEach(to => aplicarClase(document.body, claseDeRuta(to.path)))

export default router