import { http } from '../services/http_services';
import { esc } from './escape';

// tipo → [ícono, título, campo de la ruta, texto]; el resto de tipos cae en "Nuevo comentario!".
const TIPOS = {
    0: { icono: 'feather icon-share-2', titulo: 'Nueva Recomendación!', ruta: 'ruta' },
    1: { icono: 'feather icon-users', titulo: 'Nueva invitación a foro!', ruta: 'ruta_foro' },
    2: { icono: 'feather icon-thumbs-up', titulo: 'Nueva reacción!', ruta: 'ruta' },
    20: { icono: 'feather icon-message-circle', titulo: 'Nuevo comentario en foro!', ruta: 'ruta_foro' },
};
const OTRO = { icono: 'feather icon-message-circle', titulo: 'Nuevo comentario!', ruta: 'ruta' };

function cuerpo(n) {
    if (n.tipo == 0) return `El docente <strong>${esc(n.profesor && n.profesor.nombre)}</strong> te ha recomendado un contenido.`;
    if (n.tipo == 1) return `El docente <strong>${esc(n.profesor && n.profesor.nombre)}</strong> te invitó a un foro.`;
    return esc(n.tema) + '.';
}

function item(n) {
    const t = TIPOS[n.tipo] || OTRO;
    const estilo = n.estado == 'cerrado' ? " style='background-color: #f9a8252e'" : '';
    const capitalizado = n.tipo == 0 || n.tipo == 1 ? '' : " style='text-transform: capitalize'";
    const a = document.createElement('a');
    a.style.width = '100%';
    a.setAttribute('type', 'button');
    a.dataset.id = n._id && n._id.$oid;
    a.dataset.ruta = n[t.ruta] || '';
    a.innerHTML = `<div${estilo} class='media'><div class='media-left align-self-center'><i class='${t.icono} icon-bg-circle bg-yellow bg-darken-3'></i></div>`
        + `<div class='media-body'><h6 class='media-heading'><strong>${t.titulo}</strong></h6>`
        + `<p class='notification-text font-small-3 text-muted'${capitalizado}>${cuerpo(n)}</p><small>`
        + `<time class='media-meta text-muted' datetime='2015-06-11T18:29:20+08:00'><strong>${esc(n.fecha)} | ${esc(n.horas)}</strong></time></small></div></div>`;
    a.addEventListener('click', () => cambiarEstadoNotificacion(a.dataset.id, a.dataset.ruta));

    return a;
}

export async function verNotificaciones() {
    try {
        const { data } = await http({ silencioso: true }).get('/api/v1/notificaciones');
        const lista = document.getElementById('lista_notificaciones');
        const contador = document.getElementById('numero_notificaciones');
        if (!lista) return;
        lista.replaceChildren(...data.map(item));
        if (contador) contador.textContent = data.filter(n => n.estado == 'cerrado').length;
    } catch (error) {
        // Consulta periódica: un fallo puntual no debe molestar; se reintenta en el siguiente ciclo.
    }
}

export async function cambiarEstadoNotificacion(id, ruta) {
    try {
        await http().post('/api/v1/notificaciones/' + encodeURIComponent(id) + '/leida');
        verNotificaciones();
        window.location.href = '/' + ruta;
    } catch (error) {
        // el aviso lo muestra http_services.js
    }
}
