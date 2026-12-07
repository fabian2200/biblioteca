<?php

namespace Tests\Unit;

use App\Support\Actor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** La política de autoría vive en Actor::esAutorOAdmin: autor o administrador, nadie más. */
class ActorPoliticaTest extends TestCase
{
    public static function casos(): array
    {
        return [
            'estudiante autor' => ['estudiante', 'u1', 'u1', true],
            'estudiante ajeno' => ['estudiante', 'u1', 'u2', false],
            'docente autor' => ['docente', 'u1', 'u1', true],
            'docente ajeno' => ['docente', 'u1', 'u2', false],
            'administrador ajeno' => ['administrador', 'u1', 'u2', true],
            'sin sesión (id vacío) y autor vacío' => ['estudiante', '', '', false],
            'autor numérico comparado como texto' => ['docente', '7', 7, true],
        ];
    }

    #[DataProvider('casos')]
    public function test_autor_o_administrador(string $rol, string $id, mixed $autor, bool $esperado): void
    {
        $this->assertSame($esperado, (new Actor($id, $rol))->esAutorOAdmin($autor));
    }
}
