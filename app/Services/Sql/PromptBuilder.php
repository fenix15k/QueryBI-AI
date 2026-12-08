<?php

namespace App\Services\Sql;

use InvalidArgumentException;

/**
 * Construye el prompt según el ENFOQUE experimental:
 *
 *   baseline        solo la pregunta (línea base)
 *   schema_basic    + nombres de tablas y columnas
 *   schema_full     + tipos, claves, relaciones, descripciones y reglas de negocio
 *   schema_fewshot  + ejemplos pregunta→SQL
 *
 * Es independiente del framework para poder probarse de forma aislada.
 */
class PromptBuilder
{
    public const APPROACHES = ['baseline', 'schema_basic', 'schema_full', 'schema_fewshot'];

    /**
     * @param  array{tables:array<int,array<string,mixed>>, relations:array<int,array<string,string>>}  $schema
     * @param  array<int,array{question:string,sql:string}>  $examples
     * @param  array{question:string,sql:?string}|null  $previous  consulta anterior (para preguntas de seguimiento)
     * @return array{system:string, user:string}
     */
    public function build(
        string $approach,
        string $question,
        array $schema = ['tables' => [], 'relations' => []],
        ?string $contextNotes = null,
        array $examples = [],
        ?array $previous = null,
        string $dialect = 'MySQL 8',
    ): array {
        if (! in_array($approach, self::APPROACHES, true)) {
            throw new InvalidArgumentException("Enfoque desconocido: {$approach}");
        }

        $system = $this->systemPrompt($dialect);
        $parts = [];

        if ($approach === 'schema_basic') {
            $parts[] = $this->basicSchema($schema);
        } elseif ($approach === 'schema_full' || $approach === 'schema_fewshot') {
            $parts[] = $this->fullSchema($schema);
            if ($contextNotes !== null && trim($contextNotes) !== '') {
                $parts[] = "## Contexto de negocio\n".trim($contextNotes);
            }
        }

        if ($approach === 'schema_fewshot' && ! empty($examples)) {
            $ex = [];
            foreach ($examples as $e) {
                $ex[] = "Pregunta: {$e['question']}\nRespuesta: ".json_encode(
                    ['sql' => $e['sql'], 'explanation' => 'Ejemplo.', 'chart' => 'table'],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
            }
            $parts[] = "## Ejemplos\n".implode("\n\n", $ex);
        }

        if ($previous !== null && ! empty($previous['sql'])) {
            $parts[] = "## Consulta anterior (el usuario hace una pregunta de seguimiento)\nPregunta anterior: {$previous['question']}\nSQL anterior: {$previous['sql']}";
        }

        $parts[] = "## Pregunta del usuario\n".trim($question);

        return ['system' => $system, 'user' => implode("\n\n", $parts)];
    }

    private function systemPrompt(string $dialect): string
    {
        return <<<TXT
Eres un asistente experto en análisis de datos que traduce preguntas en lenguaje natural a UNA consulta SQL de solo lectura para {$dialect}.

Reglas obligatorias:
- Responde ÚNICAMENTE con un objeto JSON válido, sin texto adicional ni bloques de código, con estas claves:
  "sql": la consulta SQL (una sola sentencia SELECT, o WITH ... SELECT),
  "explanation": una o dos frases en español que expliquen qué calcula la consulta,
  "chart": el tipo de visualización más adecuado: "table", "bar", "line", "pie" o "kpi" (kpi = un único valor).
- Nunca uses INSERT, UPDATE, DELETE, DDL, comentarios SQL ni varias sentencias.
- No antepongas el nombre de la base de datos a las tablas.
- Pon alias claros en español a las columnas calculadas (por ejemplo total_vendido).
- Usa solo las tablas y columnas del esquema cuando se proporcione.
- Si la pregunta no puede responderse con los datos disponibles, devuelve "sql": "" y explica el motivo en "explanation".
TXT;
    }

    private function basicSchema(array $schema): string
    {
        $lines = ['## Esquema de la base de datos'];
        foreach ($schema['tables'] as $t) {
            $cols = implode(', ', array_map(fn ($c) => $c['name'], $t['columns']));
            $lines[] = "{$t['name']}({$cols})";
        }

        return implode("\n", $lines);
    }

    private function fullSchema(array $schema): string
    {
        $lines = ['## Esquema de la base de datos'];
        foreach ($schema['tables'] as $t) {
            $lines[] = '';
            $lines[] = "Tabla {$t['name']}".(! empty($t['description']) ? " — {$t['description']}" : '');
            foreach ($t['columns'] as $c) {
                $flags = [];
                if (! empty($c['primary'])) {
                    $flags[] = 'PK';
                }
                $line = "  - {$c['name']} {$c['type']}".($flags ? ' ['.implode(', ', $flags).']' : '');
                if (! empty($c['description'])) {
                    $line .= " — {$c['description']}";
                }
                $lines[] = $line;
            }
        }
        if (! empty($schema['relations'])) {
            $lines[] = '';
            $lines[] = 'Relaciones (claves foráneas):';
            foreach ($schema['relations'] as $r) {
                $lines[] = "  - {$r['from_table']}.{$r['from_column']} → {$r['to_table']}.{$r['to_column']}";
            }
        }

        return implode("\n", $lines);
    }
}
