<?php

namespace App\Support\Corrector;

use PDO;

/**
 * Índice de palabras del corrector, en un archivo SQLite (solo se lee al corregir) (técnica SymSpell:
 * para cada palabra se guardan los «borrados» de hasta 2 letras de su prefijo de 7, de modo que buscar
 * candidatos es consultar por igualdad y no recorrer 100 000 palabras).
 *
 * Las palabras se guardan normalizadas (minúsculas, sin tildes salvo la ñ) y con su forma más frecuente:
 * «celula» y «célula» son la misma palabra, así que una tilde omitida no cuenta como error.
 */
class IndiceCorrector
{
    public const LARGO_MINIMO = 4;

    private const PREFIJO = 7;

    private ?PDO $pdo = null;

    public function __construct(private ?string $ruta = null) {}

    public function ruta(): string
    {
        return $this->ruta ?? (string) config('busqueda.corrector_indice');
    }

    public function existe(): bool
    {
        return is_file($this->ruta());
    }

    public static function normalizar(string $palabra): string
    {
        return strtr(mb_strtolower($palabra), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
    }

    /**
     * Palabra con hasta $max letras borradas (incluida ella misma), sobre su prefijo de 7.
     *
     * @return array<int, string>
     */
    public static function borrados(string $norm, int $max = 2): array
    {
        $letras = mb_str_split(mb_substr($norm, 0, self::PREFIJO));
        $nivel = [implode('', $letras) => true];
        $todos = $nivel;

        for ($d = 1; $d <= $max; $d++) {
            $siguiente = [];
            foreach (array_keys($nivel) as $palabra) {
                $partes = mb_str_split((string) $palabra);
                for ($i = 0, $n = count($partes); $i < $n; $i++) {
                    $hijo = implode('', array_slice($partes, 0, $i)).implode('', array_slice($partes, $i + 1));
                    $siguiente[$hijo] = true;
                }
            }
            $todos += $siguiente;
            $nivel = $siguiente;
        }

        return array_map('strval', array_keys($todos));
    }

    /**
     * Escribe el índice completo (archivo temporal y renombrado: nunca queda a medias).
     *
     * @param  iterable<string, int>  $frecuencias  forma de la palabra => veces que aparece
     * @return int palabras indexadas
     */
    public function construir(iterable $frecuencias): int
    {
        $grupos = [];
        foreach ($frecuencias as $forma => $frecuencia) {
            $forma = mb_strtolower((string) $forma);
            if (mb_strlen($forma) < self::LARGO_MINIMO) {
                continue;
            }
            $norm = self::normalizar($forma);
            $g = $grupos[$norm] ?? ['frecuencia' => 0, 'mejor' => 0, 'forma' => $forma];
            $g['frecuencia'] += $frecuencia;
            if ($frecuencia >= $g['mejor']) {
                $g['mejor'] = $frecuencia;
                $g['forma'] = $forma;
            }
            $grupos[$norm] = $g;
        }

        $this->pdo = null;
        $destino = $this->ruta();
        if (! is_dir(dirname($destino))) {
            mkdir(dirname($destino), 0775, true);
        }
        $temporal = $destino.'.tmp';
        @unlink($temporal);

        $pdo = new PDO('sqlite:'.$temporal, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('PRAGMA journal_mode=OFF; PRAGMA synchronous=OFF');
        $pdo->exec('CREATE TABLE palabras(id INTEGER PRIMARY KEY, norm TEXT NOT NULL UNIQUE, forma TEXT NOT NULL, frecuencia INTEGER NOT NULL, largo INTEGER NOT NULL)');
        $pdo->exec('CREATE TABLE borrados(h INTEGER NOT NULL, id INTEGER NOT NULL, PRIMARY KEY(h, id)) WITHOUT ROWID');

        $pdo->beginTransaction();
        $palabra = $pdo->prepare('INSERT INTO palabras(id, norm, forma, frecuencia, largo) VALUES(?, ?, ?, ?, ?)');
        $borrado = $pdo->prepare('INSERT OR IGNORE INTO borrados(h, id) VALUES(?, ?)');
        $id = 0;
        foreach ($grupos as $norm => $g) {
            $id++;
            $palabra->execute([$id, (string) $norm, $g['forma'], $g['frecuencia'], mb_strlen((string) $norm)]);
            foreach (self::borrados((string) $norm) as $b) {
                $borrado->execute([crc32($b), $id]);
            }
        }
        $pdo->commit();
        // En Windows el archivo sigue bloqueado mientras vivan la conexión y sus sentencias.
        $palabra = $borrado = $pdo = null;

        if (! rename($temporal, $destino)) {
            throw new \RuntimeException('No se pudo escribir el índice del corrector en '.$destino);
        }

        return $id;
    }

    /** ¿Está la palabra (ya normalizada) en el índice? */
    public function conoce(string $norm): bool
    {
        $r = $this->conexion()->prepare('SELECT 1 FROM palabras WHERE norm = ?');
        $r->execute([$norm]);

        return $r->fetchColumn() !== false;
    }

    /**
     * Palabras cuyo borrado coincide con alguno de la consulta (todavía sin medir la distancia real).
     *
     * @return array<int, array{norm: string, forma: string, frecuencia: int}>
     */
    public function candidatos(string $norm): array
    {
        $largo = mb_strlen($norm);
        $hashes = array_map('crc32', self::borrados($norm));
        $marcas = implode(',', array_fill(0, count($hashes), '?'));

        $r = $this->conexion()->prepare(
            "SELECT DISTINCT p.norm, p.forma, p.frecuencia FROM borrados b JOIN palabras p ON p.id = b.id WHERE b.h IN ({$marcas}) AND p.largo BETWEEN ? AND ?"
        );
        $r->execute([...$hashes, $largo - 2, $largo + 2]);

        return array_map(
            fn (array $f) => ['norm' => (string) $f['norm'], 'forma' => (string) $f['forma'], 'frecuencia' => (int) $f['frecuencia']],
            $r->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    private function conexion(): PDO
    {
        return $this->pdo ??= new PDO('sqlite:'.$this->ruta(), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }
}
