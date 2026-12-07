<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class EntornoTest extends TestCase
{
    public function test_extensiones_requeridas_cargadas(): void
    {
        foreach (['mongodb', 'gd', 'mbstring', 'fileinfo', 'zip', 'curl', 'openssl'] as $extension) {
            $this->assertTrue(extension_loaded($extension), "Falta la extensión PHP: {$extension}");
        }
    }
}
