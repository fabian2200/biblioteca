// Junta el CSS y el JS del tema (public/app-assets) en un archivo cada uno, en el MISMO orden que tenía vue.blade.php,
// para pasar de ~35 peticiones a 2. Las url() relativas del CSS se reescriben a rutas absolutas del sitio.
// Salida: public/tema/tema.<hash>.css|js y public/tema/manifest.json (lo lee el Blade). Se ejecuta con `npm run build` / `npm run dev`.
import { createHash } from 'node:crypto';
import { mkdirSync, readFileSync, readdirSync, rmSync, writeFileSync, existsSync } from 'node:fs';
import { dirname, posix, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const raiz = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const publico = resolve(raiz, 'public');

const CSS = [
    'app-assets/vendors/css/vendors.min.css',
    'app-assets/css/bootstrap.css',
    'app-assets/css/bootstrap-extended.css',
    'app-assets/css/colors.css',
    'app-assets/css/components.css',
    'app-assets/css/core/menu/menu-types/horizontal-menu.css',
    'app-assets/css/core/colors/palette-gradient.css',
    'app-assets/css/pages/search.css',
    'app-assets/css/font.css',
    'app-assets/css/5.14/css/all.css',
    'app-assets/css/plugins/extensions/toastr.css',
    'app-assets/vendors/css/extensions/toastr.css',
    'app-assets/css/pages/app-email.css',
    'app-assets/fonts/font-awesome/css/font-awesome.min.css',
    'app-assets/css/core/colors/palette-tooltip.css',
    'app-assets/vendors/css/tables/datatable/datatables.min.css',
    'app-assets/vendors/css/file-uploaders/dropzone.min.css',
    'app-assets/css-rtl/plugins/file-uploaders/dropzone.css',
    'assets/css/style.css',
    'css/navegador.css',
    'app-assets/fonts/simple-line-icons/style.css',
    'css/form_login_multi.css',
    'app-assets/css/pages/users.css',
];

const JS = [
    'app-assets/vendors/js/vendors.min.js',
    'app-assets/vendors/js/ui/jquery.sticky.js',
    'app-assets/vendors/js/charts/jquery.sparkline.min.js',
    'app-assets/js/core/app-menu.js',
    'app-assets/js/core/app.js',
    'app-assets/js/scripts/ui/breadcrumbs-with-stats.js',
    'app-assets/vendors/js/extensions/toastr.min.js',
    'app-assets/js/scripts/extensions/toastr.js',
    'app-assets/js/scripts/tooltip/tooltip.js',
    'app-assets/vendors/js/tables/datatable/datatables.min.js',
];

const leer = ruta => {
    const f = resolve(publico, ruta);
    if (!existsSync(f)) throw new Error('Falta ' + ruta);
    return readFileSync(f, 'utf8');
};

const reescribirUrls = (css, ruta) => css.replace(/url\(\s*(['"]?)([^'")]+)\1\s*\)/g, (m, q, u) => {
    if (/^(data:|https?:|\/\/|\/|#)/i.test(u)) return m;
    return `url(${q}/${posix.normalize(posix.join(posix.dirname(ruta), u))}${q})`;
});

const sinMapas = t => t.replace(/\/\*# sourceMappingURL=.*?\*\//g, '').replace(/\/\/# sourceMappingURL=.*$/gm, '');

const css = CSS.map(r => `/* ${r} */\n` + reescribirUrls(sinMapas(leer(r)), r)).join('\n');
const js = JS.map(r => `/* ${r} */\n` + sinMapas(leer(r))).join('\n;\n');

const hash = t => createHash('sha1').update(t).digest('hex').slice(0, 10);
const salida = resolve(publico, 'tema');
rmSync(salida, { recursive: true, force: true });
mkdirSync(salida, { recursive: true });
const nCss = `tema.${hash(css)}.css`;
const nJs = `tema.${hash(js)}.js`;
writeFileSync(resolve(salida, nCss), css);
writeFileSync(resolve(salida, nJs), js);
writeFileSync(resolve(salida, 'manifest.json'), JSON.stringify({ css: nCss, js: nJs }));
console.log(`tema: ${CSS.length} CSS + ${JS.length} JS -> ${nCss} (${(css.length / 1048576).toFixed(2)} MB), ${nJs} (${(js.length / 1048576).toFixed(2)} MB)`);
