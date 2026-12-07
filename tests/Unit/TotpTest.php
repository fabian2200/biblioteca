<?php

namespace Tests\Unit;

use App\Support\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    /** Secreto ASCII «12345678901234567890» del RFC 6238, en base32. */
    private const SECRETO = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function test_vectores_del_rfc_6238_sha1_a_seis_digitos(): void
    {
        // El RFC da 8 dígitos (94287082, 07081804, 14050471, 89005924, 69279037); a 6 son los últimos 6.
        $this->assertSame('287082', Totp::codigo(self::SECRETO, 59));
        $this->assertSame('081804', Totp::codigo(self::SECRETO, 1111111109));
        $this->assertSame('050471', Totp::codigo(self::SECRETO, 1111111111));
        $this->assertSame('005924', Totp::codigo(self::SECRETO, 1234567890));
        $this->assertSame('279037', Totp::codigo(self::SECRETO, 2000000000));
    }

    public function test_verificar_acepta_la_ventana_y_rechaza_lo_demas(): void
    {
        $this->assertSame(1, Totp::paso(self::SECRETO, '287082', 59));      // paso 1 (59/30)
        $this->assertSame(1, Totp::paso(self::SECRETO, '287082', 59 + 30)); // un paso después, dentro de la ventana
        $this->assertNull(Totp::paso(self::SECRETO, '287082', 59 + 90));    // fuera de la ventana
        $this->assertNull(Totp::paso(self::SECRETO, '000000', 59));
        $this->assertNull(Totp::paso(self::SECRETO, '28708', 59));          // longitud incorrecta
        $this->assertNull(Totp::paso(self::SECRETO, 'abcdef', 59));
    }

    public function test_secreto_generado_es_base32_de_32_caracteres_y_distinto_cada_vez(): void
    {
        $a = Totp::generarSecreto();

        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $a);
        $this->assertNotSame($a, Totp::generarSecreto());
    }

    public function test_uri_otpauth(): void
    {
        $uri = Totp::uri(self::SECRETO, 'ana@x.test', 'BiblioPED');

        $this->assertSame('otpauth://totp/BiblioPED:ana%40x.test?secret='.self::SECRETO.'&issuer=BiblioPED', $uri);
    }
}
