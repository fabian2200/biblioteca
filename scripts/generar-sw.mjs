// Genera public/sw.js a partir de resources/pwa/sw.plantilla.js: copia las reglas de resources/pwa/reglas.js, lista los archivos
// versionados de public/build/manifest.json y public/tema/manifest.json y pone una VERSION que cambia si cambia cualquiera.
// Uso: node scripts/generar-sw.mjs [--raiz=<carpeta con public/>]   (lo ejecuta `npm run build`)
import { createHash } from 'node:crypto';
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const aqui = dirname(fileURLToPath(import.meta.url));
const raiz = process.argv.find((a) => a.startsWith('--raiz='))?.slice(7) ?? resolve(aqui, '..');
const leerJson = (ruta) => (existsSync(ruta) ? JSON.parse(readFileSync(ruta, 'utf8')) : {});

const precache = new Set();
const build = leerJson(resolve(raiz, 'public/build/manifest.json'));
for (const entrada of Object.values(build)) {
    if (!entrada.isEntry) continue;
    const visitar = (e) => {
        precache.add('/build/' + e.file);
        (e.css ?? []).forEach((c) => precache.add('/build/' + c));
        (e.imports ?? []).forEach((clave) => { if (build[clave] && !precache.has('/build/' + build[clave].file)) visitar(build[clave]); });
    };
    visitar(entrada);
}
const tema = leerJson(resolve(raiz, 'public/tema/manifest.json'));
for (const archivo of [tema.css, tema.js]) if (archivo) precache.add('/tema/' + archivo);
const lista = [...precache].sort();

const reglas = readFileSync(resolve(aqui, '../resources/pwa/reglas.js'), 'utf8').replace(/^export /gm, '');
const plantilla = readFileSync(resolve(aqui, '../resources/pwa/sw.plantilla.js'), 'utf8');
const version = createHash('sha1').update(JSON.stringify(lista)).update(plantilla).update(reglas).digest('hex').slice(0, 12);

const salida = plantilla.replace('__VERSION__', version).replace('__PRECACHE__', JSON.stringify(lista, null, 4)).replace('/*__REGLAS__*/', () => reglas);
writeFileSync(resolve(raiz, 'public/sw.js'), salida);
console.log(`public/sw.js generado: versión ${version}, ${lista.length} archivos precargados`);
