// Mapa de la migración a i18n: cuenta los textos en español que siguen escritos dentro de las plantillas y los scripts.
// Uso: node scripts/textos_sin_traducir.mjs [--detalle]. Solo informa (código de salida 0): sirve para ver el avance.
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const raiz = process.argv.find(a => a.startsWith('--raiz='))?.slice(7) ?? path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../resources/js');
const detalle = process.argv.includes('--detalle');

function archivos(dir) {
    return fs.readdirSync(dir, { withFileTypes: true }).flatMap(e => {
        const ruta = path.join(dir, e.name);
        if (e.isDirectory()) return e.name === 'i18n' ? [] : archivos(ruta);
        return /\.(vue|js|ts)$/.test(e.name) ? [ruta] : [];
    });
}

// Texto visible en una plantilla: lo que queda entre etiquetas, con letras (de preferencia con tilde, ñ, ¿ o ¡) y sin {{ }} solos.
const ENTRE_ETIQUETAS = />([^<>{}]*[A-Za-zÁÉÍÓÚÑáéíóúñ][^<>{}]*)</g;
const LITERAL_ES = /(['"`])([^'"`\n]*[áéíóúñÁÉÍÓÚÑ¿¡][^'"`\n]*)\1/g;

let total = 0;
const filas = [];
for (const f of archivos(raiz)) {
    const texto = fs.readFileSync(f, 'utf8');
    const plantilla = f.endsWith('.vue') ? (texto.match(/<template[\s\S]*<\/template>/) || [''])[0] : '';
    const enPlantilla = [...plantilla.matchAll(ENTRE_ETIQUETAS)].map(m => m[1].trim()).filter(s => s.length > 1 && !/^\W+$/.test(s));
    const enCodigo = [...texto.replace(/<template[\s\S]*<\/template>/, '').matchAll(LITERAL_ES)].map(m => m[2]);
    const n = enPlantilla.length + enCodigo.length;
    if (n === 0) continue;
    total += n;
    filas.push([path.relative(raiz, f).split(path.sep).join('/'), n, [...enPlantilla, ...enCodigo]]);
}
filas.sort((a, b) => b[1] - a[1]);
for (const [archivo, n, textos] of filas) {
    console.log(String(n).padStart(4), archivo);
    if (detalle) textos.forEach(t => console.log('      ·', t.slice(0, 90)));
}
console.log(`\nTotal de textos sin migrar a i18n: ${total} en ${filas.length} archivos`);
