<?php

namespace App\Services\Sql;

use RuntimeException;

/**
 * Valida una consulta SQL generada por IA ANTES de ejecutarla.
 *
 * Garantías:
 *  1. Una única sentencia, que empieza por SELECT o WITH (solo lectura).
 *  2. Sin comentarios, variables, ni palabras reservadas peligrosas (INSERT, DROP, INTO OUTFILE...).
 *  3. Sin funciones peligrosas (SLEEP, LOAD_FILE, BENCHMARK...).
 *  4. Solo tablas habilitadas en el esquema (o CTEs definidos en la propia consulta).
 *  5. Solo columnas existentes en las tablas referenciadas.
 *  6. Se añade LIMIT cuando la consulta no lo trae.
 *
 * Es independiente del framework: recibe el esquema como arreglo
 *   ['tabla' => ['col1', 'col2', ...], ...]
 */
class SqlValidator
{
    private const FORBIDDEN_WORDS = [
        'INSERT', 'UPDATE', 'DELETE', 'DROP', 'ALTER', 'CREATE', 'TRUNCATE', 'REPLACE', 'RENAME',
        'GRANT', 'REVOKE', 'CALL', 'EXEC', 'EXECUTE', 'PREPARE', 'DEALLOCATE', 'SET', 'USE', 'SHOW',
        'DESCRIBE', 'EXPLAIN', 'HANDLER', 'LOAD', 'LOCK', 'UNLOCK', 'INTO', 'OUTFILE', 'DUMPFILE',
        'PROCEDURE', 'DO', 'KILL', 'FLUSH', 'RESET', 'OPTIMIZE', 'REPAIR', 'SHUTDOWN', 'INSTALL',
        'UNINSTALL', 'CURRENT_USER', 'SESSION_USER', 'SYSTEM_USER',
    ];

    private const DANGEROUS_FUNCTIONS = [
        'SLEEP', 'BENCHMARK', 'LOAD_FILE', 'GET_LOCK', 'RELEASE_LOCK', 'RELEASE_ALL_LOCKS', 'IS_FREE_LOCK',
        'IS_USED_LOCK', 'MASTER_POS_WAIT', 'DATABASE', 'SCHEMA', 'USER', 'VERSION', 'CONNECTION_ID',
        'LAST_INSERT_ID', 'FOUND_ROWS', 'ROW_COUNT', 'UPDATEXML', 'EXTRACTVALUE', 'SYSTEM_USER',
        'SESSION_USER', 'CURRENT_USER', 'UUID_SHORT',
    ];

    private const KEYWORDS = [
        'SELECT', 'FROM', 'WHERE', 'GROUP', 'BY', 'HAVING', 'ORDER', 'LIMIT', 'OFFSET', 'JOIN', 'INNER', 'LEFT',
        'RIGHT', 'FULL', 'OUTER', 'CROSS', 'NATURAL', 'STRAIGHT_JOIN', 'ON', 'USING', 'AS', 'AND', 'OR', 'NOT', 'XOR',
        'IN', 'IS', 'NULL', 'LIKE', 'RLIKE', 'REGEXP', 'BETWEEN', 'EXISTS', 'ANY', 'ALL', 'SOME', 'DISTINCT',
        'DISTINCTROW', 'ASC', 'DESC', 'CASE', 'WHEN', 'THEN', 'ELSE', 'END', 'UNION', 'INTERSECT', 'EXCEPT', 'WITH',
        'RECURSIVE', 'OVER', 'PARTITION', 'ROWS', 'RANGE', 'UNBOUNDED', 'PRECEDING', 'FOLLOWING', 'CURRENT', 'ROW',
        'WINDOW', 'TRUE', 'FALSE', 'UNKNOWN', 'INTERVAL', 'YEAR', 'MONTH', 'DAY', 'HOUR', 'MINUTE', 'SECOND', 'WEEK',
        'QUARTER', 'MICROSECOND', 'DATE', 'DATETIME', 'TIME', 'TIMESTAMP', 'CHAR', 'VARCHAR', 'SIGNED', 'UNSIGNED',
        'DECIMAL', 'INTEGER', 'INT', 'BIGINT', 'DOUBLE', 'FLOAT', 'BINARY', 'JSON', 'NUMERIC', 'CURRENT_DATE',
        'CURRENT_TIME', 'CURRENT_TIMESTAMP', 'LOCALTIME', 'LOCALTIMESTAMP', 'DIV', 'MOD', 'SEPARATOR', 'ESCAPE',
        'ROLLUP', 'COLLATE', 'BOTH', 'LEADING', 'TRAILING', 'SQL_CALC_FOUND_ROWS', 'SQL_NO_CACHE', 'HIGH_PRIORITY',
        'YEAR_MONTH', 'DAY_HOUR', 'DAY_MINUTE', 'DAY_SECOND', 'MATCH', 'AGAINST', 'BOOLEAN', 'MODE', 'LATERAL',
        'FIRST', 'LAST', 'OTHERS', 'TIES', 'GROUPS', 'EXCLUDE', 'NO', 'CAST', 'CONVERT',
    ];

