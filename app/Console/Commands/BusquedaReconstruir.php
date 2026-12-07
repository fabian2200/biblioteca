<?php

namespace App\Console\Commands;

use App\Repositories\ContenidoRepositorio;
use Illuminate\Console\Command;

class BusquedaReconstruir extends Command
{
    protected $signature = 'busqueda:reconstruir';

    protected $description = 'Vuelve a llenar busqueda_texto (copia liviana para la búsqueda por relevancia) desde contenido_busqueda. Ejecutar tras mongo:indices.';

    public function handle(ContenidoRepositorio $contenido): int
    {
        $n = $contenido->reconstruirBusquedaTexto();
        $this->info("busqueda_texto reconstruida: {$n} documentos en ".config('mongo.database'));

        return self::SUCCESS;
    }
}
