<?php

namespace App\Services\Sql;

use RuntimeException;

/**
 * Tokenizador SQL ligero (dialecto MySQL).
 *
 * Tipos de token:
 *  word     palabra sin comillas (palabra clave, función o identificador)
 *  qident   identificador entre `backticks`
 *  string   literal 'texto' o "texto"
 *  number   literal numérico
 *  op       operador
 *  punct    ( ) , . ;
 *  comment  comentario (guion doble, almohadilla o bloque)
 *  var      variable de usuario/sistema (@x, @@x)
 */
class SqlTokenizer
{
    /** @return array<int, array{type:string, value:string, pos:int}> */
    public function tokenize(string $sql): array
    {
        $tokens = [];
        $len = strlen($sql);
        $i = 0;

        while ($i < $len) {
            $c = $sql[$i];

            if (ctype_space($c)) {
                $i++;
                continue;
            }

            // Comentarios
            if ($c === '-' && ($sql[$i + 1] ?? '') === '-' && (($sql[$i + 2] ?? ' ') === ' ' || ($sql[$i + 2] ?? '') === "\t" || ($sql[$i + 2] ?? '') === "\n" || ($sql[$i + 2] ?? '') === "\r" || $i + 2 >= $len)) {
                $end = strpos($sql, "\n", $i);
                $end = $end === false ? $len : $end;
                $tokens[] = ['type' => 'comment', 'value' => substr($sql, $i, $end - $i), 'pos' => $i];
                $i = $end;
                continue;
            }
            if ($c === '#') {
                $end = strpos($sql, "\n", $i);
                $end = $end === false ? $len : $end;
                $tokens[] = ['type' => 'comment', 'value' => substr($sql, $i, $end - $i), 'pos' => $i];
                $i = $end;
                continue;
            }
            if ($c === '/' && ($sql[$i + 1] ?? '') === '*') {
                $end = strpos($sql, '*/', $i + 2);
                if ($end === false) {
                    throw new RuntimeException('Comentario de bloque sin cerrar.');
                }
                $tokens[] = ['type' => 'comment', 'value' => substr($sql, $i, $end + 2 - $i), 'pos' => $i];
                $i = $end + 2;
                continue;
            }

            // Cadenas
            if ($c === "'" || $c === '"') {
                $start = $i;
                $quote = $c;
                $i++;
                $closed = false;
                while ($i < $len) {
                    if ($sql[$i] === '\\') {
                        $i += 2;
                        continue;
                    }
                    if ($sql[$i] === $quote) {
                        if (($sql[$i + 1] ?? '') === $quote) {
                            $i += 2;
                            continue;
                        }
                        $closed = true;
                        $i++;
                        break;
                    }
                    $i++;
                }
                if (! $closed) {
                    throw new RuntimeException('Cadena de texto sin cerrar.');
                }
                $tokens[] = ['type' => 'string', 'value' => substr($sql, $start, $i - $start), 'pos' => $start];
                continue;
            }

            // Identificadores con backticks
            if ($c === '`') {
                $start = $i;
                $i++;
                $name = '';
                $closed = false;
                while ($i < $len) {
                    if ($sql[$i] === '`') {
                        if (($sql[$i + 1] ?? '') === '`') {
                            $name .= '`';
                            $i += 2;
                            continue;
                        }
                        $closed = true;
                        $i++;
                        break;
                    }
                    $name .= $sql[$i];
                    $i++;
                }
                if (! $closed) {
                    throw new RuntimeException('Identificador con comillas invertidas sin cerrar.');
                }
                $tokens[] = ['type' => 'qident', 'value' => $name, 'pos' => $start];
                continue;
            }

            // Variables
            if ($c === '@') {
                $start = $i;
                $i++;
                if (($sql[$i] ?? '') === '@') {
                    $i++;
                }
                while ($i < $len && (ctype_alnum($sql[$i]) || $sql[$i] === '_' || $sql[$i] === '.' || $sql[$i] === '$')) {
                    $i++;
                }
                $tokens[] = ['type' => 'var', 'value' => substr($sql, $start, $i - $start), 'pos' => $start];
                continue;
            }

            // Números
            if (ctype_digit($c) || ($c === '.' && ctype_digit($sql[$i + 1] ?? ''))) {
                $start = $i;
                if ($c === '0' && in_array($sql[$i + 1] ?? '', ['x', 'X'], true)) {
                    $i += 2;
                    while ($i < $len && ctype_xdigit($sql[$i])) {
                        $i++;
                    }
                } else {
                    while ($i < $len && ctype_digit($sql[$i])) {
                        $i++;
                    }
                    if (($sql[$i] ?? '') === '.' && ctype_digit($sql[$i + 1] ?? '')) {
                        $i++;
                        while ($i < $len && ctype_digit($sql[$i])) {
                            $i++;
                        }
                    } elseif (($sql[$i] ?? '') === '.' && ! (ctype_alpha($sql[$i + 1] ?? '') || ($sql[$i + 1] ?? '') === '_')) {
                        $i++; // "10." literal
                    }
                    if (in_array($sql[$i] ?? '', ['e', 'E'], true) && (ctype_digit($sql[$i + 1] ?? '') || (in_array($sql[$i + 1] ?? '', ['+', '-'], true) && ctype_digit($sql[$i + 2] ?? '')))) {
                        $i += 2;
                        while ($i < $len && ctype_digit($sql[$i])) {
                            $i++;
                        }
                    }
                }
                // Identificadores que empiezan con dígito (p. ej. 3d_models) no se soportan: se emite número.
                $tokens[] = ['type' => 'number', 'value' => substr($sql, $start, $i - $start), 'pos' => $start];
                continue;
            }

            // Palabras
            if (ctype_alpha($c) || $c === '_' || ord($c) > 127) {
                $start = $i;
                while ($i < $len && (ctype_alnum($sql[$i]) || $sql[$i] === '_' || $sql[$i] === '$' || ord($sql[$i]) > 127)) {
                    $i++;
                }
                $tokens[] = ['type' => 'word', 'value' => substr($sql, $start, $i - $start), 'pos' => $start];
                continue;
            }

            // Puntuación
            if (in_array($c, ['(', ')', ',', '.', ';'], true)) {
                $tokens[] = ['type' => 'punct', 'value' => $c, 'pos' => $i];
                $i++;
                continue;
            }

            // Operadores
            $three = substr($sql, $i, 3);
            if (in_array($three, ['<=>', '->>'], true)) {
                $tokens[] = ['type' => 'op', 'value' => $three, 'pos' => $i];
                $i += 3;
                continue;
            }
            $two = substr($sql, $i, 2);
            if (in_array($two, ['<=', '>=', '<>', '!=', '||', '&&', '<<', '>>', ':=', '->'], true)) {
                $tokens[] = ['type' => 'op', 'value' => $two, 'pos' => $i];
                $i += 2;
                continue;
            }
            if (strpos('+-*/%=<>!&|^~?:', $c) !== false) {
                $tokens[] = ['type' => 'op', 'value' => $c, 'pos' => $i];
                $i++;
                continue;
            }

            throw new RuntimeException("Carácter no permitido en la posición {$i}: '{$c}'.");
        }

        return $tokens;
    }
}
