import { cargarScript } from '../utils/cargarScript';

// El sitio está probado en Chrome: en otro navegador se muestra un aviso con fondo animado (tsParticles se carga bajo demanda).
const PARTICULAS = {
    fpsLimit: 60,
    particles: {
        number: {value: 160, density: {enable: true, area: 700}},
        color: {value: '#ffffff'},
        shape: {type: 'circle'},
        opacity: {value: 1, random: {enable: true, minimumValue: 0.1}, animation: {enable: true, speed: 1, minimumValue: 0, sync: false}},
        size: {value: 3, random: {enable: true, minimumValue: 1}},
        move: {enable: true, speed: 0.17, direction: 'none', random: true, straight: false, outModes: {default: 'out'}},
    },
    interactivity: {detectsOn: 'canvas', events: {resize: false}},
    detectRetina: true,
};

export function esChrome(ua = navigator.userAgent) {
    const m = ua.match(/(opera|chrome|safari|firefox|msie|trident(?=\/))\/?\s*(\d+)/i) || [];
    if (/trident/i.test(m[1])) return false;
    if (m[1] === 'Chrome' && /\b(OPR|Edge)\/(\d+)/.test(ua)) return false;

    return m[1] === 'Chrome';
}

export async function avisarSiNoEsChrome() {
    if (esChrome()) return;
    document.getElementById('errorNavegador').style.display = 'block';
    try {
        await cargarScript('/js/tsparticles.bundle.min.js'); // solo se descarga en navegadores no Chrome
        window.tsParticles.load('tsparticles', PARTICULAS);
    } catch (error) {
        // el fondo animado es decorativo
    }
}
