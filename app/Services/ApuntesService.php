<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\ApunteRepositorio;
use App\Support\HtmlSeguro;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ApuntesService
{
    public const LIMITE = 10;

    public function __construct(private ApunteRepositorio $apuntes, private TareasService $tareas) {}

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

    /**
     * Pide el PDF del apunte propio: en línea (como siempre) o, con TAREAS_SEGUNDO_PLANO, deja la tarea en la cola.
     *
     * @return array{id: string, estado: string, resultado: ?array}
     */
    public function exportarPdf(string $idUsuario, string $idApunte, string $titulo): array
    {
        $this->propio($idUsuario, $idApunte);

        return $this->tareas->encolar('generar_pdf', ['id_usuario' => $idUsuario, 'id' => $idApunte, 'titulo' => $titulo], $idUsuario);
    }

    /** Genera el PDF en storage/app/apuntes-pdf (privado, nombre único) y devuelve el nombre del archivo. */
    public function generarPdf(string $idUsuario, string $idApunte, string $titulo): string
    {
        $apunte = $this->propio($idUsuario, $idApunte);

        $carpeta = storage_path('app/apuntes-pdf');
        File::ensureDirectoryExists($carpeta);
        $archivo = 'apunte_'.$idUsuario.'_'.Str::uuid()->toString().'.pdf';
        Pdf::loadView('pdf.apuntes', ['titulo' => $titulo, 'html' => $apunte->data ?? ''])->save($carpeta.DIRECTORY_SEPARATOR.$archivo);

        return $archivo;
    }

    /** Ruta del PDF solo si el nombre es de este usuario y existe; cualquier otra cosa es 404 (no revela si existe). */
    public function rutaPdf(string $idUsuario, string $archivo): string
    {
        $ruta = storage_path('app/apuntes-pdf'.DIRECTORY_SEPARATOR.$archivo);
        if (! preg_match('/^apunte_'.preg_quote($idUsuario, '/').'_[0-9a-f-]{36}\.pdf$/', $archivo) || ! is_file($ruta)) {
            throw new ErrorDeNegocio(404, 'El PDF no existe.');
        }

        return $ruta;
    }

    /** Borra los PDF con más de N días; devuelve cuántos. */
    public function purgarPdf(int $dias): int
    {
        $n = 0;
        foreach (glob(storage_path('app/apuntes-pdf/apunte_*.pdf')) ?: [] as $f) {
            if (filemtime($f) < time() - $dias * 86400 && @unlink($f)) {
                $n++;
            }
        }

        return $n;
    }
}
