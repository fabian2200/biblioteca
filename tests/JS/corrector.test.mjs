import test from 'node:test';
import assert from 'node:assert/strict';
import { crearCorrector, sugerirTexto } from '../../resources/js/services/corrector.js';

const externoFalso = (cadena) => async (texto) => ({ data: { cadena: cadena ?? texto, corregido: cadena !== undefined && cadena !== texto, success: true } });
const falla = (status) => async () => { throw status ? { response: { status } } : new Error('Network Error'); };

test('corrector integrado: aplica el texto corregido y no consulta el externo', async () => {
    let externoLlamado = false;
    const corregir = crearCorrector({
        interno: async () => ({ texto_corregido: 'la célula', cambios: [{ original: 'selula', sugerencias: ['célula'], aplicado: true }] }),
        externo: async () => { externoLlamado = true; },
    });

    const r = await corregir('la selula');

    assert.deepEqual(r, { data: { cadena: 'la célula', corregido: true, success: true } });
    assert.equal(externoLlamado, false);
});

test('texto igual: corregido es falso', async () => {
    const corregir = crearCorrector({
        interno: async (t) => ({ texto_corregido: t, cambios: [] }),
        externo: externoFalso(),
    });

    assert.deepEqual(await corregir('mitosis'), { data: { cadena: 'mitosis', corregido: false, success: true } });
});

test('404 (bandera apagada): usa el servicio externo y no vuelve a intentar el interno', async () => {
    let intentos = 0;
    const corregir = crearCorrector({
        interno: async () => { intentos++; return falla(404)(); },
        externo: externoFalso('célula'),
    });

    assert.equal((await corregir('selula')).data.cadena, 'célula');
    assert.equal((await corregir('selula')).data.cadena, 'célula');
    assert.equal(intentos, 1);
});

test('red caída o 503: cae al externo pero reintenta el interno en la siguiente consulta', async () => {
    let intentos = 0;
    const corregir = crearCorrector({
        interno: async () => { intentos++; return falla(intentos === 1 ? 0 : 503)(); },
        externo: externoFalso('célula'),
    });

    assert.equal((await corregir('selula')).data.cadena, 'célula');
    assert.equal((await corregir('selula')).data.cadena, 'célula');
    assert.equal(intentos, 2);
});

test('empate: no reemplaza y propone el texto con la mejor sugerencia', async () => {
    const corregir = crearCorrector({
        interno: async () => ({ texto_corregido: 'el suello', cambios: [{ original: 'suello', sugerencias: ['sello', 'suelo'], aplicado: false }] }),
        externo: externoFalso(),
    });

    assert.deepEqual(await corregir('el suello'), { data: { cadena: 'el suello', corregido: false, success: true, sugerido: 'el sello' } });
});

test('sugerirTexto: varias palabras empatadas, repetidas, y nada que sugerir', () => {
    const cambios = [
        { original: 'aaaa', sugerencias: ['bbbb'], aplicado: false },
        { original: 'aaaa', sugerencias: ['cccc'], aplicado: false },
        { original: 'dddd', sugerencias: ['eeee'], aplicado: true },
    ];

    assert.equal(sugerirTexto('aaaa y aaaa', cambios), 'bbbb y cccc');
    assert.equal(sugerirTexto('texto', [{ original: 'texto', sugerencias: [], aplicado: false }]), '');
    assert.equal(sugerirTexto('texto', []), '');
});
