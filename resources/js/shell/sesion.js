import { http } from '../services/http_services';
import { verNotificaciones } from './notificaciones';
import { pinia } from '../pinia';
import { limpiarCachesPwa } from '../pwa/registrar';
import { suscribirNovedades } from '../services/novedades';
import { useSesion } from '../stores/sesion';

// Login, registro y cierre de sesión del shell (los modales viven en vue.blade.php).
// Usan http(): un token CSRF caduco (419) se recupera solo y los errores se avisan con toast.
let imagenRuta = 'avatars/default.png';

const base = () => (document.querySelector('meta[name="asset-base"]') || {}).content || '/';
const $ = (...a) => window.$(...a);

function avisarSiHaceFalta(error) {
    // El interceptor no avisa en 401 (p. ej. credenciales inválidas): aquí sí.
    if (!error.notificado && window.toastr) window.toastr.error(error.mensaje);
}

function alternarPanelLogin() {
    const loginBtn = document.querySelector('label.login');
    const signupBtn = document.querySelector('label.signup');
    const loginForm = document.querySelector('form.login');
    const loginText = document.querySelector('.title-text .login');
    if (!loginBtn || !signupBtn || !loginForm) return;
    const mover = valor => { loginForm.style.marginLeft = valor; if (loginText) loginText.style.marginLeft = valor; };
    signupBtn.onclick = () => mover('-50%');
    loginBtn.onclick = () => mover('0%');
}

async function iniciarSesion(e) {
    e.preventDefault();
    try {
        const { data } = await http().post('/api/v1/sesion', new URLSearchParams(new FormData(document.getElementById('miFormulario'))));
        window.toastr.success(data[0]);
        $('#modalLoginForm').modal('hide');
        const destino = ['estudiante', 'docente'].includes(data[2]) ? () => window.location.reload() : () => { window.location.href = '/admin'; };
        setTimeout(destino, 2000);
    } catch (error) {
        // Cuenta con verificación en dos pasos: se pide el código y se reintenta con el mismo formulario.
        if (error.problema && error.problema.requiere_2fa) mostrarCampoCodigo();
        avisarSiHaceFalta(error);
    }
}

function mostrarCampoCodigo() {
    const campo = document.getElementById('campoCodigo2fa');
    if (!campo) return;
    campo.classList.remove('d-none');
    const entrada = campo.querySelector('input');
    entrada.disabled = false; // un campo deshabilitado no se envía: sin 2FA el formulario es idéntico al de siempre
    entrada.focus();
}

async function registrar(e) {
    e.preventDefault();
    const datos = new URLSearchParams(new FormData(document.getElementById('miFormulario2')));
    datos.set('imagen', imagenRuta);
    try {
        const { data } = await http().post('/api/v1/registro', datos);
        window.toastr.success(data[0]);
        $('#modalLoginForm2').modal('hide');
        setTimeout(() => window.location.reload(), 2000);
    } catch (error) {
        avisarSiHaceFalta(error);
    }
}

async function cerrarSesion(e) {
    e.preventDefault();
    try {
        await http().delete('/api/v1/sesion');
        useSesion(pinia).cerrar();
        limpiarCachesPwa();
        setTimeout(() => { window.location.href = '/'; }, 1000);
    } catch (error) {
        avisarSiHaceFalta(error);
    }
}

export function asignarURL(url) {
    $('#modal_avatar').modal('hide');
    $('#imagen_avatar').attr('src', base() + url);
    imagenRuta = url;
}

export function iniciarShell() {
    alternarPanelLogin();
    document.getElementById('btnLogin')?.addEventListener('click', iniciarSesion);
    document.getElementById('btnRegistrar')?.addEventListener('click', registrar);
    document.getElementById('btnCerrarSesion')?.addEventListener('click', cerrarSesion);
    window.asignarURL = asignarURL;

    useSesion(pinia).cargar().then(data => {
        if (data && data.id != null) {
            // Con sesión: la campana se actualiza cuando cambian las notificaciones (SSE o sondeo adaptativo), no cada 10 s.
            let anterior = null;
            suscribirNovedades({}, resumen => {
                const actual = JSON.stringify(resumen.notificaciones);
                if (actual !== anterior) {
                    anterior = actual;
                    verNotificaciones();
                }
            });
        }
    }).catch(() => {});
}
