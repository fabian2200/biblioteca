import { createPinia } from 'pinia'

// Una sola instancia: la usan la aplicación, el router y los módulos del shell (que no son componentes).
export const pinia = createPinia()
