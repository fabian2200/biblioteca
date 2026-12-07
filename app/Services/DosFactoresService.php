<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\UsuarioRepositorio;
use App\Support\Actor;
use App\Support\Totp;

/** Verificación en dos pasos (TOTP) opcional para docentes y administradores. Con AUTH_2FA apagada no existe. */
class DosFactoresService
{
    public function __construct(private UsuarioRepositorio $usuarios) {}

    public function habilitado(): bool
    {
        return (bool) config('seguridad.dos_factores');
    }

    /** Genera un secreto pendiente de confirmar. @return array{secreto: string, uri: string} */
    public function activar(Actor $actor): array
    {
        $usuario = $this->usuarioElegible($actor);
        if (($usuario->dos_factores->activo ?? false) === true) {
            throw new ErrorDeNegocio(409, 'La verificación en dos pasos ya está activa.');
        }

        $secreto = Totp::generarSecreto();
        $this->usuarios->actualizar($actor->id, ['dos_factores' => ['secreto' => $secreto, 'activo' => false, 'ultimo_paso' => 0]], '_id');

        return ['secreto' => $secreto, 'uri' => Totp::uri($secreto, (string) ($usuario->correo ?? $actor->id), (string) config('seguridad.emisor'))];
    }

    public function confirmar(Actor $actor, string $codigo): void
    {
        $usuario = $this->usuarioElegible($actor);
        $df = $usuario->dos_factores ?? null;
        if (! $df || ($df->activo ?? false) === true) {
            throw new ErrorDeNegocio(409, 'No hay una activación pendiente.');
        }

        $paso = $this->validar($df, $codigo);
        $this->usuarios->actualizar($actor->id, ['dos_factores.activo' => true, 'dos_factores.ultimo_paso' => $paso], '_id');
    }

    public function desactivar(Actor $actor, string $codigo): void
    {
        $usuario = $this->usuarioElegible($actor);
        $df = $usuario->dos_factores ?? null;
        if (! $df || ($df->activo ?? false) !== true) {
            throw new ErrorDeNegocio(409, 'La verificación en dos pasos no está activa.');
        }

        $this->validar($df, $codigo);
        $this->usuarios->quitarDosFactores($actor->id);
    }

    /** En el login: si la cuenta tiene 2FA activo, exige un código válido y no usado antes. */
    public function exigirEnLogin(object $usuario, ?string $codigo): void
    {
        $df = $usuario->dos_factores ?? null;
        if (! $this->habilitado() || ! $df || ($df->activo ?? false) !== true) {
            return;
        }

        if ($codigo === null || $codigo === '') {
            throw new ErrorDeNegocio(401, 'Se requiere el código de verificación.', ['requiere_2fa' => true]);
        }

        $paso = $this->validar($df, $codigo);
        $this->usuarios->actualizar((string) $usuario->_id, ['dos_factores.ultimo_paso' => $paso], '_id');
    }

    private function usuarioElegible(Actor $actor): object
    {
        if (! $this->habilitado()) {
            throw new ErrorDeNegocio(404, 'No disponible.');
        }
        if (! in_array($actor->rol, ['docente', 'administrador'], true)) {
            throw new ErrorDeNegocio(403, 'Solo docentes y administradores pueden usar la verificación en dos pasos.');
        }

        return $this->usuarios->porId($actor->id, '_id') ?? throw new ErrorDeNegocio(404, 'Usuario no encontrado.');
    }

    /** Devuelve el paso aceptado; rechaza códigos erróneos, fuera de ventana o ya usados. */
    private function validar(object $df, string $codigo): int
    {
        $paso = Totp::paso((string) ($df->secreto ?? ''), $codigo, time());
        if ($paso === null || $paso <= (int) ($df->ultimo_paso ?? 0)) {
            throw new ErrorDeNegocio(401, 'Código de verificación incorrecto.');
        }

        return $paso;
    }
}