    /** Palabras que NO pueden ser alias de tabla (terminan la referencia a tabla). */
    private const NOT_TABLE_ALIAS = [
        'WHERE', 'JOIN', 'INNER', 'LEFT', 'RIGHT', 'CROSS', 'NATURAL', 'FULL', 'OUTER', 'ON', 'USING', 'GROUP',
        'ORDER', 'LIMIT', 'HAVING', 'UNION', 'INTERSECT', 'EXCEPT', 'STRAIGHT_JOIN', 'WINDOW', 'FOR', 'PARTITION',
        'SET', 'OFFSET',
    ];

    private const VALUE_END_WORDS = ['END', 'NULL', 'TRUE', 'FALSE'];

    private SqlTokenizer $tokenizer;

    public function __construct(
        ?SqlTokenizer $tokenizer = null,
        private int $maxLength = 4000,
        private int $maxRows = 1000,
    ) {
        $this->tokenizer = $tokenizer ?? new SqlTokenizer();
    }

    /**
     * @param  array<string, array<int, string>>  $schema  tabla => [columnas]
     */
    public function validate(string $sql, array $schema): ValidationResult
    {
        $result = new ValidationResult();

        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $sql)) {
            return $result->fail('single', 'La consulta contiene caracteres de control no permitidos.');
        }
        $sql = trim($sql);

        if ($sql === '') {
            return $result->fail('single', 'La consulta SQL está vacía.');
        }
        if (strlen($sql) > $this->maxLength) {
            return $result->fail('single', "La consulta supera el máximo de {$this->maxLength} caracteres.");
        }

        try {
            $t = $this->tokenizer->tokenize($sql);
        } catch (RuntimeException $e) {
            return $result->fail('single', 'No se pudo analizar la consulta: '.$e->getMessage());
        }

        // Normalizar mapa de esquema (minúsculas)
        $schemaLower = [];
        foreach ($schema as $table => $cols) {
            $schemaLower[strtolower($table)] = [
                'name' => $table,
                'cols' => array_fill_keys(array_map('strtolower', $cols), true),
            ];
        }

        // 1) Comentarios y variables
        foreach ($t as $tok) {
            if ($tok['type'] === 'comment') {
                $result->fail('comments', 'No se permiten comentarios SQL.');
                break;
            }
        }
        foreach ($t as $tok) {
            if ($tok['type'] === 'var') {
                $result->fail('forbidden', 'No se permiten variables de usuario o de sistema ('.$tok['value'].').');
                break;
            }
        }

        // 2) Sentencia única: quitar ';' final
        while (! empty($t) && $this->isP(end($t), ';')) {
            array_pop($t);
        }
        foreach ($t as $tok) {
            if ($this->isP($tok, ';')) {
                $result->fail('single', 'Solo se permite una sentencia SQL (se detectó ";" intermedio).');
                break;
            }
        }
        if (empty($t)) {
            return $result->fail('single', 'La consulta SQL está vacía.');
        }

        // 3) Solo lectura
        $first = $t[0];
        if (! ($first['type'] === 'word' && in_array(strtoupper($first['value']), ['SELECT', 'WITH'], true))) {
            $result->fail('readonly', 'Solo se permiten consultas que empiecen con SELECT o WITH.');
        }

        // 4) Palabras prohibidas y funciones peligrosas
        $n = count($t);
        for ($i = 0; $i < $n; $i++) {
            if ($t[$i]['type'] !== 'word') {
                continue;
            }
            $up = strtoupper($t[$i]['value']);
            $nextIsParen = isset($t[$i + 1]) && $this->isP($t[$i + 1], '(');
            if (in_array($up, self::FORBIDDEN_WORDS, true)) {
                if ($up === 'REPLACE' && $nextIsParen) {
                    continue; // REPLACE() es una función de texto válida
                }
                $result->fail('forbidden', "Palabra reservada no permitida: {$up}.");
            }
            if ($nextIsParen && in_array($up, self::DANGEROUS_FUNCTIONS, true)) {
                $result->fail('functions', "Función no permitida: {$up}().");
            }
        }

        // Si ya falló lo estructural, no seguimos con el análisis semántico
        if (! $result->checks['single'] || ! $result->checks['readonly'] || ! $result->checks['forbidden'] || ! $result->checks['comments']) {
            return $result;
        }

        // 5) Análisis de tablas y columnas
        $this->analyze($t, $schemaLower, $result);

        // 6) LIMIT
        $normalized = rtrim($sql);
        $normalized = rtrim($normalized, "; \t\n\r");
        $depth = 0;
        $hasLimit = false;
        $limitValue = null;
        foreach ($t as $idx => $tok) {
            if ($this->isP($tok, '(')) {
                $depth++;
            } elseif ($this->isP($tok, ')')) {
                $depth--;
            } elseif ($depth === 0 && $this->isWord($tok, 'LIMIT')) {
                $hasLimit = true;
                $nxt = $t[$idx + 1] ?? null;
                $nxt2 = $t[$idx + 2] ?? null;
                if ($nxt && $nxt['type'] === 'number') {
                    $limitValue = (int) $nxt['value'];
                    if ($nxt2 && $this->isP($nxt2, ',') && isset($t[$idx + 3]) && $t[$idx + 3]['type'] === 'number') {
                        $limitValue = (int) $t[$idx + 3]['value'];
                    }
                }
            }
        }
        if (! $hasLimit) {
            $normalized .= ' LIMIT '.$this->maxRows;
            $result->limitApplied = true;
            $result->warnings[] = "Se añadió LIMIT {$this->maxRows} automáticamente.";
        } elseif ($limitValue !== null && $limitValue > $this->maxRows) {
            $result->warnings[] = "El LIMIT solicitado ({$limitValue}) supera el máximo; solo se leerán {$this->maxRows} filas.";
        }

        $result->sql = $normalized;

        return $result;
    }

    /** @param array<int, array{type:string,value:string,pos:int}> $t */
    private function analyze(array $t, array $schemaLower, ValidationResult $result): void
    {
        $n = count($t);
        $consumed = array_fill(0, $n, false);

        // --- Prepaso: nombres de CTE (ident AS ( SELECT|WITH ... ) ---
        $cteNames = [];
        for ($i = 1; $i < $n - 2; $i++) {
            if ($this->isWord($t[$i], 'AS') && $this->isP($t[$i + 1], '(')
                && ($this->isWord($t[$i + 2], 'SELECT') || $this->isWord($t[$i + 2], 'WITH'))) {
                $j = $i - 1;
                if ($j >= 0 && $this->isP($t[$j], ')')) {
                    $depth = 0;
                    $k = $j;
                    while ($k >= 0) {
                        if ($this->isP($t[$k], ')')) {
                            $depth++;
                        } elseif ($this->isP($t[$k], '(')) {
                            $depth--;
                            if ($depth === 0) {
                                break;
                            }
                        }
                        $k--;
                    }
                    for ($m = max($k, 0); $m <= $j; $m++) {
                        $consumed[$m] = true;
                    }
                    $j = $k - 1;
                }
                if ($j >= 0 && in_array($t[$j]['type'], ['word', 'qident'], true)) {
                    $cteNames[strtolower($t[$j]['value'])] = true;
                    $consumed[$j] = true;
                }
            }
        }

        $rootSet = new TableSet();
        $root = new SqlScope(null, $rootSet);
        $cur = $root;
        $stack = [];
        $pending = [];
        $aliases = [];
        $tablesUsed = [];

        for ($i = 0; $i < $n; $i++) {
            if ($consumed[$i]) {
                continue;
            }
            $tok = $t[$i];
            $type = $tok['type'];
            $val = $tok['value'];
            $next = $t[$i + 1] ?? null;
            $prev = $i > 0 ? $t[$i - 1] : null;

            if ($type === 'punct') {
                if ($val === '(') {
                    if ($next && ($this->isWord($next, 'SELECT') || $this->isWord($next, 'WITH'))) {
                        $stack[] = ['kind' => 'scope', 'parent' => $cur, 'openedExpect' => $cur->expectTable];
                        $cur = new SqlScope($cur, new TableSet());
                    } else {
                        $cur->plainDepth++;
                        $stack[] = ['kind' => 'plain'];
                    }
                } elseif ($val === ')') {
                    $top = array_pop($stack);
                    if ($top === null) {
                        $result->fail('single', 'Paréntesis de cierre sin apertura.');
                        continue;
                    }
                    if ($top['kind'] === 'plain') {
                        $cur->plainDepth--;
                    } else {
                        $cur = $top['parent'];
                        if ($top['openedExpect']) {
                            $j = $i + 1;
                            if (isset($t[$j]) && $this->isWord($t[$j], 'AS')) {
                                $j++;
                            }
                            if (isset($t[$j]) && in_array($t[$j]['type'], ['word', 'qident'], true) && ! $consumed[$j]
                                && ! ($t[$j]['type'] === 'word' && in_array(strtoupper($t[$j]['value']), self::NOT_TABLE_ALIAS, true))) {
                                $cur->set->items[strtolower($t[$j]['value'])] = ['type' => 'derived'];
                                $consumed[$j] = true;
                            }
                            $cur->expectTable = false;
                        }
                    }
                } elseif ($val === ',') {
                    if ($cur->fromActive && $cur->plainDepth === 0) {
                        $cur->expectTable = true;
                    }
                }
                continue;
            }

            if ($type !== 'word' && $type !== 'qident') {
                continue;
            }

            $up = $type === 'word' ? strtoupper($val) : null;

            // Cláusulas que controlan el estado FROM
            if ($type === 'word') {
                if ($up === 'FROM' && $cur->plainDepth === 0) {
                    $cur->fromActive = true;
                    $cur->expectTable = true;
                    continue;
                }
                if ($up === 'JOIN') {
                    $cur->fromActive = true;
                    $cur->expectTable = true;
                    continue;
                }
                if (in_array($up, ['WHERE', 'GROUP', 'HAVING', 'ORDER', 'LIMIT', 'WINDOW'], true) && $cur->plainDepth === 0) {
                    $cur->fromActive = false;
                    $cur->expectTable = false;
                    continue;
                }
                if (in_array($up, ['UNION', 'INTERSECT', 'EXCEPT'], true) && $cur->plainDepth === 0) {
                    $cur->fromActive = false;
                    $cur->expectTable = false;
                    $cur->set = new TableSet();
                    continue;
                }
                if (in_array($up, ['ON', 'USING'], true) && $cur->plainDepth === 0) {
                    $cur->expectTable = false;
                    continue;
                }
            }

            // Referencia a tabla
            if ($cur->expectTable && ! ($next && $this->isP($next, '(') && $type === 'word')) {
                if ($type === 'word' && in_array($up, self::KEYWORDS, true) && ! isset($schemaLower[strtolower($val)]) && ! isset($cteNames[strtolower($val)])) {
                    continue; // p. ej. LATERAL
                }
                $lname = strtolower($val);
                if ($next && $this->isP($next, '.')) {
                    $result->fail('tables', "No se permiten nombres calificados con base de datos ({$val}.…). Use solo el nombre de la tabla.");
                    $consumed[$i + 1] = true;
                    if (isset($t[$i + 2])) {
                        $consumed[$i + 2] = true;
                    }
                    $cur->expectTable = false;
                    continue;
                }
                if (isset($cteNames[$lname])) {
                    $info = ['type' => 'cte'];
                } elseif (isset($schemaLower[$lname])) {
                    $info = ['type' => 'table', 'name' => $schemaLower[$lname]['name'], 'cols' => $schemaLower[$lname]['cols']];
                    $tablesUsed[$schemaLower[$lname]['name']] = true;
                } else {
                    $result->fail('tables', "Tabla no permitida o inexistente: {$val}.");
                    $info = ['type' => 'unknown'];
                }
                $aliasKey = $lname;
                $j = $i + 1;
                if (isset($t[$j]) && $this->isWord($t[$j], 'AS') && isset($t[$j + 1]) && in_array($t[$j + 1]['type'], ['word', 'qident'], true)) {
                    $j++;
                }
                if (isset($t[$j]) && in_array($t[$j]['type'], ['word', 'qident'], true) && ! $consumed[$j]
                    && ! ($t[$j]['type'] === 'word' && in_array(strtoupper($t[$j]['value']), self::NOT_TABLE_ALIAS, true))
                    && ! ($t[$j]['type'] === 'word' && $this->isWord($t[$j], 'AS'))) {
                    $aliasKey = strtolower($t[$j]['value']);
                    $consumed[$j] = true;
                }
                $cur->set->items[$aliasKey] = $info;
                $cur->expectTable = false;
                continue;
            }

            // Referencia calificada  alias.columna
            if ($next && $this->isP($next, '.')) {
                $n2 = $t[$i + 2] ?? null;
                if ($n2 && (in_array($n2['type'], ['word', 'qident'], true) || ($n2['type'] === 'op' && $n2['value'] === '*'))) {
                    if (isset($t[$i + 3]) && $this->isP($t[$i + 3], '.')) {
                        $result->fail('tables', "No se permiten nombres con tres partes ({$val}.{$n2['value']}.…).");
                    } else {
                        $pending[] = ['chain' => $cur->chain(), 'qualifier' => $val, 'name' => $n2['value']];
                    }
                    $consumed[$i + 1] = true;
                    $consumed[$i + 2] = true;
                    continue;
                }
                $result->fail('columns', "Referencia incompleta después de {$val}.");
                continue;
            }

            // Palabras: función / palabra clave / alias / columna
            if ($type === 'word') {
                if ($next && $this->isP($next, '(')) {
                    continue; // llamada a función (ya verificadas las peligrosas)
                }
                if (in_array($up, self::KEYWORDS, true)) {
                    continue;
                }
                if ($prev && $prev['type'] === 'word' && in_array(strtoupper($prev['value']), ['OVER', 'WINDOW'], true)) {
                    $aliases[strtolower($val)] = true;
                    continue;
                }
            }

            // Alias explícito (AS x) o implícito (expr x)
            if ($prev && $this->isWord($prev, 'AS')) {
                $aliases[strtolower($val)] = true;
                continue;
            }
            if ($prev && $this->endsValue($prev)) {
                $aliases[strtolower($val)] = true;
                continue;
            }

            // Columna sin calificar
            $pending[] = ['chain' => $cur->chain(), 'qualifier' => null, 'name' => $val];
        }

        if (! empty($stack)) {
            $result->fail('single', 'Paréntesis sin cerrar.');
        }

        // --- Resolución de referencias ---
        $seen = [];
        foreach ($pending as $ref) {
            $lname = strtolower($ref['name']);
            if ($ref['qualifier'] !== null) {
                $lq = strtolower($ref['qualifier']);
                $found = null;
                foreach ($ref['chain'] as $set) {
                    if (isset($set->items[$lq])) {
                        $found = $set->items[$lq];
                        break;
                    }
                }
                if ($found === null) {
                    $this->once($seen, $result, 'columns', "Alias o tabla desconocida: {$ref['qualifier']}.");
                    continue;
                }
                if ($found['type'] === 'table' && $ref['name'] !== '*' && ! isset($found['cols'][$lname])) {
                    $this->once($seen, $result, 'columns', "La columna {$ref['qualifier']}.{$ref['name']} no existe en la tabla {$found['name']}.");
                }
                continue;
            }

            if (isset($aliases[$lname])) {
                continue;
            }
            $ok = false;
            foreach ($ref['chain'] as $set) {
                foreach ($set->items as $info) {
                    if ($info['type'] !== 'table' || isset($info['cols'][$lname])) {
                        $ok = true;
                        break 2;
                    }
                }
            }
            if (! $ok) {
                $this->once($seen, $result, 'columns', "Columna desconocida: {$ref['name']}.");
            }
        }

        $result->tables = array_keys($tablesUsed);
    }

    private function once(array &$seen, ValidationResult $result, string $check, string $msg): void
    {
        if (isset($seen[$msg])) {
            return;
        }
        $seen[$msg] = true;
        $result->fail($check, $msg);
    }

    private function endsValue(array $tok): bool
    {
        return match ($tok['type']) {
            'number', 'string', 'qident' => true,
            'punct' => $tok['value'] === ')',
            'word' => ! in_array(strtoupper($tok['value']), self::KEYWORDS, true)
                || in_array(strtoupper($tok['value']), self::VALUE_END_WORDS, true),
            default => false,
        };
    }

    private function isP(array $tok, string $v): bool
    {
        return $tok['type'] === 'punct' && $tok['value'] === $v;
    }

    private function isWord(array $tok, string $v): bool
    {
        return $tok['type'] === 'word' && strcasecmp($tok['value'], $v) === 0;
    }
}
