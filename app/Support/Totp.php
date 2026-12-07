<?php

namespace App\Support;

/** Contraseñas de un solo uso por tiempo (RFC 6238: HMAC-SHA1, pasos de 30 s, 6 dígitos). */
final class Totp
{
    private const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PERIODO = 30;

    public static function generarSecreto(): string
    {
        return self::base32(random_bytes(20));
    }

    public static function codigo(string $secretoBase32, int $momento): string
    {
        return self::codigoDePaso($secretoBase32, intdiv($momento, self::PERIODO));
    }

    /**
     * Paso (contador de 30 s) al que corresponde el código, o null si no vale en ninguno de los pasos de la ventana.
     * El llamador debe guardar el paso aceptado y rechazar pasos iguales o anteriores (un código no se reutiliza).
     */
    public static function paso(string $secretoBase32, string $codigo, int $momento, int $ventana = 1): ?int
    {
        if (! preg_match('/^\d{6}$/', $codigo)) {
            return null;
        }

        $actual = intdiv($momento, self::PERIODO);
        for ($paso = $actual - $ventana; $paso <= $actual + $ventana; $paso++) {
            if ($paso >= 0 && hash_equals(self::codigoDePaso($secretoBase32, $paso), $codigo)) {
                return $paso;
            }
        }

        return null;
    }

    public static function uri(string $secretoBase32, string $cuenta, string $emisor): string
    {
        return 'otpauth://totp/'.rawurlencode($emisor).':'.rawurlencode($cuenta).'?secret='.$secretoBase32.'&issuer='.rawurlencode($emisor);
    }

    private static function codigoDePaso(string $secretoBase32, int $paso): string
    {
        $hash = hash_hmac('sha1', pack('N2', 0, $paso), self::decodificar($secretoBase32), true);
        $desplazamiento = ord($hash[19]) & 0x0F;
        $numero = ((ord($hash[$desplazamiento]) & 0x7F) << 24)
            | (ord($hash[$desplazamiento + 1]) << 16)
            | (ord($hash[$desplazamiento + 2]) << 8)
            | ord($hash[$desplazamiento + 3]);

        return str_pad((string) ($numero % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private static function base32(string $binario): string
    {
        $bits = '';
        foreach (str_split($binario) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $salida = '';
        foreach (str_split($bits, 5) as $trozo) {
            $salida .= self::ALFABETO[bindec(str_pad($trozo, 5, '0'))];
        }

        return $salida;
    }

    private static function decodificar(string $base32): string
    {
        $bits = '';
        foreach (str_split(strtoupper($base32)) as $caracter) {
            $posicion = strpos(self::ALFABETO, $caracter);
            if ($posicion !== false) {
                $bits .= str_pad(decbin($posicion), 5, '0', STR_PAD_LEFT);
            }
        }

        $salida = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $salida .= chr(bindec($byte));
            }
        }

        return $salida;
    }
}
