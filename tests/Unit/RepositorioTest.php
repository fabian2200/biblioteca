<?php

namespace Tests\Unit;

use App\Mongo\Conexion;
use App\Repositories\Repositorio;
use Illuminate\Http\Exceptions\HttpResponseException;
use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\TestCase;

class RepositorioTest extends TestCase
{
    use UsaMongoDePrueba;

    private function repo(): Repositorio
    {
        return new class(app(Conexion::class)) extends Repositorio
        {
            protected string $coleccion = 'pruebas_repo';
        };
    }

    public function test_la_conexion_es_un_singleton_y_usa_la_base_configurada(): void
    {
        $this->assertSame(app(Conexion::class), app(Conexion::class));
        $this->assertSame(config('mongo.database'), app(Conexion::class)->base()->getDatabaseName());
        $this->assertStringEndsWith('_test', app(Conexion::class)->base()->getDatabaseName());
    }

    public function test_crud_basico(): void
    {
        $repo = $this->repo();

        $id = $repo->insertar(['nombre' => 'a', 'n' => 1]);
        $this->assertSame('a', $repo->porId($id)->nombre);

        $this->assertSame(1, $repo->actualizar($id, ['nombre' => 'b']));
        $this->assertSame('b', $repo->porId($id)->nombre);

        $this->assertCount(1, $repo->buscar(['nombre' => 'b']));
        $this->assertCount(0, $repo->buscar(['nombre' => 'zzz']));

        $this->assertSame(1, $repo->eliminar($id));
        $this->assertNull($repo->porId($id));
    }

    public function test_buscar_admite_opciones_de_orden_y_limite(): void
    {
        $repo = $this->repo();
        foreach ([3, 1, 2] as $n) {
            $repo->insertar(['n' => $n]);
        }

        $resultado = $repo->buscar([], ['sort' => ['n' => 1], 'limit' => 2]);

        $this->assertSame([1, 2], array_map(fn ($d) => $d->n, $resultado));
    }

    public function test_un_id_invalido_da_422_y_no_500(): void
    {
        try {
            $this->repo()->porId('zzz');
            $this->fail('Debía rechazar el id');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }
    }

    public function test_por_id_inexistente_devuelve_null(): void
    {
        $this->assertNull($this->repo()->porId((string) new ObjectId));
    }
}
