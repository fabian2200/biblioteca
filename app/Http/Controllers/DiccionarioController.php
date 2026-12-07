<?php

namespace App\Http\Controllers;
use Illuminate\Database\Eloquent\Model;
use MongoDB\Client;
use Illuminate\Http\Request;
use DB;

use HTMLPurifier;
use HTMLPurifier_Config;

use Illuminate\Support\Str;

use Smalot\PdfParser\Parser;

use GuzzleHttp\Client as HttpClient;

require_once 'conexion.php';

class DiccionarioController extends Controller{

    protected static $mongoClient;
    protected static $mongoDB;

    public function __construct() {
        $instanciaConexion = new ClaseConexion();

        if (!isset(self::$mongoClient)) {
            self::$mongoClient = $instanciaConexion::$mongoClient;
        }

        if (!isset(self::$mongoDB)) {
            self::$mongoDB = $instanciaConexion::$mongoDB;
        }
    }

    public function palabras_tilde(Request $request) {
        $collection = self::$mongoDB->selectCollection('palabras');
      
        $resultado = $collection->find([
            'palabra' => ['$regex' => '[áéíóúÁÉÍÓÚ]']
        ])->toArray();

        $collection2 = self::$mongoDB->selectCollection('palabras_tilde');

        $palabras_agregadas = 0;
        foreach ($resultado as $line) {
            $line = $line->palabra;
            $line = mb_strtolower($line, 'UTF-8');
            if (preg_match('/[áéíóú]/u', $line)) {
                $wordCount = $collection2->count(['palabra' => $line]);
                if ($wordCount == 0) {
                    $elemento_ingresar = [
                        'palabra' => $line,
                        'sin_tilde' =>  self::removeAccents($line),
                    ];
                    $collection2->insertOne($elemento_ingresar);
                    $palabras_agregadas++;
                }
            }
        }
        return 'se agregaron: '.$palabras_agregadas;
    }

    function removeAccents($str) {
        $unwanted = array(
            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
            'Á' => 'A',
            'É' => 'E',
            'Í' => 'I',
            'Ó' => 'O',
            'Ú' => 'U',
        );
    
        return strtr($str, $unwanted);
    }

    public function leerDiccionario(Request $request) {
        $collection = self::$mongoDB->selectCollection('diccionario');

        $rutaPdf = public_path('diccionario-1.txt');
        $contenido = file_get_contents($rutaPdf);
        $parrafos = explode("->", $contenido);

        $palabras_agregadas = 0;

        foreach ($parrafos as $parrafo) {
            $tamanio = explode('.', $parrafo);
            if(count($tamanio) >= 2){
                $parrafo_limpio = str_replace("\n", " ", $parrafo);
                $palabra = explode('.', $parrafo_limpio, 2);

                $elemento_ingresar = [
                    'palabra' => $palabra[0],
                    'significado' => $palabra[1],
                ];
    
                $collection->insertOne($elemento_ingresar);
                $palabras_agregadas++;
            }
        }
       
        return 'se agregaron: '.$palabras_agregadas;
    }

    public function limpiar_palabras(Request $request) {
        $collection_diccionario = self::$mongoDB->selectCollection('diccionario');
      

        $expresionRegular = new \MongoDB\BSON\Regex(" o ");
        $valoresUnicos = $collection_diccionario->find(
            ['palabra' => $expresionRegular],
        )->toArray();

        $caracteresEspeciales = array(',');
        foreach ($valoresUnicos as &$documento) {
            //$documento->palabra = str_replace($caracteresEspeciales, '', $documento->palabra);
            $palabra_corregida = explode(" o ", $documento->palabra)[0];
            $collection_diccionario->updateOne(
                ['_id' => new \MongoDB\BSON\ObjectID($documento->_id)], 
                [            
                    '$set' => [
                        'palabra' => $palabra_corregida,
                    ]
                ]
            );
        }
    }

    public function insertarPalabras(){
        $collection_diccionario = self::$mongoDB->selectCollection('diccionario');
        $collection = self::$mongoDB->selectCollection('palabras');

        $palabras = "";

        $palabras = json_decode($palabras, true);

        foreach ($palabras as $key) {  
            $elemento_ingresar = [
                'palabra' =>  mb_strtolower($key["es_name"], 'UTF-8')
            ];
            $collection->insertOne($elemento_ingresar);
        }
    }

    
    public function insertarImagenes(){

        $collection_diccionario = self::$mongoDB->selectCollection('diccionario');

        $palabra_encontrada = $collection_diccionario->find(
            [],
            [
                'skip' => 83708,
                'limit' => 150000,
            ]
        )->toArray();

        foreach ($palabra_encontrada as $documento) {
            $query = $documento->palabra;

            $client = new HttpClient([
                'timeout' => 20,
                'http_errors' => false,
                'headers' => ['User-Agent' => 'Mozilla/5.0'],
            ]);

            $htmlContent = (string) $client->get('https://www.google.com/search?q=' . urlencode((string) $query) . '&tbm=isch&tbs=isz:ex,iszw:400,iszh:400')->getBody();
          
            $dom = new \DOMDocument();
            $dom->loadHTML($htmlContent);
    
            $imageElements = $dom->getElementsByTagName('img');

            $element = $imageElements[2];
            $element2 = $imageElements[3];
           
            
            if ($element) {
                $imageUrl =  $element->getAttribute('src');
                $imageData = base64_encode(file_get_contents($imageUrl));
            }else{
                $imageData = "";
            }

            if ($element2) {
                $imageUrl2 =  $element2->getAttribute('src');
                $imageData2 = base64_encode(file_get_contents($imageUrl2));
            }else{
                $imageData2 = "";
            }

            $images = [
                ['url' => $imageData],
                ['url' => $imageData2],
            ];

            $collection_diccionario->updateOne(
                ['_id' => new \MongoDB\BSON\ObjectID($documento->_id)],
                ['$set' => ['imagenes' => $images]]
            );
        }
    }

    /*
    public function insertarImagenes(){

        $palabra_encontrada = DB::connection('mysql')->table('productos')->get();

        foreach ($palabra_encontrada as $documento) {

            $query = $documento->descripcion;

            $client = new HttpClient([
                'timeout' => 20,
                'http_errors' => false,
                'headers' => ['User-Agent' => 'Mozilla/5.0'],
            ]);

            $htmlContent = (string) $client->get('https://www.google.com/search?q=' . urlencode((string) $query) . '&tbm=isch&tbs=isz:ex,iszw:400,iszh:400')->getBody();
          
            $dom = new \DOMDocument();
            $dom->loadHTML($htmlContent);
    
            $imageElements = $dom->getElementsByTagName('img');

            $element = $imageElements[2];
           
            if ($element) {
                $imageUrl =  $element->getAttribute('src');
                $imageData = base64_encode(file_get_contents($imageUrl));
            }else{
                $imageData = "";
            }

            DB::connection('mysql')->table('productos')
            ->where('id', $documento->id)
            ->update([
                'imagen' => $imageData,
            ]);

        }
    }
    */
}