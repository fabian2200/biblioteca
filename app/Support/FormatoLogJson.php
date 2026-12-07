<?php

namespace App\Support;

use Monolog\Formatter\NormalizerFormatter;
use Monolog\LogRecord;

/** Formateador de Monolog: una línea JSON con fecha, nivel, mensaje y contexto. */
class FormatoLogJson extends NormalizerFormatter
{
    public function format(LogRecord $record): string
    {
        return json_encode([
            'fecha' => $record->datetime->format('c'),
            'nivel' => $record->level->getName(),
            'mensaje' => $record->message,
            'contexto' => $this->normalize($record->context),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR)."\n";
    }
}
