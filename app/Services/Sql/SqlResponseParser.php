<?php

namespace App\Services\Sql;

/**
 * Extrae {sql, explanation, chart} de la respuesta del modelo.
 * Tolera respuestas con JSON puro, JSON dentro de ```json, o solo un bloque ```sql.
 * Es independiente del framework.
 */
class SqlResponseParser
{
    public const CHARTS = ['table', 'bar', 'line', 'pie', 'kpi'];

    /** @return array{sql:string, explanation:string, chart:string, parsed:bool} */
    public function parse(string $text): array
    {
        $text = trim($text);
        $data = null;

        // 1) JSON directo
        $data = $this->tryJson($text);

        // 2) JSON dentro de un bloque ```json
        if ($data === null && preg_match('/```(?:json)?\s*(\{.*?\})\s*```/is', $text, $m)) {
            $data = $this->tryJson($m[1]);
        }

        // 3) Primer objeto {...} balanceado dentro del texto
        if ($data === null) {
            $obj = $this->firstJsonObject($text);
            if ($obj !== null) {
                $data = $this->tryJson($obj);
            }
        }

        if (is_array($data) && array_key_exists('sql', $data)) {
            return [
                'sql' => $this->cleanSql((string) $data['sql']),
                'explanation' => trim((string) ($data['explanation'] ?? '')),
                'chart' => $this->chart($data['chart'] ?? null),
                'parsed' => true,
            ];
        }

        // 4) Bloque ```sql
        if (preg_match('/```(?:sql|mysql)?\s*(.*?)```/is', $text, $m)) {
            return ['sql' => $this->cleanSql($m[1]), 'explanation' => '', 'chart' => 'table', 'parsed' => true];
        }

        // 5) El texto completo parece SQL
        if (preg_match('/^\s*(SELECT|WITH)\b/i', $text)) {
            return ['sql' => $this->cleanSql($text), 'explanation' => '', 'chart' => 'table', 'parsed' => true];
        }

        return ['sql' => '', 'explanation' => $text, 'chart' => 'table', 'parsed' => false];
    }

    private function tryJson(string $s): ?array
    {
        $d = json_decode($s, true);

        return is_array($d) ? $d : null;
    }

    private function firstJsonObject(string $s): ?string
    {
        $start = strpos($s, '{');
        if ($start === false) {
            return null;
        }
        $depth = 0;
        $inStr = false;
        $esc = false;
        $len = strlen($s);
        for ($i = $start; $i < $len; $i++) {
            $c = $s[$i];
            if ($inStr) {
                if ($esc) {
                    $esc = false;
                } elseif ($c === '\\') {
                    $esc = true;
                } elseif ($c === '"') {
                    $inStr = false;
                }
                continue;
            }
            if ($c === '"') {
                $inStr = true;
            } elseif ($c === '{') {
                $depth++;
            } elseif ($c === '}') {
                $depth--;
                if ($depth === 0) {
                    return substr($s, $start, $i - $start + 1);
                }
            }
        }

        return null;
    }

    private function cleanSql(string $sql): string
    {
        $sql = trim($sql);
        $sql = preg_replace('/^```(?:sql|mysql)?\s*|\s*```$/i', '', $sql);

        return trim($sql);
    }

    private function chart(mixed $c): string
    {
        $c = is_string($c) ? strtolower(trim($c)) : 'table';

        return in_array($c, self::CHARTS, true) ? $c : 'table';
    }
}
