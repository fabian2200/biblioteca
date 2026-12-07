import { http } from '../services/http_services';
import { esc } from './escape';
import { t } from '../i18n';

// tipo → [ícono, clave del título, campo de la ruta]; el resto de tipos cae en "Nuevo comentario!".
const TIPOS = {
    0: { icono: 'feather icon-share-2', titulo: 'notificaciones.recomendacion.titulo', ruta: 'ruta' },
    1: { icono: 'feather icon-users', titulo: 'notificaciones.invitacion.titulo', ruta: 'ruta_foro' },
    2: { icono: 'feather icon-thumbs-up', titulo: 'notificaciones.reaccion.titulo', ruta: 'ruta' },
    20: { icono: 'feather icon-message-circle', titulo: 'notificaciones.comentarioForo.titulo', ruta: 'ruta_foro' },
};
const OTRO = { icono: 'feather icon-message-circle', titulo: 'notificaciones.comentario.titulo', ruta: 'ruta' };

function cuerpo(n) {
    const profesor = esc(n.profesor && n.profesor.nombre);
    if (n.tipo == 0) return t('notificaciones.recomendacion.cuerpo', { profesor });
    if (n.tipo == 1) return t('notificaciones.invitacion.cuerpo', { profesor });
    return esc(n.tema) + '.';
}

function item(n) {
    const tipo = TIPOS[n.tipo] || OTRO;
    const estilo = n.estado == 'cerrado' ? " style='background-color: #f9a8252e'" : '';
    const capitalizado = n.tipo == 0 || n.tipo == 1 ? '' : " style='text-transform: capitalize'";
    const a = document.createElement('a');
    a.style.width = '100%';
    a.setAttribute('type', 'button');
    a.dataset.id = n._id && n._id.$oid;
    a.dataset.ruta = n[tipo.ruta] || '';
    a.innerHTML = `<div${estilo} class='media'><div class='media-left align-self-center'><i class='${tipo.icono} icon-bg-circle bg-yellow bg-darken-3'></i></div>`
        + `<div class='media-body'><h6 class='media-heading'><strong>${esc(t(tipo.titulo))}</strong></h6>`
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
