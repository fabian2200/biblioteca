<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\UsuarioRepositorio;
use App\Support\Contrasena;
use App\Support\NombreUsuario;
use App\Support\HtmlSeguro;

class PerfilService
{
    public function __construct(private UsuarioRepositorio $usuarios) {}

    public function ficha(string $idUsuario): ?object
    {
        return $this->usuarios->ficha($idUsuario);
    }

    /** El perfil (tipo de usuario) nunca se cambia desde aquí. Devuelve nombre, correo e imagen guardados. */
    public function actualizar(string $idUsuario, array $datos): array
    {
        $correo = trim((string) $datos['correo']);
        if ($this->usuarios->correoEnUso($correo, $idUsuario)) {
            throw new ErrorDeNegocio(409, NombreUsuario::MENSAJE_DUPLICADO, ['campo' => 'correo']);
        }

        $set = [
            'nombre' => HtmlSeguro::texto($datos['nombre'] ?? ''),
            'sexo' => $datos['sexo'] ?? null,
            'grado' => $datos['grado'] ?? null,
            'grupo' => $datos['grupo'] ?? null,
            'jornada' => $datos['jornada'] ?? null,
            'imagen' => $datos['imagen'] ?? null,
            'correo' => $correo,
        ];
        $clave = $datos['password'] ?? null;
        if ($clave !== null && $clave !== '') {
            $set['password'] = Contrasena::hacer((string) $clave);
        }

        $this->usuarios->actualizar($idUsuario, $set);

        return ['nombre' => $set['nombre'], 'correo' => $correo, 'imagen' => $set['imagen']];
    }

    public function cambiarPassword(string $idUsuario, string $actual, string $nueva): void
    {
        $usuario = $this->usuarios->porId($idUsuario);

        if (! $usuario || ! Contrasena::verificar($actual, $usuario->password ?? null)) {
            throw new ErrorDeNegocio(422, '¡La contraseña anterior no es correcta!', ['campo' => 'password_old']);
        }

        $this->usuarios->fijarPassword($idUsuario, Contrasena::hacer($nueva));
    }
}
