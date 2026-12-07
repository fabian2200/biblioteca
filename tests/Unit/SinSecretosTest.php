<?php

namespace Tests\Unit;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class SinSecretosTest extends TestCase
{
    public function test_no_hay_credenciales_de_mongodb_en_el_codigo(): void
    {
        $raiz = dirname(__DIR__, 2);
        $hallazgos = [];

        foreach (['app', 'config', 'routes', 'resources'] as $carpeta) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz.'/'.$carpeta, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $archivo) {
                if (! $archivo->isFile() || ! preg_match('/\.(php|js|vue|json|env|yml|yaml)$/i', $archivo->getFilename())) {
                    continue;
                }
                if (preg_match('#mongodb(\+srv)?://[^\s"\']+:[^\s"\']+@#', (string) file_get_contents($archivo->getPathname()))) {
                    $hallazgos[] = substr($archivo->getPathname(), strlen($raiz) + 1);
                }
            }
        }

        $this->assertSame([], $hallazgos, 'Credenciales de MongoDB en: '.implode(', ', $hallazgos));
    }
}
