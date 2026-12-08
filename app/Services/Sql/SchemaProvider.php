<?php

namespace App\Services\Sql;

use App\Models\DataSource;

/** Entrega el esquema HABILITADO de una fuente (lo que la IA puede ver y el validador permite). */
class SchemaProvider
{
    /**
     * @return array{tables:array<int,array<string,mixed>>, relations:array<int,array<string,string>>}
     */
    public function forSource(DataSource $source): array
    {
        $tables = $source->tables()
            ->where('is_enabled', true)
            ->with(['columns' => fn ($q) => $q->where('is_enabled', true)->orderBy('position')])
            ->get();

        $out = ['tables' => [], 'relations' => []];
        $enabledCols = [];
        foreach ($tables as $t) {
            $cols = [];
            foreach ($t->columns as $c) {
                $enabledCols[$c->id] = ['table' => $t->name, 'column' => $c->name];
                $cols[] = [
                    'name' => $c->name, 'type' => $c->data_type, 'primary' => $c->is_primary,
                    'nullable' => $c->is_nullable, 'description' => $c->description,
                ];
            }
            $out['tables'][] = ['name' => $t->name, 'description' => $t->description, 'columns' => $cols];
        }

        foreach ($source->relations()->get() as $r) {
            if (isset($enabledCols[$r->from_column_id], $enabledCols[$r->to_column_id])) {
                $out['relations'][] = [
                    'from_table' => $enabledCols[$r->from_column_id]['table'],
                    'from_column' => $enabledCols[$r->from_column_id]['column'],
                    'to_table' => $enabledCols[$r->to_column_id]['table'],
                    'to_column' => $enabledCols[$r->to_column_id]['column'],
                ];
            }
        }

        return $out;
    }

    /** @return array<string,array<int,string>> tabla => columnas (formato del validador) */
    public static function validatorSchema(array $schema): array
    {
        $map = [];
        foreach ($schema['tables'] as $t) {
            $map[$t['name']] = array_map(fn ($c) => $c['name'], $t['columns']);
        }

        return $map;
    }

    /** Huella del esquema usado (reproducibilidad). */
    public static function hash(array $schema): string
    {
        return sha1(json_encode($schema, JSON_UNESCAPED_UNICODE));
    }
}
