<?php

return [
    // Servidor de Ollama (solo el servidor lo consulta; nunca se expone en una respuesta).
    'url' => rtrim((string) env('IA_URL', 'http://localhost:11434'), '/'),
    'modelo_chat' => (string) env('IA_MODELO_CHAT', 'qwen3.5:4b'),
    // Vacío = sin embeddings (la búsqueda semántica no se usa). Ejemplo: bge-m3.
    'modelo_embeddings' => (string) env('IA_MODELO_EMBEDDINGS', ''),
    'timeout' => (int) env('IA_TIMEOUT', 60),

    // POST /api/v1/asistente (apagado responde 404 y el cliente usa Ollama directo como hasta ahora).
    'asistente' => (bool) env('ASISTENTE_SERVIDOR', false),
    // Completa la búsqueda léxica con resultados por significado (necesita `busqueda:vectorizar`).
    'semantica' => (bool) env('BUSQUEDA_SEMANTICA', false),
    // Similitud mínima (coseno, 0 a 1) para aceptar un resultado por significado. Se ajusta midiendo con scripts/bench_semantica_real.php.
    'semantica_umbral' => (float) env('IA_SEMANTICA_UMBRAL', 0.5),
];
