<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Saneamiento de texto que luego se muestra con v-html o dentro del HTML.
 * texto(): quita todo el HTML. enriquecido(): lista blanca para el editor Quill.
 */
class HtmlSeguro
{
    private static ?HTMLPurifier $purificador = null;

    private static ?HTMLPurifier $purificadorContenido = null;

    public static function texto(mixed $valor): string
    {
        if (! is_string($valor)) {
            return '';
        }

        // Quita bloques completos que no son texto visible y luego cualquier etiqueta.
        $limpio = preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', '', $valor);
        $limpio = strip_tags($limpio ?? '');

        return trim($limpio);
    }

    public static function enriquecido(mixed $valor): string
    {
        if (! is_string($valor) || $valor === '') {
            return '';
        }

        return trim(self::purificador()->purify($valor));
    }

    /**
     * HTML del contenido didáctico (editor completo): títulos, listas, tablas, imágenes (incluidas las incrustadas en
     * base64) y videos por iframe https. Sin scripts, manejadores de eventos ni enlaces javascript:.
     */
    public static function contenido(mixed $valor): string
    {
        if (! is_string($valor) || $valor === '') {
            return '';
        }

        if (self::$purificadorContenido === null) {
            $carpeta = storage_path('app/purifier');
            if (! is_dir($carpeta)) {
                @mkdir($carpeta, 0775, true);
            }

            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', $carpeta);
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'data' => true]);
            $config->set('HTML.SafeIframe', true);
            $config->set('URI.SafeIframeRegexp', '%^https://%');
            $config->set('HTML.TargetBlank', true);
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            $config->set('Attr.AllowedRel', ['noopener', 'noreferrer', 'nofollow']);
            $config->set('AutoFormat.RemoveEmpty', false);

            self::$purificadorContenido = new HTMLPurifier($config);
        }

        return trim(self::$purificadorContenido->purify($valor));
    }

    private static function purificador(): HTMLPurifier
    {
        if (self::$purificador === null) {
            $carpeta = storage_path('app/purifier');
            if (! is_dir($carpeta)) {
                @mkdir($carpeta, 0775, true);
            }

            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', $carpeta);
            $config->set('HTML.Allowed', 'p,br,b,strong,i,em,u,ul,ol,li,a[href],blockquote,h1,h2,h3,span');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            $config->set('HTML.TargetBlank', true);
            $config->set('HTML.Nofollow', true);
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            $config->set('Attr.AllowedRel', ['noopener', 'noreferrer', 'nofollow']);
            $config->set('AutoFormat.RemoveEmpty', false);

            self::$purificador = new HTMLPurifier($config);
        }

        return self::$purificador;
    }
}
