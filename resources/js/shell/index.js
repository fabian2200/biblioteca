import { iniciarShell } from './sesion';
import { avisarSiNoEsChrome } from './navegador';
import { buscarPablabraDiccionario } from './diccionario';

// Lo que antes era JS inline de vue.blade.php: el layout del tema (jQuery, toastr, tsParticles) se carga antes por <script>.
export function iniciar() {
    window.toastr.options = {
        closeButton: true, newestOnTop: false, progressBar: false, positionClass: 'toast-top-right',
        preventDuplicates: false, onclick: null, showDuration: '500', hideDuration: '1000', timeOut: '5000',
        extendedTimeOut: '1000', showEasing: 'swing', hideEasing: 'linear', showMethod: 'fadeIn', hideMethod: 'fadeOut',
    };
    window.buscarPablabraDiccionario = buscarPablabraDiccionario; // lo invoca el botón del modal de diccionario
    // Los avatares son imágenes con tabindex: Enter / Espacio las activan igual que el clic.
    document.addEventListener('keydown', e => {
        if ((e.key === 'Enter' || e.key === ' ') && e.target.matches && e.target.matches('.img_avatar_sel')) {
            e.preventDefault();
            e.target.click();
        }
    });
    avisarSiNoEsChrome();
    iniciarShell();
}
