# ADDENDUM — AUDITORÍA DEL SERVICIO CORRECTOR (Python)

Ubicación: `/Users/angelpenaloza/corrector` (**fuera del repositorio**, sin Git). Revisión estática de `server_4.py` (13,6 KB), `phyton.txt`, `phyton windows.txt`, `es_CO.dic/.aff` y metadatos del `venv`. **No se ejecutó el servicio ni se instalaron paquetes** (el `venv` es de Windows —`Scripts/`, `C:\Python314`— y no funciona en este Mac). Rendimiento y calidad de corrección: **PV**.

## 1. Inventario
| Aspecto | Detalle |
|---|---|
| Función | Corrector ortográfico español-Colombia que usa la búsqueda (`corregirCadena` en `resources/js/services/busqueda.js`, POST `/corregir` con `{texto}` → `{texto_corregido}`) |
| Stack | Python 3.14, FastAPI 0.162.4, Uvicorn 0.54.0, Spylls 0.1.7 (Hunspell en Python), Pydantic 2.14.3, Starlette 1.10.0 (versiones del venv) |
| Diccionario | `es_CO.dic` (62.280 entradas) + `es_CO.aff` (Hunspell). Origen y licencia **no documentados** |
| Endpoints | `GET /`, `GET /prueba`, `POST /corregir` |
| Algoritmo | Hunspell valida la palabra; si no existe, busca candidatos por distancia de Levenshtein (máx. 1–3 según longitud) sobre el diccionario agrupado por longitud y reemplaza por el mejor; conserva puntuación y mayúsculas |
| Despliegue documentado | Linux: servicio systemd `corrector.service` (usuario `fabian`, `/home/fabian/corrector`, puerto 9000, `ufw allow 9000`); Windows: `uvicorn server_4:app --host 0.0.0.0 --port 9000` + regla de firewall (perfil Privado) |
| Cliente | El **navegador** llama directo a `http://192.168.1.80:9000` (timeout 3 s, y si falla usa el texto original — ese comportamiento está en un cambio de Git aún sin commit) |

## 2. Hallazgos
| ID | Hallazgo | Evidencia | Tipo | Prior. |
|---|---|---|---|---|
| COR-01 | **Configuración de red inconsistente.** `HOST = "127.0.0.1"` y el arranque de systemd ejecuta `python server_4.py`, que escucha solo en loopback; los navegadores de otros equipos no podrían alcanzar `192.168.1.80:9000` (el `ufw allow 9000` no sirve). En Windows se usa `--host 0.0.0.0`, así que funciona. Comportamiento distinto según sistema. | `server_4.py` L24-25 y L430-445; `phyton.txt` | DC (inconsistencia) / PV (qué entorno usa producción) | ALTA |
| COR-02 | **`reload=True` en el arranque** (modo desarrollo, vigila archivos y reinicia) bajo systemd; no apto para producción. | `uvicorn.run(..., reload=True)` | DC | MEDIA |
| COR-03 | **Sin límite de tamaño de texto ni de tasa.** Cada palabra no reconocida recorre en Python puro todos los candidatos de longitud ±3 (~miles) normalizando cada uno con Unicode en cada comparación; un texto largo bloquea CPU (denegación de servicio trivial desde cualquier cliente de la red). `PALABRAS_POR_LONGITUD` guarda palabras sin normalizar y se normaliza en cada llamada. | `candidatos_por_distancia`, `corregir_texto`; `TextoRequest` sin `max_length` | RP (medir) | ALTA |
| COR-04 | **CORS abierto** (`allow_origins=["*"]` con `allow_credentials=True`) y **sin autenticación**: cualquier página abierta en un navegador de la red puede consumir el servicio. Bajo impacto de datos, pero combinado con COR-03 amplifica la DoS. | L36-42 | DC | MEDIA |
| COR-05 | **Comunicación sin TLS** y servicio expuesto a la red del colegio; el texto de las búsquedas de estudiantes viaja en claro. | URL `http://192.168.1.80:9000` | RP | MEDIA |
| COR-06 | **Corrección automática agresiva**: reemplaza siempre por el "mejor candidato" aun con distancia 2–3, sin umbral de confianza ni lista de excepciones; términos técnicos, siglas y nombres propios ausentes del diccionario (p. ej. "Mongo", "wifi", nombres) pueden ser cambiados por otra palabra y alterar la búsqueda. El front no muestra qué se cambió (solo `corregido: true`; **a validar en `paginaBusqueda.vue`**). | `corregir_palabra`, `elegir_mejor_candidato` | RP / PV | MEDIA |
| COR-07 | **No reproducible**: sin `requirements.txt` ni versiones fijadas (`pip install fastapi uvicorn spylls`), sin control de versiones, sin pruebas; `venv` de Windows copiado a macOS y rutas fijas (`/home/fabian/...`, `C:\corrector`). `/prueba` es la única verificación. | carpeta | DC | MEDIA |
| COR-08 | **Licencia del diccionario `es_CO`** no documentada en el repositorio (los diccionarios Hunspell suelen tener licencia propia, p. ej. GPL/LGPL/MPL). Verificar antes de redistribuir. | archivos `.dic/.aff` | PV | BAJA |
| COR-09 | **Dos correctores coexisten**: el de Laravel (`DiccionarioController::palabraAproximada`, tablas Mongo `diccionario/palabras/palabras_tilde`, ruta `/api/corregir-cadena`) y este servicio; la llamada al backend está comentada en `busqueda.js` → el primero parece obsoleto (**validar antes de retirar**). | `busqueda.js`, `routes/web.php` | OM | BAJA |
| COR-10 | **Sin monitoreo ni logs** (solo `print`); si cae, el front espera 3 s en cada búsqueda antes de degradar. | `server_4.py`; `busqueda.js` | RP | BAJA |
| COR-11 | Dependencia `uvicorn.run("server_4:app")` exige que el archivo se llame así; nombre de archivo versionado (`server_4`) sin convención. | L440 | OM | BAJA |

## 3. Aspectos correctos
Hunspell se consulta primero y no se altera ninguna palabra válida (evita "computador → conmutador"); se preservan puntuación, espacios y mayúsculas; manejo correcto de tildes en la comparación; el front degrada con gracia si el servicio falla.

## 4. Mejoras propuestas (en el servicio, bajo riesgo, requieren tu autorización porque la carpeta está fuera del repo)
1. Variables de entorno para `HOST/PORT`; quitar `reload`; arrancar con `uvicorn server_4:app` (también en systemd).
2. `max_length` en `texto` (p. ej. 500 caracteres para búsquedas) y precalcular el índice normalizado al inicio.
3. Restringir CORS a los orígenes de BiblioPED; opcional token compartido.
4. Umbral/lista de excepciones para no corregir siglas y términos técnicos; devolver la lista de cambios para que el front pregunte "¿Quisiste decir…?".
5. `requirements.txt` con versiones y mover la carpeta a un repositorio propio (o a `tools/corrector/` del proyecto con tu aprobación).
6. Mover la llamada por el backend de Laravel (proxy `/api/corregir`) para esconder la IP y poder aplicar timeout, límite y caché.

Para validar rendimiento (COR-03) y calidad (COR-06) necesito instalar las 3 dependencias en un entorno virtual **aislado en el directorio temporal** (no toca tu carpeta) — pido autorización.
