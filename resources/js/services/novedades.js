import { tiempoRealDelNavegador } from './tiempoReal';
import { pinia } from '../pinia';
import { useSesion } from '../stores/sesion';

// Una sola instancia: las suscripciones iguales comparten consulta o conexión. SSE solo si el servidor lo anuncia en /sesion.
const tiempoReal = tiempoRealDelNavegador(() => useSesion(pinia).datos?.tiempo_real === true);

/**
 * Avisa a `alCambiar(resumen)` con el primer resumen y cada cambio (ver services/tiempoReal.ts).
 * Devuelve una promesa de la función para cancelar: llamarla al salir del componente.
 */
export async function suscribirNovedades(opciones, alCambiar) {
    try {
        await useSesion(pinia).cargar();
    } catch (e) {
        return () => {};
    }

    return tiempoReal.suscribir(opciones, alCambiar);
}
