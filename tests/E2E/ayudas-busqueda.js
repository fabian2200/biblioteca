// Simula la API de búsqueda para probar la hoja de resultados de la portada sin depender de datos reales.
// `sim.peticiones` guarda cada llamada ('busqueda:<tipo>:<pagina>:<grado>', 'total:<tipo>:<grado>', 'corregir') en orden de llegada.

const contenido = n => Array.from({ length: n }, (_, i) => ({
    parrafo: `Resumen número ${i + 1} sobre la célula.`,
    contenido_busqueda: { id_contenido: `c${i + 1}`, tipo_contenido: 'N', titulo: `Título de contenido ${i + 1}`, grado: '7', asignatura: 'BIOLOGÍA', imagen: '' },
}));
const videos = n => Array.from({ length: n }, (_, i) => ({
    contenido_busqueda: { tema: `Video ${i + 1}`, ruta: `v${i + 1}.mp4`, id_original: `v${i + 1}`, tipo_contenido: 'asignatura', asignatura: 'BIOLOGÍA', grado: '7', fecha: '2026-01-01', parrafo: 'Texto del video.' },
}));
const pixel = 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==';
const imagenes = n => Array.from({ length: n }, (_, i) => ({
    datos: { titulo: `Imagen ${i + 1}`, id_contenido: `i${i + 1}`, tipo_contenido: 'N', cont_documento: `<p><img src="${pixel}"></p>` },
}));
const metafactos = n => Array.from({ length: n }, (_, i) => ({ datos: { ruta: `m${i + 1}.png`, tema: `Mentefacto ${i + 1}` } }));

/** Intercepta /api/v1/busqueda, /busqueda/total y /corregir. Se puede cambiar sim.estado, sim.retrasoMs o sim.datos mientras corre. */
async function simularBusqueda(page, opciones = {}) {
    const sim = {
        peticiones: [],
        estado: 200,
        retrasoMs: 0,
        total: { numero_registros: 3, paginas_consulta: 1 },
        datos: { contenido: contenido(3), videos: videos(3), imagenes: imagenes(3), metafactos: metafactos(3) },
        pagina2: {},
        ...opciones,
    };
    const dormir = ms => new Promise(r => setTimeout(r, ms));
    await page.route('**/api/v1/corregir', async route => {
        sim.peticiones.push('corregir');
        const texto = JSON.parse(route.request().postData() || '{}').texto || '';
        await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ texto_corregido: texto, cambios: [] }) });
    });
    await page.route('**/api/v1/busqueda/total?**', async route => {
        const q = new URL(route.request().url()).searchParams;
        sim.peticiones.push(`total:${q.get('tipo')}:${q.get('grado')}`);
        if (sim.retrasoMs) await dormir(sim.retrasoMs);
        await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(sim.total) });
    });
    await page.route('**/api/v1/busqueda?**', async route => {
        const q = new URL(route.request().url()).searchParams;
        const tipo = q.get('tipo');
        sim.peticiones.push(`busqueda:${tipo}:${q.get('pagina')}:${q.get('grado')}`);
        if (sim.retrasoMs) await dormir(sim.retrasoMs);
        if (sim.estado !== 200) return route.fulfill({ status: sim.estado, contentType: 'application/json', body: '{"detail":"Fallo simulado"}' });
        const cuerpo = q.get('pagina') === '1' ? sim.datos[tipo] : (sim.pagina2[tipo] || []);
        return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(cuerpo) });
    });
    return sim;
}

const cuentaBusquedas = sim => sim.peticiones.filter(p => p.startsWith('busqueda:')).length;

module.exports = { simularBusqueda, cuentaBusquedas, contenido, videos, imagenes, metafactos };
