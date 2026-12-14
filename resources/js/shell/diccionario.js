import { http } from '../services/http_services';
import { ABREVIATURAS } from './abreviaturas';
import { esc } from './escape';

const por = id => document.getElementById(id);

function resaltar(significado) {
    let texto = significado.replace(/\. (\d+)\./g, '.<br> $1.').replace(/- /g, '');
    for (const [abreviatura, color] of ABREVIATURAS) {
        texto = texto.split(abreviatura).join(`<span style='color:${color}; font-weight: bold'>${abreviatura}</span>`);
    }

    return texto;
}

function pintarSugerencias(sugerencias) {
    const caja = por('sugerencias');
    if (!sugerencias.length) {
        caja.style.display = 'none';

        return;
    }
    caja.style.display = 'flex';
    caja.innerHTML = '<p style="width: 100%;font-size: 20px;color: #009199;font-weight: bold;">Búsquedas relacionadas</p><br>';
    sugerencias.forEach(palabra => {
        const span = document.createElement('span');
        span.className = 'badge badge_sug badge-warning';
        span.textContent = palabra;
        span.addEventListener('click', () => buscarPablabraDiccionario(palabra));
        caja.appendChild(span);
    });
}

export async function buscarPablabraDiccionario(texto) {
    if (!por('palabra_buscar')) return; // sin sesión el modal no trae buscador (la API exige sesión)
    if (texto != null) por('palabra_buscar').value = texto;
    const buscada = texto == null ? por('palabra_buscar').value : texto;

    try {
        const { data } = await http().get('/api/v1/diccionario/palabra', { params: { palabra: buscada } });
        por('definicion').innerHTML = `<strong style='font-style: italic; font-size: 20px'>Definición de (${esc(buscada)})</strong><br>` + resaltar(data.significado);
        por('mensaje_opcional').innerHTML = data.mensaje_opcional;
        por('imagenes_palabra').innerHTML = data.imagenes.map(i => `<img src="data:image/png;base64,${esc(i.url)}" alt="Imagen" />`).join('');
        pintarSugerencias(data.sugerencias);
    } catch (error) {
        // el aviso lo muestra http_services.js
    }
}
