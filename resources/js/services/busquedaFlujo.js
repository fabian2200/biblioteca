// Flujo de una búsqueda: busqueda + total + corrector en paralelo, cancelable y con caché.
// Las dependencias se inyectan para probarlo con node --test (en producción: services/busqueda.js).
import { claveCache, TIPOS_CON_FILTRO } from '../portada/busqueda.js';

const CON_CORRECTOR = ['contenido', 'imagenes', 'videos'];
const norm = t => String(t).trim().toLowerCase();
const abortado = () => new DOMException('Búsqueda cancelada', 'AbortError');

export function crearFlujo({ busqueda, total, corregir, cache, ahora = Date.now }) {
    const enVuelo = new Map(); // consultas idénticas en curso (p. ej. la precarga de la página 2 y el clic en «2»): una sola petición

    // Espera `promesa` pero se rinde con AbortError en cuanto se aborta `signal` (quien comparte la petición no la cancela).
    const conSenal = (promesa, signal) => (!signal ? promesa : new Promise((resolver, rechazar) => {
        if (signal.aborted) return rechazar(abortado());
        signal.addEventListener('abort', () => rechazar(abortado()), { once: true });
        promesa.then(resolver, rechazar);
    }));

    async function buscar(consulta, opciones = {}) {
        const { signal } = opciones;
        const clave = claveCache(consulta);
        const compartida = enVuelo.get(clave);
        if (compartida) {
            try { return await conSenal(compartida, signal); } catch (e) {
                if (e?.name === 'AbortError' && !signal?.aborted) return buscar(consulta, opciones); // abortó quien la inició, no nosotros
                throw e;
            }
        }
        const propia = ejecutar(consulta, opciones);
        enVuelo.set(clave, propia);
        try { return await propia; } finally { enVuelo.delete(clave); }
    }

    async function ejecutar(consulta, { signal } = {}) {
        const clave = claveCache(consulta);
        const guardado = cache.get(clave);
        if (guardado) {
            // «corregido» solo si se llegó por el alias (texto distinto del guardado), no al buscar el texto ya corregido.
            return { ...guardado, tiempo: 0, corregido: guardado.corregido && norm(consulta.texto) !== norm(guardado.texto), desdeCache: true };
        }

        const inicio = ahora();
        const opciones = { signal, silencioso: true };
        const revisar = () => { if (signal?.aborted) throw abortado(); };
        const envolver = async fn => {
            try { return await fn(); } catch (e) { revisar(); throw e; }
        };

        const primera = consulta.pagina === 1;
        const conTotal = TIPOS_CON_FILTRO.includes(consulta.tipo); // el paginador necesita el total en cualquier página
        const conCorrector = primera && CON_CORRECTOR.includes(consulta.tipo);
        const pedir = texto => Promise.all([
            envolver(() => busqueda(texto, consulta.tipo, consulta.pagina, consulta.grado, consulta.asignatura, opciones)),
            conTotal ? envolver(() => total(texto, consulta.tipo, consulta.pagina, consulta.grado, consulta.asignatura, opciones)) : Promise.resolve(null),
        ]);

        // El corrector corre a la vez que la búsqueda del texto original (solo en la primera página de contenido y videos).
        const correccion = conCorrector ? Promise.resolve().then(() => corregir(consulta.texto)).catch(() => null) : Promise.resolve(null);
        const [[resp, tot], cor] = await Promise.all([pedir(consulta.texto), correccion]);
        revisar();

        let texto = consulta.texto;
        let corregido = false;
        let sugerido = '';
        let datos = resp.data;
        let totales = tot ? tot.data : null;

        const cadena = cor?.data?.cadena;
        if (cor?.data?.success !== false && cadena && norm(cadena) !== norm(consulta.texto)) {
            const [r2, t2] = await pedir(cadena);
            revisar();
            texto = cadena;
            corregido = true;
            datos = r2.data;
            totales = t2 ? t2.data : null;
        } else if (cor?.data?.sugerido) {
            sugerido = cor.data.sugerido;
        }

        const resultado = { texto, corregido, sugerido, datos, total: totales, tiempo: Math.round(((ahora() - inicio) / 1000) * 100) / 100, desdeCache: false };
        cache.set(claveCache({ ...consulta, texto }), resultado);
        if (corregido) cache.alias(clave, claveCache({ ...consulta, texto }));
        return resultado;
    }

    return { buscar };
}
