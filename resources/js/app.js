import './bootstrap';
import '../css/tokens.css';
import '../css/explora-tokens.css';
import '../css/explora-cabecera.css';
import '../css/explora-base.css';
import '../css/explora-visor.css';
import '../css/explora-admin.css';
import '../css/explora-modales.css';

import { createApp } from 'vue'
import App from './components/App.vue'
import router from './router.js'
import { pinia } from './pinia'
import { i18n } from './i18n'
import { iniciar as iniciarShell } from './shell'
import { registrarPwa } from './pwa/registrar'
import { sanear } from './utils/sanear'

const app = createApp(App)
app.config.globalProperties.$sanear = sanear
app.use(pinia).use(i18n).use(router).mount('#app')
iniciarShell()
registrarPwa()

// Los errores de la API ya se avisaron en http_services.js: no se repiten como "Uncaught (in promise)".
window.addEventListener('unhandledrejection', evento => {
    if (evento.reason && evento.reason.isAxiosError) {
        evento.preventDefault();
    }
});

