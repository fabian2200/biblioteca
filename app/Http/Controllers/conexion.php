<?php

namespace App\Http\Controllers;

use MongoDB\Client;

class ClaseConexion
{
    public static $mongoClient;

    public static $mongoDB;

    public function __construct()
    {
        if (! isset(self::$mongoClient)) {
            self::$mongoClient = new Client(config('mongo.uri'));
        }

        if (! isset(self::$mongoDB)) {
            self::$mongoDB = self::$mongoClient->selectDatabase(config('mongo.database'));
        }
    }
}
