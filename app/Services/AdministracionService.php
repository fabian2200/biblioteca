<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\ColegioRepositorio;
use App\Repositories\UsuarioRepositorio;
use App\Support\Contrasena;
use App\Support\HtmlSeguro;
use App\Support\Propiedad;
use App\Support\SubidaSegura;
use Illuminate\Http\UploadedFile;

/** Gestión de docentes, estudiantes e información del colegio (administrador). El perfil lo fija el servidor, no el cliente. */
class AdministracionService
{
    public function __construct(private UsuarioRepositorio $usuarios, private ColegioRepositorio $colegio)
    {
    }

    /** @return array<int, object> */
    public function listar(string $perfil): array
    {
        $lista = $this->usuarios->dePerfil($perfil);
        foreach ($lista as $usuario) {
            $usuario->estado ??= 'Activo';
        }

        return $lista;
    }

    public function crear(string $perfil, array $datos): void
    {
        $correo = (string) $datos['correo'];
        if ($this->usuarios->porCorreo($correo) !== null) {
            throw new ErrorDeNegocio(409, 'Ya hay un usuario registrado con ese nombre de correo.', ['campo' => 'correo']);
        }

        $base = [
            'nombre' => HtmlSeguro::texto($datos['nombre']),
            'correo' => $correo,
            'sexo' => $datos['sexo'] ?? null,
            'password' => Contrasena::hacer((string) $datos['password']),
            'tipo_registro' => $perfil,
        ];

        if ($perfil === 'docente') {
            $docente = ($datos['sexo'] ?? null) === 'Masculino' ? 'avatars/profesor.png' : 'avatars/profesora.png';
            $this->usuarios->crear($base + [
                'direccion' => $datos['direccion'] ?? null,
                'identificacion' => $datos['identificacion'] ?? null,
                'telefono' => $datos['telefono'] ?? null,
                'imagen' => $docente,
                'estado' => 'Activo',
            ]);

            return;
        }

        $this->usuarios->crear($base + [
            'grado' => $datos['grado'] ?? null,
            'grupo' => $datos['grupo'] ?? null,
            'jornada' => $datos['jornada'] ?? null,
            'imagen' => $datos['imagen'] ?? null,
        ]);
    }

    public function editar(string $perfil, string $id, array $datos): void
    {
        $oid = Propiedad::oid($id, 'id')->__toString();
        if ($this->usuarios->dePerfilPorId($perfil, $oid) === null) {
            throw new ErrorDeNegocio(404, 'Usuario no encontrado.');
        }
        if ($this->usuarios->correoEnUso((string) $datos['correo'], $oid)) {
            throw new ErrorDeNegocio(409, 'Ya hay un usuario registrado con ese nombre de correo.', ['campo' => 'correo']);
        }

        $set = [
            'nombre' => HtmlSeguro::texto($datos['nombre']),
            'correo' => (string) $datos['correo'],
            'sexo' => $datos['sexo'] ?? null,
            'imagen' => $datos['imagen'] ?? null,
            'estado' => $datos['estado'] ?? 'Activo',
        ];
        $set += $perfil === 'docente'
            ? ['direccion' => $datos['direccion'] ?? null, 'identificacion' => $datos['identificacion'] ?? null, 'telefono' => $datos['telefono'] ?? null]
            : ['grado' => $datos['grado'] ?? null, 'grupo' => $datos['grupo'] ?? null, 'jornada' => $datos['jornada'] ?? null];

        $clave = $datos['password'] ?? null;
        if ($clave !== null && $clave !== '') {
            $set['password'] = Contrasena::hacer((string) $clave);
        }

        $this->usuarios->actualizar($oid, $set);
    }

    public function colegio(): ?object
    {
        return $this->colegio->datos();
    }

    /** @param array{nombre: string, sede: string, municipio: string, departamento: string} $info */
    public function editarColegio(array $info, ?UploadedFile $logo, ?UploadedFile $portada): void
    {
        if ($this->colegio->datos() === null) {
            throw new ErrorDeNegocio(404, 'No hay información del colegio registrada.');
        }

        if ($logo !== null) {
            SubidaSegura::guardar($logo, 'img/colegio', ['png', 'jpg', 'jpeg', 'webp'], 5120, 'logo_colegio.png');
        }
        if ($portada !== null) {
            SubidaSegura::guardar($portada, 'img/colegio', ['png', 'jpg', 'jpeg', 'webp'], 5120, 'portada_colegio.png');
        }

        $this->colegio->fijar([
            'nombre' => HtmlSeguro::texto($info['nombre']),
            'sede' => HtmlSeguro::texto($info['sede']),
            'municipio' => HtmlSeguro::texto($info['municipio']),
            'departamento' => HtmlSeguro::texto($info['departamento']),
        ]);
    }
}
