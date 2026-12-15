# Graph Report - biblioteca  (2026-12-09)

## Corpus Check
- 432 files · ~186,980 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 33 file(s) not represented in the graph (top: (none) 17, .css 10, .neon 2)

## Summary
- 3221 nodes · 6689 edges · 228 communities (110 shown, 118 thin omitted)
- Extraction: 95% EXTRACTED · 5% INFERRED · 0% AMBIGUOUS · INFERRED: 308 edges (avg confidence: 0.84)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Servicios y Pruebas de Sesión
- Corrector Ortográfico
- Middleware y Diccionario
- Cliente de Búsqueda JS
- Asistente IA y Pruebas
- Pruebas Feature de Contenido
- Búsqueda y Controladores
- Notificaciones
- Foro: Comentarios
- Shell Vue y Pinia
- Panel Admin y Gráficas
- Mi Comunidad (Vue)
- Portada y Búsqueda Vue
- Requests de Validación
- Colegios y Usuarios
- Repositorio de Foro
- Servicio de Comunidad
- CI (GitHub Actions)
- Saneado de Contenido
- Catálogo (Pruebas)
- Conexión Mongo y Estadísticas
- Publicaciones (Vue)
- Repositorio de Publicaciones
- Dependencias npm
- Estadísticas de Uso (Vue)
- Biblioteca Personal
- Repositorio de Documentos
- Novedades y Sesión API
- Salud, Tareas y API v1
- Búsqueda de Contenido
- Análisis del Corrector (docs)
- Informe de Pruebas y Hallazgos
- Catálogo Service
- Lista de Apuntes (Vue)
- Apuntes y PDF
- Migraciones
- Docker Compose
- Pruebas CSRF y Errores
- i18n
- Community 40
- Community 41
- Community 42
- Community 43
- Community 44
- Community 45
- Community 46
- Community 47
- Community 48
- Community 49
- Community 50
- Community 51
- Community 52
- Community 53
- Community 54
- Community 55
- Community 56
- Community 57
- Community 58
- Community 59
- Community 60
- Community 61
- Community 62
- Community 63
- Community 64
- Community 65
- Community 66
- Community 67
- Community 68
- Community 69
- Community 70
- Community 71
- Community 72
- Community 73
- Community 74
- Community 75
- Community 76
- Community 77
- Community 78
- Community 79
- Community 80
- Community 81
- Community 82
- Community 83
- Community 84
- Community 85
- Community 86
- Community 87
- Community 88
- Community 89
- Community 90
- Community 91
- Community 92
- Community 93
- Community 94
- Community 95
- Community 96
- Community 97
- Community 98
- Community 99
- Community 100
- Community 101
- Community 102
- Community 103
- Community 104
- Community 105
- Community 106
- Community 107
- Community 108
- Community 109
- Community 110
- Community 111
- Community 112
- Community 113
- Community 114
- Community 115
- Community 116
- Community 117
- Community 118
- Community 120
- Community 121
- Community 122
- Community 123
- Community 124
- Community 125
- Community 126
- Community 127
- Community 128
- Community 129
- Community 130
- Community 131
- Community 132
- Community 133
- Community 134
- Community 135
- Community 136
- Community 137
- Community 138
- Community 139
- Community 140
- Community 141
- Community 142
- Community 143
- Community 144
- Community 145
- Community 146
- Community 147
- Community 148
- Community 149
- Community 150
- Community 151
- Community 152
- Community 153
- Community 154
- Community 155
- Community 157
- Community 158
- Community 159
- Community 160
- Community 161
- Community 162
- Community 163
- Community 164
- Community 165
- Community 166
- Community 167
- Community 168
- Community 169
- Community 170
- Community 171
- Community 172
- Community 173
- Community 174
- Community 175
- Community 176
- Community 177
- Community 180
- Community 181
- Community 182
- Community 183
- Community 184
- Community 185
- Community 186
- Community 187
- Community 188
- Community 189
- Community 190
- Community 191
- Community 192
- Community 193
- Community 194
- Community 195
- Community 197
- Community 198

## God Nodes (most connected - your core abstractions)
1. `TestCase` - 124 edges
2. `UsaMongoDePrueba` - 90 edges
3. `ErrorDeNegocio` - 72 edges
4. `http()` - 70 edges
5. `Actor` - 53 edges
6. `Controller` - 51 edges
7. `ContenidoRepositorio` - 51 edges
8. `MongoPrueba` - 48 edges
9. `UsuarioRepositorio` - 40 edges
10. `CatalogoService` - 39 edges

## Surprising Connections (you probably didn't know these)
- `{closure#5}()` --calls--> `OllamaProveedor`  [EXTRACTED]
  tests/Feature/AsistenteApiTest.php → app/Support/Ia/OllamaProveedor.php
- `Plan por fases 0-10` --conceptually_related_to--> `Registro de cambios mejoramiento v2`  [EXTRACTED]
  docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md → DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md
- `embeber()` --calls--> `ErrorDeNegocio`  [EXTRACTED]
  tests/Feature/BusquedaSemanticaTest.php → app/Exceptions/ErrorDeNegocio.php
- `embeber()` --calls--> `ErrorDeNegocio`  [EXTRACTED]
  tests/Feature/VectorizacionTest.php → app/Exceptions/ErrorDeNegocio.php
