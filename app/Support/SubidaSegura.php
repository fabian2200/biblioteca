<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Symfony\Component\Mime\MimeTypes;

/**
 * Guarda archivos subidos sin confiar en el nombre ni en la extensión del cliente:
 * la extensión sale del tipo MIME detectado y debe estar en la lista permitida.
 */
class SubidaSegura
{
    /**
     * Mueve el archivo a public_path($carpeta) y devuelve el nombre guardado
     * (`<uuid>.<ext>`, o $nombreFijo si se indica). Rechaza con 422 si no es válido.
     *
     * @param  string[]  $extensiones
     */
    public static function guardar(?UploadedFile $archivo, string $carpeta, array $extensiones, int $maxKb, ?string $nombreFijo = null): string
    {
        if ($archivo === null || ! $archivo->isValid()) {
            Entrada::rechazar('multimedia', 'Falta el archivo o la subida no fue válida.');
        }

        if ($archivo->getSize() > $maxKb * 1024) {
            Entrada::rechazar('multimedia', "El archivo supera el máximo de {$maxKb} KB.");
        }

        $extension = self::extensionPermitida($archivo, $extensiones);

        if ($extension === null) {
            Entrada::rechazar('multimedia', 'Tipo de archivo no permitido. Permitidos: '.implode(', ', $extensiones).'.');
        }

        $nombre = $nombreFijo ?? (string) Str::uuid().'.'.$extension;
        $archivo->move(public_path($carpeta), $nombre);

        return $nombre;
    }

    /** Primera extensión del MIME detectado que esté en la lista permitida, o null. */
    private static function extensionPermitida(UploadedFile $archivo, array $permitidas): ?string
    {
        $mime = $archivo->getMimeType();

        if (! $mime) {
            return null;
        }

        foreach (MimeTypes::getDefault()->getExtensions($mime) as $extension) {
            if (in_array($extension, $permitidas, true)) {
                return $extension;
            }
        }

        return null;
    }
}
