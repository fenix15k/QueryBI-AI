<?php

namespace App\Services\Sql;

use App\Models\DataSource;
use PDO;
use Throwable;

/**
 * Ejecuta SQL ya validado sobre la fuente de datos.
 * Defensa en profundidad: además del validador, la sesión se fija en SOLO LECTURA,
 * con tiempo máximo de ejecución y máximo de filas leídas.
 */
class QueryExecutor
{
    public function run(DataSource $source, string $sql, ?int $maxRows = null): ExecutionResult
    {
        $maxRows ??= (int) config('querybi.sql.max_rows');
        $timeout = (int) config('querybi.sql.timeout_seconds');
        $start = microtime(true);

        try {
            $pdo = $source->connection()->getPdo();
            $this->prepareSession($pdo, $timeout);

            $stmt = $pdo->query($sql);
            $columns = [];
            for ($i = 0; $i < $stmt->columnCount(); $i++) {
                $meta = $stmt->getColumnMeta($i);
                $columns[] = $meta['name'] ?? 'col'.($i + 1);
            }

            $rows = [];
            $truncated = false;
            while (($row = $stmt->fetch(PDO::FETCH_NUM)) !== false) {
                if (count($rows) >= $maxRows) {
                    $truncated = true;
                    break;
                }
                $rows[] = array_map([$this, 'clean'], $row);
            }
            $stmt->closeCursor();
        } catch (Throwable $e) {
            throw new ExecutionException($this->friendly($e), (int) round((microtime(true) - $start) * 1000));
        }

        return new ExecutionResult($columns, $rows, $truncated, (int) round((microtime(true) - $start) * 1000));
    }

    private function prepareSession(PDO $pdo, int $timeoutSeconds): void
    {
        foreach ([
            'SET SESSION TRANSACTION READ ONLY',
            'SET SESSION max_execution_time = '.($timeoutSeconds * 1000), // MySQL
            'SET SESSION max_statement_time = '.$timeoutSeconds,          // MariaDB
        ] as $statement) {
            try {
                $pdo->exec($statement);
            } catch (Throwable) {
                // variable no soportada por este servidor: se ignora
            }
        }
    }

    private function clean(mixed $v): mixed
    {
        if (is_string($v)) {
            if (! mb_check_encoding($v, 'UTF-8')) {
                return '[datos binarios]';
            }

            return mb_strlen($v) > 2000 ? mb_substr($v, 0, 2000).'…' : $v;
        }

        return $v;
    }

    private function friendly(Throwable $e): string
    {
        $msg = $e->getMessage();
        // Quitar prefijo "SQLSTATE[...]: ..." y datos de conexión
        if (preg_match('/SQLSTATE\[[^\]]+\]:[^:]*:\s*(.*)$/s', $msg, $m)) {
            $msg = $m[1];
        }
        $msg = preg_replace('/\(Connection: .*$/s', '', $msg);
        $msg = preg_replace('/\(SQL: .*$/s', '', $msg);

        return mb_substr(trim($msg), 0, 400);
    }
}