- `TareasEstadoTest` --references--> `TareaRepositorio`  [EXTRACTED]
  tests/Feature/TareasEstadoTest.php → app/Repositories/TareaRepositorio.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Migracion del corrector Python al corrector integrado PHP** — documentacion_mejoramiento_analisis_corrector_servicio_python_corregir, documentacion_mejoramiento_analisis_corrector_p3_symspell, documentacion_mejoramiento_analisis_corrector_politica_sugerir, documentacion_mejoramiento_informe_busqueda_fase_9b1_corrector_integrado, documentacion_mejoramiento_auditoria_corrector_python_proxy_laravel [INFERRED 0.85]
- **Hallazgos de seguridad remediados por fases del cronograma** — documentacion_mejoramiento_auditoria_seguridad_seg_01_sin_control_acceso, documentacion_mejoramiento_auditoria_seguridad_seg_02_password_plano, documentacion_mejoramiento_auditoria_seguridad_seg_06_csrf, documentacion_mejoramiento_cronograma_implementacion_fase_2_control_acceso, documentacion_mejoramiento_cronograma_implementacion_fase_3_credenciales, documentacion_mejoramiento_cronograma_implementacion_fase_4_cambios_coordinados [INFERRED 0.85]
- **Busqueda v2: moderna, semantica y corrector integrado** — documentacion_mejoramiento_informe_busqueda_fase_9b1_busqueda_moderna, documentacion_mejoramiento_informe_busqueda_fase_9b1_corrector_integrado, documentacion_mejoramiento_informe_asistente_y_semantica_fase_9b2_busqueda_semantica, documentacion_mejoramiento_informe_asistente_y_semantica_fase_9b2_rrf_mezcla [INFERRED 0.85]
- **Remediacion de seguridad Fases 1-4 (contencion, acceso, credenciales, CSRF)** — documentacion_mejoramiento_registro_cambios_fase_1, documentacion_mejoramiento_registro_cambios_fase_2, documentacion_mejoramiento_registro_cambios_fase_3, documentacion_mejoramiento_registro_cambios_fase_4 [EXTRACTED 0.95]
- **Flujo auditoria a plan a remediacion** — documentacion_mejoramiento_informe_pruebas, documentacion_mejoramiento_matriz_hallazgos, documentacion_mejoramiento_plan_mejoramiento, documentacion_mejoramiento_registro_cambios [INFERRED 0.85]
- **Mejoras aditivas v2.0 de la Fase 9 con bandera en .env** — documentacion_mejoramiento_registro_cambios_fase_9a, documentacion_mejoramiento_registro_cambios_fase_9b1, documentacion_mejoramiento_registro_cambios_fase_9b2, documentacion_mejoramiento_registro_cambios_fase_9c2, documentacion_mejoramiento_registro_cambios_fase_9d, readme_banderas_env [INFERRED 0.85]
- **Access control stack (rol, autenticado, Propiedad, Entrada)** — docs_superpowers_plans_2026_12_07_fase_1_contencion_exigirrol, docs_superpowers_plans_2026_12_07_fase_2_control_de_acceso_autenticado, docs_superpowers_plans_2026_12_07_fase_2_control_de_acceso_propiedad, docs_superpowers_plans_2026_12_07_fase_1_contencion_entrada [INFERRED 0.85]
- **API v1 module pattern (Problema, Repositorio, OpenAPI, compat)** — docs_superpowers_plans_2026_12_07_fase_5_api_y_servicios_problema, docs_superpowers_plans_2026_12_07_fase_5_api_y_servicios_conexion_repositorio, docs_superpowers_plans_2026_12_07_fase_5_api_y_servicios_openapi, docs_superpowers_plans_2026_12_07_fase_5_api_y_servicios_plantilla_modulo, docs_superpowers_plans_2026_12_07_fase_5_api_y_servicios_compat [EXTRACTED 1.00]
- **Realtime delivery (novedades, SSE, client polling)** — docs_superpowers_plans_2026_12_07_fase_9c2_tiempo_real_pwa_y_accesibilidad_novedades, docs_superpowers_plans_2026_12_07_fase_9c2_tiempo_real_pwa_y_accesibilidad_sse, docs_superpowers_plans_2026_12_07_fase_9c2_tiempo_real_pwa_y_accesibilidad_tiempo_real_cliente [EXTRACTED 1.00]

## Communities (228 total, 118 thin omitted)

### Community 0 - "Servicios y Pruebas de Sesión"
Cohesion: 0.08
Nodes (9): Contrasena, UsaMongoDePrueba, ComunidadConsultasTest, E2eSembrarTest, HtmlSaneadoTest, IdentificadoresInvalidosTest, MongoPruebaTest, MongoPrueba (+1 more)

