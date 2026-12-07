import test from 'node:test';
import assert from 'node:assert/strict';
import { createPinia, setActivePinia } from 'pinia';
import { useSesion, configurarSesion } from '../../resources/js/stores/sesion.ts';

/** Servidor de /sesion simulado: cuenta las peticiones y responde con lo indicado. */
function servidor(datos) {
    const estado = { llamadas: 0 };
    configurarSesion(async () => { estado.llamadas++; await new Promise(r => setTimeout(r, 5)); return datos; });
    return estado;
}

test('dos cargar() simultáneos hacen una sola petición y cargar(true) otra', async () => {
    setActivePinia(createPinia());
    const s = servidor({ id: { $oid: 'a1' }, tipo_registro: 'docente' });
    const sesion = useSesion();
    const [a, b] = await Promise.all([sesion.cargar(), sesion.cargar()]);
    assert.equal(s.llamadas, 1);
    assert.equal(a, b);
    await sesion.cargar();
    assert.equal(s.llamadas, 1, 'ya cargada: se reutiliza');
    await sesion.cargar(true);
    assert.equal(s.llamadas, 2);
});

test('derivados por rol y asistente', async () => {
    setActivePinia(createPinia());
    servidor({ id: { $oid: 'a1' }, tipo_registro: 'docente', asistente: true });
    const sesion = useSesion();
    assert.equal(sesion.esDocente, false, 'antes de cargar no hay rol');
    await sesion.cargar();
    assert.equal(sesion.esDocente, true);
    assert.equal(sesion.esAdministrador, false);
    assert.equal(sesion.asistente, true);
});

test('cerrar() vacía todo y sin sesión (id null) no hay rol', async () => {
    setActivePinia(createPinia());
    servidor({ id: { $oid: 'a1' }, tipo_registro: 'administrador' });
    const sesion = useSesion();
    await sesion.cargar();
    assert.equal(sesion.esAdministrador, true);
    sesion.cerrar();
    assert.equal(sesion.datos, null);
    assert.equal(sesion.cargada, false);
    assert.equal(sesion.esAdministrador, false);

    servidor({ id: null });
    await sesion.cargar();
    assert.equal(sesion.hayUsuario, false);
});
