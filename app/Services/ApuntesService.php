<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\ApunteRepositorio;
use App\Support\HtmlSeguro;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;
use Barryvdh\DomPDF\Facade\Pdf;

class ApuntesService
{
    public const LIMITE = 10;

    public function __construct(private ApunteRepositorio $apuntes)
    {
    }

    public function listar(string $idUsuario): array
    {
        return $this->apuntes->deUsuario($idUsuario);
    }

    /** El apunte del usuario sobre ese contenido, o null. */
    public function delContenido(string $idUsuario, int $idContenido, string $tipo): ?object
    {
        return $this->apuntes->delContenido($idUsuario, $idContenido, $tipo);
    }

    /** Crea o actualiza el apunte propio; al llegar al límite solo permite actualizar los existentes. */
    public function guardar(string $idUsuario, int $idContenido, string $tipo, string $titulo, string $data, string $ruta): void
    {
        $existente = $this->apuntes->delContenido($idUsuario, $idContenido, $tipo);

        if (! $existente && $this->apuntes->contar($idUsuario) >= self::LIMITE) {
            throw new ErrorDeNegocio(409, '¡La cantidad maxima de apuntes que puedes guardar es ('.self::LIMITE.')!');
        }

        $this->apuntes->guardar($idUsuario, $idContenido, $tipo, [
            'titulo' => HtmlSeguro::texto($titulo),
            'data' => $data,
            'ruta' => $ruta,
        ]);
    }

    /** El apunte, solo si existe y es del usuario. */
    private function propio(string $idUsuario, string $idApunte): object
    {
        $apunte = $this->apuntes->porId($idApunte);
        if ($apunte === null) {
            throw new ErrorDeNegocio(404, 'Apunte no encontrado');
        }
        if ((string) $apunte->id_usuario !== $idUsuario) {
            throw new ErrorDeNegocio(403, 'Sin permiso');
        }

        return $apunte;
    }

    public function eliminar(string $idUsuario, string $idApunte): void
    {
        $this->propio($idUsuario, $idApunte);
        $this->apuntes->eliminar($idApunte);
    }

    /** Genera el PDF del apunte propio en public/pdfgenerados y devuelve el nombre del archivo. */
    public function exportarPdf(string $idUsuario, string $idApunte, string $titulo): string
    {
        $apunte = $this->propio($idUsuario, $idApunte);

        $carpeta = public_path('pdfgenerados');
        File::ensureDirectoryExists($carpeta);
        $archivo = 'apunte_usuario'.$idUsuario.'.pdf';
        $ruta = $carpeta.DIRECTORY_SEPARATOR.$archivo;

        if (file_exists($ruta)) {
            unlink($ruta);
        }
        Pdf::loadView('pdf.apuntes', ['titulo' => $titulo, 'html' => $apunte->data ?? ''])->save($ruta);

        return $archivo;
    }
}