### Community 1 - "Corrector Ortográfico"
Cohesion: 0.07
Nodes (7): CorrectorConstruir, CorrectorController, {closure#1}(), CorregirRequest, Corrector, IndiceCorrector, CorrectorTest

### Community 2 - "Middleware y Diccionario"
Cohesion: 0.06
Nodes (11): OcultarCredenciales, DiccionarioRepositorio, DiccionarioService, Fragmento, checkInternetConnection(), GET /check-connection(), ActorPoliticaTest, EntornoTest (+3 more)

### Community 3 - "Cliente de Búsqueda JS"
Cohesion: 0.08
Nodes (46): RFC-9457, buscarApuntes(), busqueda(), busquedaContenido(), corregirCadena, filtros(), paginacion(), paginacionMultimedia() (+38 more)

### Community 4 - "Asistente IA y Pruebas"
Cohesion: 0.07
Nodes (9): AsistenteApiTest, {closure#5}(), ComprobarConexionTest, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+1 more)

### Community 6 - "Búsqueda y Controladores"
Cohesion: 0.10
Nodes (9): BusquedaController, CompartirController, DiccionarioController, HistorialController, RecomendacionesController, Controller, RedirectIfAuthenticated, Entrada (+1 more)

### Community 7 - "Notificaciones"
Cohesion: 0.07
Nodes (8): NotificacionesController, NotificacionRepositorio, RecomendacionRepositorio, UsuarioRepositorio, CompartirService, NotificacionesService, RecomendacionesService, Cronologia

### Community 9 - "Foro: Comentarios"
Cohesion: 0.12
Nodes (6): ComentarioForoController, ComentarioPublicacionController, ForoController, PublicacionController, ComentarioPostRequest, PublicacionRequest

### Community 10 - "Shell Vue y Pinia"
Cohesion: 0.08
Nodes (25): pinia@^4.1.0, pinia, app, pinia, limpiarCachesPwa(), registrarPwa(), router, routes (+17 more)

### Community 11 - "Panel Admin y Gráficas"
Cohesion: 0.07
Nodes (16): @amcharts/amcharts4@^4.10.38, @amcharts/amcharts4, generarGrafico(), generarGraficoDias(), generarGraficoMeses(), generarGraficopalabras(), generarMapaCalor(), mounted() (+8 more)

### Community 12 - "Mi Comunidad (Vue)"
Cohesion: 0.07
Nodes (16): vue3-emoji-picker@^1.1.7, vue3-emoji-picker, actualizarPixelesDesplazados(), alCambiarNovedades(), EliminarPost(), eliminarPostPreguntar(), guardarPublicacion(), infoColegioFunction() (+8 more)

### Community 13 - "Portada y Búsqueda Vue"
Cohesion: 0.10
Nodes (25): beforeUnmount(), BuscarConTexto(), corregir(), detenerPortada(), enfocar(), hayWebgl(), iniciarPortada(), introVista() (+17 more)

### Community 14 - "Requests de Validación"
Cohesion: 0.06
Nodes (9): AgregarEstudiantesForoRequest, ComentarioForoRequest, CompartirContenidoRequest, CrearForoRequest, EditarComentarioForoRequest, EditarPerfilRequest, EstadoForoRequest, GuardarFavoritoRequest (+1 more)

### Community 15 - "Colegios y Usuarios"
Cohesion: 0.09
Nodes (7): ColegioController, UsuariosController, {closure#1}(), EditarColegioRequest, UsuarioAdminRequest, ColegioRepositorio, AdministracionService

### Community 16 - "Repositorio de Foro"
Cohesion: 0.11
Nodes (3): ForoRepositorio, RespuestaRepositorio, ForoService

### Community 18 - "CI (GitHub Actions)"
Cohesion: 0.08
Nodes (32): continue-on-error, env, runs-on, services, steps, MONGO_URI, jobs, e2e (+24 more)

### Community 21 - "Conexión Mongo y Estadísticas"
Cohesion: 0.11
Nodes (6): Conexion, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), EstadisticasService

### Community 22 - "Publicaciones (Vue)"
Cohesion: 0.09
Nodes (13): editarPublicacion(), EliminarPost(), eliminarPostPreguntar(), eliminarRespuesta(), eliminarRespuestaComentario(), eliminarRespuestaComentarioPregunta(), eliminarRespuestaPreguntar(), guardarComentario() (+5 more)

### Community 23 - "Repositorio de Publicaciones"
Cohesion: 0.09
Nodes (3): PublicacionRepositorio, RespuestaPublicacionRepositorio, NovedadesService

### Community 24 - "Dependencias npm"
Cohesion: 0.09
Nodes (26): dependencies, axios@^1.4.0, dompurify@^3.5.1, sweetalert2@^11.7.20, vue@^3.3.4, vue-i18n@^11.4.26, vue-inner-image-zoom@^2.0.0, vue-loading-overlay@6.0 (+18 more)

### Community 25 - "Estadísticas de Uso (Vue)"
Cohesion: 0.09
Nodes (22): cargar(), mounted(), infoColegio(), mounted(), archivo, cliente(), editar_docente(), editar_estudiante() (+14 more)

### Community 28 - "Novedades y Sesión API"
Cohesion: 0.10
Nodes (7): {closure#1}(), NovedadesController, SesionController, LoginRequest, RegistroEstudianteRequest, SesionService, TiempoReal

### Community 31 - "Análisis del Corrector (docs)"
Cohesion: 0.10
Nodes (22): Analisis del corrector ortografico (sustituir servicio Python), busqueda.js corregirCadena (cliente del corrector), Almacen de formas en cdb/SQLite, Corrector PHP existente (DiccionarioController::palabraAproximada), Diccionario Hunspell es_CO (.dic/.aff), Falsos positivos del corrector (nombres propios alterados), Laboratorio y corpus de medicion ($LAB), Mejoras: lista blanca, umbrales y regla de capitalizacion (+14 more)

### Community 32 - "Informe de Pruebas y Hallazgos"
Cohesion: 0.13
Nodes (25): Informe de pruebas reales (Fase 11 ronda 1), Entorno de prueba aislado (MongoDB 27018), Incidente: pruebas llegaron a MongoDB real, REN-10 regex .* agota memoria (DoS), SEG-08 RCE por subida de .php, SEG-17 listar-docentes expone passwords, M19 Carga/migracion de datos (rutas de mantenimiento), M22 Modulo 3D (pendiente de informacion) (+17 more)

### Community 34 - "Lista de Apuntes (Vue)"
Cohesion: 0.13
Nodes (17): dompurify, verModalEditar(), convertirHTMLtoPDF(), eliminarApunte(), eliminarOKA(), esperarTarea(), exportarApuntesPDF(), mounted() (+9 more)

### Community 35 - "Apuntes y PDF"
Cohesion: 0.13
Nodes (4): ApuntesController, FavoritosController, ExportarApunteRequest, GuardarApunteRequest

### Community 36 - "Migraciones"
Cohesion: 0.14
Nodes (8): {closure#1}(), CreateUsersTable, {closure#1}(), CreatePasswordResetsTable, {closure#1}(), CreateFailedJobsTable, {closure#1}(), CreatePersonalAccessTokensTable

### Community 37 - "Docker Compose"
Cohesion: 0.09
Nodes (21): build, depends_on, environment, ports, mongo, APP_ENV, APP_KEY, MONGO_DATABASE (+13 more)

### Community 38 - "Pruebas CSRF y Errores"
Cohesion: 0.09
Nodes (3): {closure#5}(), {closure#6}(), VerbosSegurosTest

### Community 39 - "i18n"
Cohesion: 0.16
Nodes (14): i18n, t(), ABREVIATURAS, buscarPablabraDiccionario(), pintarSugerencias(), por(), resaltar(), esc() (+6 more)

### Community 41 - "Community 41"
Cohesion: 0.13
Nodes (3): FavoritoRepositorio, {closure#1}(), FavoritosService

### Community 42 - "Community 42"
Cohesion: 0.11
Nodes (7): AppServiceProvider, {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), BroadcastServiceProvider

### Community 43 - "Community 43"
Cohesion: 0.21
Nodes (3): {closure#1}(), TareasService, TareasTest

### Community 44 - "Community 44"
Cohesion: 0.14
Nodes (4): {closure#1}(), HtmlSeguro, SubidaSegura, HtmlSeguroTest

### Community 45 - "Community 45"
Cohesion: 0.19
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 48 - "Community 48"
Cohesion: 0.17
Nodes (4): ErrorDeNegocio, OllamaProveedor, embeber(), embeber()

### Community 50 - "Community 50"
Cohesion: 0.13
Nodes (20): Catalogo de mejoras nuevas N1-N14 (Fase 9), Informe Fase 9C-2 tiempo real, PWA y accesibilidad, N13 Accesibilidad AA con axe-core, N5 Tiempo real (sondeo adaptativo, ETag, SSE), N7 PWA y service worker, SEG-06 CSRF excluido y borrados por GET, B1 CSRF y borrados GET a POST, Registro de cambios mejoramiento v2 (+12 more)

### Community 51 - "Community 51"
Cohesion: 0.15
Nodes (9): BuscarResultadoNuevamente(), BuscarResultadoPaginado(), buscarResultadosFiltrados(), decrementarPagina(), incrementarPagina(), irAPagina(), mounted(), paginador() (+1 more)

### Community 52 - "Community 52"
Cohesion: 0.12
Nodes (7): mounted(), verificarLogin(), eliminarTodo(), eliminarTodoOK(), eliminarVariosOK(), mounted(), verificarLogin()

### Community 53 - "Community 53"
Cohesion: 0.18
Nodes (19): archivo, cliente(), editarComentario(), editarPublicacion(), editarRespuestaComentario(), EliminarPost(), eliminarRespuesta(), eliminarRespuestaComentario() (+11 more)

### Community 58 - "Community 58"
Cohesion: 0.12
Nodes (4): mostrarObjeto(), mounted(), select_radio_0(), select_radio_1()

### Community 59 - "Community 59"
Cohesion: 0.18
Nodes (18): Literal bounded search input (regex escaping), Entrada input helper, ExigirRol middleware (alias rol), OcultarCredenciales middleware (hides password), Pagination in database without duplicates, Fase 1 Contencion plan, Maintenance routes protected by rol:administrador and POST, SubidaSegura upload helper (+10 more)

### Community 60 - "Community 60"
Cohesion: 0.14
Nodes (18): Roles: estudiante, docente, administrador, Auditoria de seguridad (Fase 4), SEG-01 Sin control de acceso en el servidor, SEG-02 Contrasenas sin hash, SEG-03 Secreto Mongo Atlas en codigo fuente, SEG-04 Rutas de mantenimiento publicas por GET, SEG-06 CSRF desactivado en 22 rutas, SEG-08 Subida de archivos sin validacion (+10 more)

### Community 61 - "Community 61"
Cohesion: 0.12
Nodes (12): aqui, build, lista, plantilla, precache, reglas, salida, tema (+4 more)

### Community 62 - "Community 62"
Cohesion: 0.18
Nodes (12): cancelarCambios(), consultarComentariosForo(), eliminarOK(), eliminarOKRespuesta(), eliminarRespuesta(), eliminarRespuestaForo(), foroData(), getSessionData() (+4 more)

### Community 63 - "Community 63"
Cohesion: 0.16
Nodes (6): BusquedaReconstruir, E2eSembrar, MongoRespaldar, MongoRestaurar, TareasEstado, UsuariosHashearPasswords

### Community 66 - "Community 66"
Cohesion: 0.15
Nodes (6): agregarFavorito(), containsLineBreak(), getSessionData(), mostrarGuardar(), mounted(), verificarFavorito()

### Community 67 - "Community 67"
Cohesion: 0.17
Nodes (11): agregarFavorito(), compartirContenido(), containsLineBreak(), crearForo(), dataTablesA(), filtrarEstudiantes(), getSessionData(), mostrarGuardar() (+3 more)

### Community 68 - "Community 68"
Cohesion: 0.16
Nodes (8): getSessionData(), mounted(), verificarLogin(), dataTables(), handleChange(), mounted(), obtenerRecomendacionesEstudiante(), verificarLogin()

### Community 69 - "Community 69"
Cohesion: 0.17
Nodes (12): abrirEditarInfoForo(), cambiar(), cambiarEstado(), crearForo(), dataTablesA(), editarForo(), filtrarEstudiantes(), getSessionData() (+4 more)

### Community 70 - "Community 70"
Cohesion: 0.23
Nodes (13): BuscarResultadoNuevamente(), BuscarResultadoPaginado(), buscarResultadosFiltrados(), corregirCadena(), decrementarPagina(), incrementarPagina(), irAPagina(), mounted() (+5 more)

### Community 71 - "Community 71"
Cohesion: 0.15
Nodes (8): cancelarResponder(), cancelarResponderModal(), eliminarRespuesta(), eliminarRespuestaComentario(), eliminarRespuestaComentarioPregunta(), eliminarRespuestaPreguntar(), guardarComentario(), guardarComentarioModal()

### Community 72 - "Community 72"
Cohesion: 0.18
Nodes (10): consultarAsistente(), CuerpoAsistente, DependenciasAsistente, ErrorAsistente, mensajeDeError(), POR_ESTADO, consultarAsistente(), token() (+2 more)

### Community 73 - "Community 73"
Cohesion: 0.15
Nodes (11): Canal, crearTiempoReal(), abrirFuente(), consultar(), detener(), iniciarSondeo(), Dependencias, FuenteEventos (+3 more)

### Community 74 - "Community 74"
Cohesion: 0.16
Nodes (3): AsistenteController, AsistenteRequest, AsistenteService

### Community 75 - "Community 75"
Cohesion: 0.23
Nodes (5): VectoresRepositorio, BuscadorSemantico, {closure#2}(), VectorizacionService, ProveedorIa

### Community 76 - "Community 76"
Cohesion: 0.17
Nodes (8): agregarFavorito(), containsLineBreak(), dataTablesA(), filtrarEstudiantes(), getSessionData(), mostrarGuardar(), mounted(), verificarFavorito()

### Community 77 - "Community 77"
Cohesion: 0.12
Nodes (15): compilerOptions, allowImportingTsExtensions, allowJs, checkJs, esModuleInterop, isolatedModules, lib, module (+7 more)

### Community 78 - "Community 78"
Cohesion: 0.17
Nodes (3): BusquedaRepositorio, {closure#1}(), HistorialService

### Community 79 - "Community 79"
Cohesion: 0.20
Nodes (3): ExigirRol, ProblemaV1, {closure#1}()

### Community 82 - "Community 82"
Cohesion: 0.18
Nodes (15): Personal resources owner-only, Mongo-based task queue (tareas collection), Community comments in realtime summary, e2e:sembrar command and CI e2e job, i18n batch migration (9D), Private PDF of notes with unique name, Fase 9D Tareas en segundo plano y deuda plan, TareasService and tareas:procesar (+7 more)

### Community 84 - "Community 84"
Cohesion: 0.15
Nodes (14): devDependencies, jsdom@^31.0.1, laravel-vite-plugin@^3.2.1, @playwright/test@^1.65.2, typescript@^6.0.3, vite@^8.4.1, @vitejs/plugin-vue@^6.1.1, vue-tsc@^3.4.1 (+6 more)

### Community 88 - "Community 88"
Cohesion: 0.20
Nodes (13): CaracterizacionFlujosTest (login, session, search), ClaseConexion (conexion.php), mongo:respaldar and mongo:restaurar commands, config/mongo.php (MONGO_URI, MONGO_DATABASE), PHP gd extension requirement, MongoPrueba test harness with _test guard, Fase 0 Preparacion plan, Real README for BiblioPED (+5 more)

### Community 89 - "Community 89"
Cohesion: 0.18
Nodes (9): archivos(), claves(), en, es, raiz, { window }, entorno(), ok() (+1 more)

### Community 92 - "Community 92"
Cohesion: 0.18
Nodes (4): {closure#2}(), {closure#3}(), {closure#4}(), CreatesApplication

### Community 93 - "Community 93"
Cohesion: 0.19
Nodes (13): Alias autenticado and route classification, Community per-object authorization, Profile escalation fix in editarEstudiante, Forums per-object authorization, Route guard test (every API route classified), Fase 2 Control de acceso plan, Propiedad ownership helper, Invalid identifiers never return 500 (+5 more)

### Community 94 - "Community 94"
Cohesion: 0.17
Nodes (12): Auditoria de calidad y mantenibilidad (Fase 7), CAL-01 Sin pruebas reales, CAL-02 Sin Pint/PHPStan, CAL-03 README de Laravel y .env.example desactualizado, CAL-08 Sin CI/CD ni respaldo documentado, SEG-14 PDF generados con URL predecible, FUN-04 PDF de apuntes: carpeta inexistente y nombre colisionante, php artisan busqueda:vectorizar (+4 more)

### Community 96 - "Community 96"
Cohesion: 0.18
Nodes (8): ESPERADOS, fs, path, { request }, DIRECTORIO, fs, path, { request }

### Community 99 - "Community 99"
Cohesion: 0.26
Nodes (12): contenido:sanear command, Contrasena service (bcrypt gradual migration), HtmlSeguro HTML sanitizer (HTMLPurifier), Secure login (NoSQL injection fix, throttle, session regenerate), Fase 3 Credenciales y entradas plan, SolicitudApi FormRequest base (422 uniform), usuarios:hashear-passwords command, Frontend baseURL via MIX_API_URL / MIX_IA_URL (+4 more)

### Community 100 - "Community 100"
Cohesion: 0.26
Nodes (12): Module Sesion y perfil (pilot), vue-i18n internationalization, Fase 9C-1 Estadisticas, estado e i18n plan, Pinia sesion store and TypeScript gradual, textos_sin_traducir.mjs script, Optional dark mode (TEMA_OSCURO), NovedadesService and /api/v1/novedades (ETag), Fase 9C-2 Tiempo real, PWA y accesibilidad plan (+4 more)

### Community 101 - "Community 101"
Cohesion: 0.20
Nodes (12): Lazy-loaded routes, Split large components (<500 lines), DOMPurify sanear() for v-html, Fase 6 Frontend plan, Migration from Mix to Vite, Dependency audit (composer/npm), Multi-collection delete cleanup, Dashboard cache with TTL and N+1 review (+4 more)

### Community 102 - "Community 102"
Cohesion: 0.20
Nodes (12): Corrector Python lento y con correcciones erroneas, M25 Servicio corrector ortografico FastAPI, Inventario del sistema BiblioPED (Fase 1), Arquitectura: SPA Vue 3 + Laravel 12 + MongoDB, Servicios externos: Ollama, corrector, juegos, google ping, B8 Mejora del corrector Python, Fase 9B-1 Busqueda moderna y corrector integrado, Tecnologias y dependencias BiblioPED (+4 more)

### Community 103 - "Community 103"
Cohesion: 0.23
Nodes (5): AumentarPaginaImagen(), BuscarResultadoNuevamente(), mounted(), obtenerImagenesDesdeHTML(), verificarConexion()

### Community 104 - "Community 104"
Cohesion: 0.23
Nodes (5): {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}(), patron()

### Community 108 - "Community 108"
Cohesion: 0.18
Nodes (11): require, barryvdh/laravel-dompdf, ezyang/htmlpurifier, guzzlehttp/guzzle, intervention/image, laravel/framework, laravel/sanctum, laravel/tinker (+3 more)

### Community 109 - "Community 109"
Cohesion: 0.27
Nodes (11): OpenAPI contract docs/api/openapi.yaml and ContratoApiTest, Search indexes and explain, Feature flags BUSQUEDA_MODERNA and CORRECTOR_INTERNO, Corrector integrado (SymSpell, SQLite), Fragmento highlighted snippets, MongoDB text index and relevance search (BUSQUEDA_MODERNA), Fase 9B-1 Busqueda y corrector plan, Client "Quisiste decir" suggestion (+3 more)

### Community 110 - "Community 110"
Cohesion: 0.18
Nodes (11): Arquitectura actual BiblioPED, Laravel 12 (routes/web.php prefijo api), SPA Vue 3 (vue-router, axios), SEG-10 XSS potencial (v-html, innerHTML), Auditoria UX/UI y frontend (Fase 5), UX-01 viewport user-scalable=0, UX-04 Layout monolitico vue.blade.php (jQuery + Vue), UX-06 Contenido con v-html (+3 more)

### Community 111 - "Community 111"
Cohesion: 0.24
Nodes (5): ACTIVOS, decidir(), IMAGENES, SOLO_CATALOGO, d()

### Community 112 - "Community 112"
Cohesion: 0.24
Nodes (7): @playwright/test, { test, expect }, apiComo(), EXTERNOS, { test, expect }, contenidoDePrueba(), { test, expect }

### Community 113 - "Community 113"
Cohesion: 0.15
Nodes (3): ConfiguracionMongoTest, ExampleTest, RutasMantenimientoTest

### Community 120 - "Community 120"
Cohesion: 0.22
Nodes (9): Atlas credential removed from code, SinSecretosTest, Playwright E2E harness on ped_biblioteca_dev, GitHub Actions CI workflow, JSON log channel, Fase 9A Base operativa plan, RUNBOOK_CREDENCIALES (rotate Atlas credential), Health endpoints /up and /api/v1/salud (+1 more)

### Community 121 - "Community 121"
Cohesion: 0.24
Nodes (8): Diseno de mejoramiento de BiblioPED (spec 2026-12-07), Plan por fases 0-10, CAL-01 Sin pruebas reales, Fase 5 API v1 y servicios, README BiblioPED, Arquitectura Controlador-Servicio-Repositorio de la API v1, Banderas de caracteristicas en .env (feature flags), Pruebas PHPUnit, JS y E2E Playwright sobre bases aisladas

### Community 122 - "Community 122"
Cohesion: 0.27
Nodes (4): AumentarPaginaImagen(), BuscarResultadoNuevamente(), mounted(), verificarConexion()

### Community 123 - "Community 123"
Cohesion: 0.33
Nodes (7): borrarBusquedasSeleccionadas(), borrarBusquedasSeleccionadasOk(), eliminar(), handleChange(), mounted(), obtenerHistorial(), verificarLogin()

### Community 124 - "Community 124"
Cohesion: 0.27
Nodes (6): Cambio, crearCorrector(), RespuestaCorreccion, RespuestaInterna, ServiciosCorrector, sugerirTexto()

### Community 125 - "Community 125"
Cohesion: 0.31
Nodes (8): CSS, JS, leer(), publico, raiz, reescribirUrls(), salida, sinMapas()

### Community 126 - "Community 126"
Cohesion: 0.22
Nodes (9): css, not-name, js, finder, php, disabled, finder, preset (+1 more)

### Community 131 - "Community 131"
Cohesion: 0.22
Nodes (9): require-dev, fakerphp/faker, larastan/larastan, laravel/pint, laravel/sail, mockery/mockery, nunomaduro/collision, phpunit/phpunit (+1 more)

### Community 132 - "Community 132"
Cohesion: 0.22
Nodes (9): Fase 6 Frontend: Vite, carga por ruta, componentes, Informe de rendimiento Fase 7, bench_busqueda.php (base sintetica ped_biblioteca_perf), Contador atomico de numeracion de contenido, Empaquetado del tema (empaquetar-tema.mjs), REN-01 Bundle de 10,7 MB sin code-splitting, SEG-10 XSS por v-html sin sanear, Fase 6 Frontend (Mix a Vite) (+1 more)

### Community 133 - "Community 133"
Cohesion: 0.25
Nodes (9): Controladores gordos sin capa de servicio, MongoDB ped_biblioteca, SEG-09 Sin validacion del backend, Auditoria tecnica Laravel/PHP (Fase 3), TEC-01 Controladores monoliticos, TEC-03 Nombres de ruta duplicados (rompe route:cache), TEC-05 Conexion Mongo fija en codigo (conexion.php), TEC-07 Sin Form Requests ni manejo de excepciones (+1 more)

### Community 134 - "Community 134"
Cohesion: 0.22
Nodes (9): Auditoria de rendimiento (Fase 6), REN-01 Bundle principal de 10,7 MB, REN-03 Busquedas $regex sin ancla ni indices, REN-08 Imagenes base64 en documentos, TEC-10 Sin indices definidos, TEC-14 Consultas en bucle (N+1), Informe Fase 9B-1: busqueda moderna y corrector integrado, Busqueda moderna (BUSQUEDA_MODERNA, indice de texto busqueda_texto) (+1 more)

### Community 135 - "Community 135"
Cohesion: 0.22
Nodes (9): Inventario de modulos BiblioPED (M01-M25), M01 Busqueda y resultados, M03 Autenticacion y registro, M10 Foros, M11 Mi Comunidad, M13 Gestion de contenido, M20 Asistente IA de resumen (Ollama), Fase 9B-2 Asistente IA servidor y busqueda semantica (+1 more)

### Community 142 - "Community 142"
Cohesion: 0.25
Nodes (7): description, keywords, license, minimum-stability, name, prefer-stable, type

### Community 143 - "Community 143"
Cohesion: 0.25
Nodes (8): scripts, analyse, lint, lint:fix, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd

### Community 144 - "Community 144"
Cohesion: 0.46
Nodes (7): AsistenteService and POST /api/v1/asistente (NDJSON), Hybrid lexical plus semantic search, Assistant client (asistente.js, ia.js), Fase 9B-2 Asistente y busqueda semantica plan, ProveedorIa interface (Ollama and falso), Vectores and BuscadorSemantico (cosine in PHP), busqueda:vectorizar command

### Community 145 - "Community 145"
Cohesion: 0.25
Nodes (7): REN-07 Sin cache de aplicacion, SEG-12 Sin throttle de login ni recuperacion, N12 Estadisticas de uso para docentes (GET /api/v1/estadisticas/uso), Informe Fase 9E: panel, cola y E2E, E2E 2FA (dosfactores.spec.js), Panel de estadisticas con pasada unica (cursor y proyeccion), Comando tareas:estado

### Community 147 - "Community 147"
Cohesion: 0.32
Nodes (4): dataTables(), eliminarContenido(), filtrarDatos(), mensajeEliminar()

### Community 158 - "Community 158"
Cohesion: 0.33
Nodes (6): Flujo de busqueda (paginaBusqueda -> MongoController::busquedaMongo), Servicios externos desde el navegador (Ollama, corrector), Informe Fase 9B-2: asistente de IA y busqueda semantica, Asistente de IA en servidor (POST /api/v1/asistente, ASISTENTE_SERVIDOR), Busqueda semantica (BUSQUEDA_SEMANTICA, RRF, bge-m3), Ollama local (qwen3.5:4b, bge-m3)

### Community 159 - "Community 159"
Cohesion: 0.29
Nodes (7): Autenticacion propia por sesion sin guards, SEG-01 Sin autenticacion/autorizacion en servidor, SEG-05 Falta autorizacion por objeto, A1 Middleware autenticado y rol, A5 Autorizacion por objeto, Fase 2 Control de acceso, Acceso por perfil (publicas, autenticadas, docente, admin)

### Community 161 - "Community 161"
Cohesion: 0.29
Nodes (4): @axe-core/playwright@^4.14.1, @axe-core/playwright, PRESUPUESTO, { test, expect }

### Community 162 - "Community 162"
Cohesion: 0.29
Nodes (5): entrar(), EXTERNOS, { test, expect }, EXTERNOS, { test, expect }

### Community 163 - "Community 163"
Cohesion: 0.29
Nodes (5): vigilar(), EXTERNOS, { test, expect }, EXTERNOS, { test, expect }

### Community 169 - "Community 169"
Cohesion: 0.33
Nodes (6): pestphp/pest-plugin, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 170 - "Community 170"
Cohesion: 0.33
Nodes (6): SEG-05 Autorizacion por objeto ausente (IDOR), SEG-07 Inyeccion de regex/NoSQL en busqueda, Diagnostico funcional BiblioPED (Fase 2), FUN-01 Error 500 en busqueda con parametros no-string, FUN-05 Eliminar/editar publicaciones sin validar autoria, Modulos funcionales M01-M24

### Community 172 - "Community 172"
Cohesion: 0.53
Nodes (4): handleChange(), mounted(), obtenerRecomendacionesDocente(), verificarLogin()

### Community 173 - "Community 173"
Cohesion: 0.53
Nodes (5): compartirContenido(), crearForo(), dataTablesA(), filtrarEstudiantes(), vaciarArray()

### Community 177 - "Community 177"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 191 - "Community 191"
Cohesion: 0.50
Nodes (3): CONTENIDO, EXTERNOS, { test, expect }

### Community 197 - "Community 197"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 198 - "Community 198"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

## Knowledge Gaps
- **49 isolated node(s):** `RFC-9457`, `P2b: formas validas a distancia 1 con costes de error escolar`, `P1: pspell/aspell nativo PHP`, `P4: nspell en el navegador`, `Mejoras: lista blanca, umbrales y regla de capitalizacion` (+44 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 839 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **118 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `TestCase` connect `Servicios y Pruebas de Sesión` to `Asistente IA y Pruebas`, `Pruebas Feature de Contenido`, `Community 137`, `Community 138`, `Community 139`, `Community 140`, `Saneado de Contenido`, `Community 148`, `Community 149`, `Community 150`, `Community 151`, `Catálogo (Pruebas)`, `Community 152`, `Biblioteca Personal`, `Community 160`, `Community 164`, `Community 165`, `Pruebas CSRF y Errores`, `Community 40`, `Community 43`, `Community 44`, `Community 45`, `Community 46`, `Community 174`, `Community 176`, `Community 49`, `Community 47`, `Community 171`, `Community 181`, `Community 54`, `Community 182`, `Community 183`, `Community 55`, `Community 57`, `Community 81`, `Community 83`, `Community 85`, `Community 86`, `Community 87`, `Community 90`, `Community 92`, `Community 95`, `Community 97`, `Community 105`, `Community 106`, `Community 113`, `Community 114`, `Community 115`, `Community 116`, `Community 119`, `Community 127`?**
  _High betweenness centrality (0.099) - this node is a cross-community bridge._
- **What connects `RFC-9457`, `P2b: formas validas a distancia 1 con costes de error escolar`, `P1: pspell/aspell nativo PHP` to the rest of the system?**
  _49 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Servicios y Pruebas de Sesión` be split into smaller, more focused modules?**
  _Cohesion score 0.08158508158508158 - nodes in this community are weakly interconnected._
- **Why does `ErrorDeNegocio` connect `Community 48` to `Servicios y Pruebas de Sesión`, `Corrector Ortográfico`, `Asistente IA y Pruebas`, `Búsqueda y Controladores`, `Notificaciones`, `Community 141`, `Colegios y Usuarios`, `Repositorio de Foro`, `Servicio de Comunidad`, `Community 153`, `Repositorio de Documentos`, `Novedades y Sesión API`, `Community 157`, `Apuntes y PDF`, `Community 43`, `Community 44`, `Community 55`, `Community 56`, `Community 64`, `Community 74`, `Community 75`, `Community 80`, `Community 87`, `Community 107`, `Community 117`, `Community 119`?**
  _High betweenness centrality (0.059) - this node is a cross-community bridge._
- **Should `Corrector Ortográfico` be split into smaller, more focused modules?**
  _Cohesion score 0.06779661016949153 - nodes in this community are weakly interconnected._
- **Why does `UsaMongoDePrueba` connect `Servicios y Pruebas de Sesión` to `Asistente IA y Pruebas`, `Pruebas Feature de Contenido`, `Community 138`, `Community 139`, `Community 140`, `Saneado de Contenido`, `Community 148`, `Community 149`, `Community 150`, `Community 151`, `Catálogo (Pruebas)`, `Community 152`, `Biblioteca Personal`, `Community 164`, `Community 165`, `Pruebas CSRF y Errores`, `Community 40`, `Community 43`, `Community 46`, `Community 47`, `Community 176`, `Community 49`, `Community 54`, `Community 182`, `Community 183`, `Community 55`, `Community 81`, `Community 85`, `Community 90`, `Community 97`, `Community 105`, `Community 106`, `Community 113`, `Community 114`, `Community 115`, `Community 116`, `Community 127`?**
  _High betweenness centrality (0.028) - this node is a cross-community bridge._
- **Should `Middleware y Diccionario` be split into smaller, more focused modules?**
  _Cohesion score 0.055523085914669784 - nodes in this community are weakly interconnected._