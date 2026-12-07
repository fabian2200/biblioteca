<?php

namespace Tests\Feature;

use App\Support\RespaldoMongo;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Client;
use MongoDB\Database;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class RespaldoMongoTest extends TestCase
{
    use UsaMongoDePrueba;

    private const BASE_RESTAURADA = 'ped_biblioteca_restore_test';

    /** @var string[] */
    private array $carpetas = [];

    protected function tearDown(): void
    {
        $this->baseRestaurada()->drop();

        foreach ($this->carpetas as $carpeta) {
            if (is_dir($carpeta)) {
                foreach (glob($carpeta.'/*') as $archivo) {
                    unlink($archivo);
                }
                rmdir($carpeta);
            }
        }

        parent::tearDown();
    }

    private function baseRestaurada(): Database
    {
        return (new Client(config('mongo.uri')))->selectDatabase(self::BASE_RESTAURADA);
    }

    private function carpetaTemporal(): string
    {
        return $this->carpetas[] = sys_get_temp_dir().'/respaldo-'.uniqid();
    }

    public function test_ida_y_vuelta_conserva_tipos_y_utf8(): void
    {
        $id = new ObjectId();
        $fecha = new UTCDateTime(1700000000000);
        MongoPrueba::base()->selectCollection('muestra')->insertOne([
            '_id' => $id,
            'fecha' => $fecha,
            'n' => 7,
            'texto' => 'Ñandú – célula eucariota',
            'anidado' => ['lista' => [1, 2]],
        ]);
        $destino = $this->carpetaTemporal();

        (new RespaldoMongo())->respaldar(MongoPrueba::base(), $destino);
        $conteos = (new RespaldoMongo())->restaurar($destino, $this->baseRestaurada());

        $this->assertSame(['muestra' => 1], $conteos);
        $doc = $this->baseRestaurada()->selectCollection('muestra')->findOne([]);
        $this->assertInstanceOf(ObjectId::class, $doc->_id);
        $this->assertSame((string) $id, (string) $doc->_id);
        $this->assertInstanceOf(UTCDateTime::class, $doc->fecha);
        $this->assertSame((string) $fecha, (string) $doc->fecha);
        $this->assertSame(7, $doc->n);
        $this->assertSame('Ñandú – célula eucariota', $doc->texto);
    }

    public function test_coleccion_vacia_se_respalda_con_conteo_cero(): void
    {
        MongoPrueba::base()->createCollection('vacia');

        $conteos = (new RespaldoMongo())->respaldar(MongoPrueba::base(), $this->carpetaTemporal());

        $this->assertSame(0, $conteos['vacia']);
    }

    public function test_base_sin_colecciones_falla_y_no_crea_carpeta(): void
    {
        $destino = $this->carpetaTemporal();

        try {
            (new RespaldoMongo())->respaldar(MongoPrueba::base(), $destino);
            $this->fail('Debió lanzar RuntimeException');
        } catch (\RuntimeException $e) {
            $this->assertDirectoryDoesNotExist($destino);
        }
    }

    public function test_restaurar_se_niega_a_mezclar_con_datos_existentes(): void
    {
        MongoPrueba::base()->selectCollection('muestra')->insertOne(['a' => 1]);
        $destino = $this->carpetaTemporal();
        (new RespaldoMongo())->respaldar(MongoPrueba::base(), $destino);
        // La base destino ya tiene un documento DIFERENTE (otro _id) en esa colección.
        $this->baseRestaurada()->selectCollection('muestra')->insertOne(['a' => 99]);

        try {
            (new RespaldoMongo())->restaurar($destino, $this->baseRestaurada());
            $this->fail('Debió lanzar RuntimeException');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('muestra', $e->getMessage());
        }

        $this->assertSame(1, $this->baseRestaurada()->selectCollection('muestra')->countDocuments([]));
    }

    public function test_restaurar_exige_sufijo_test_sin_forzar(): void
    {
        $this->artisan('mongo:restaurar', ['carpeta' => sys_get_temp_dir(), '--base' => 'ped_biblioteca'])
            ->assertExitCode(1);
    }
}
