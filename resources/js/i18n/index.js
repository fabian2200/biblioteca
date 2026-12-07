import { createI18n } from 'vue-i18n'
import es from './es.json' with { type: 'json' }
import en from './en.json' with { type: 'json' }

// Todos los textos de la interfaz que ya migraron viven en es.json (la fuente de verdad: aquí se corrige la ortografía).
// Para agregar un idioma: crear `<codigo>.json` con las mismas claves y registrarlo en `messages`. Lo que falte cae a español.
function idiomaInicial() {
    try {
        const guardado = typeof localStorage !== 'undefined' ? localStorage.getItem('idioma') : null
        return guardado && ['es', 'en'].includes(guardado) ? guardado : 'es'
    } catch (e) {
        return 'es'
    }
}

export const i18n = createI18n({
    legacy: false,
    locale: idiomaInicial(),
    fallbackLocale: 'es',
    messages: { es, en },
    warnHtmlMessage: false, // los textos de las notificaciones llevan <strong> y se pintan con parámetros ya escapados
    missingWarn: false,
    fallbackWarn: false,
})

/** Traducción para módulos que no son componentes (shell/*). */
export const t = (clave, parametros) => i18n.global.t(clave, parametros ?? {})
