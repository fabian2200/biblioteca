<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\UsuarioRepositorio;
use App\Support\Contrasena;
use App\Support\NombreUsuario;
use App\Support\HtmlSeguro;
use MongoDB\BSON\ObjectId;

class SesionService
{
    public function __construct(private UsuarioRepositorio $usuarios) {}

    /** Verifica credenciales y estado de la cuenta; devuelve el usuario. Migra la contraseña antigua a hash. */
    public function autenticar(string $correo, string $clave): object
    {
        $usuario = $this->usuarios->porCorreo($correo);

        // Mismo mensaje para cuenta inexistente y clave incorrecta (no se enumeran usuarios).
        if (! $usuario || ! Contrasena::verificar($clave, $usuario->password ?? null)) {
            throw new ErrorDeNegocio(401, 'Usuario y/o contraseña incorrecta');
        }

        if (Contrasena::necesitaActualizar($usuario->password ?? null)) {
            $this->usuarios->fijarPassword((string) $usuario->_id, Contrasena::hacer($clave));
        }

        $exigeActivo = $usuario->tipo_registro === 'docente' || property_exists($usuario, 'estado');
        if ($exigeActivo && ($usuario->estado ?? null) !== 'Activo') {
            throw new ErrorDeNegocio(403, 'Usuario <strong> Inactivo </strong>, comuníquese con el administrador del sitio web.');
        }

        return $usuario;
    }

    /** Registro público: siempre crea un estudiante. Devuelve el usuario creado. */
    public function registrar(array $datos): object
    {
        $correo = trim((string) $datos['correo']);
        if ($this->usuarios->porCorreo($correo)) {
            throw new ErrorDeNegocio(409, NombreUsuario::MENSAJE_DUPLICADO, ['campo' => 'correo']);
        }

        $documento = [
            'nombre' => HtmlSeguro::texto($datos['nombre'] ?? ''),
            'sexo' => $datos['sexo'] ?? null,
            'grado' => $datos['grado'] ?? null,
            'grupo' => $datos['grupo'] ?? null,
            'jornada' => $datos['jornada'] ?? null,
            'tipo_registro' => 'estudiante',
            'imagen' => $datos['imagen'] ?? null,
            'correo' => $correo,
            'password' => Contrasena::hacer((string) $datos['password']),
        ];
        $documento['_id'] = new ObjectId($this->usuarios->insertar($documento));

        return (object) $documento;
    }
}
