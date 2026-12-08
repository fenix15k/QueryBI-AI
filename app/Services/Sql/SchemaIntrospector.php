<?php

namespace App\Services\Sql;

use App\Models\DataSource;
use App\Models\SchemaColumn;
use App\Models\SchemaRelation;
use App\Models\SchemaTable;
use Illuminate\Support\Facades\DB;

/**
 * Lee el catálogo (information_schema) de la fuente y sincroniza tablas, campos y relaciones.
 * Conserva las descripciones y los interruptores "habilitado" que el administrador ya configuró.
 */
class SchemaIntrospector
{
    /** @return array{tables:int, columns:int, relations:int} */
    public function sync(DataSource $source): array
    {
        $conn = $source->connection();
        $db = $source->database;

        $tables = $conn->select(
            "SELECT table_name AS tname FROM information_schema.tables WHERE table_schema = ? AND table_type = 'BASE TABLE' ORDER BY table_name",
            [$db]
        );
        $columns = $conn->select(
            'SELECT table_name AS tname, column_name AS cname, column_type AS ctype, column_key AS ckey, is_nullable AS cnull, ordinal_position AS pos
             FROM information_schema.columns WHERE table_schema = ? ORDER BY table_name, ordinal_position',
            [$db]
        );
        $fks = $conn->select(
            'SELECT table_name AS tname, column_name AS cname, referenced_table_name AS rtable, referenced_column_name AS rcolumn
             FROM information_schema.key_column_usage
             WHERE table_schema = ? AND referenced_table_name IS NOT NULL',
            [$db]
        );

        return DB::transaction(function () use ($source, $tables, $columns, $fks) {
            $seenTables = [];
            $tableModels = [];
            foreach ($tables as $t) {
                $model = SchemaTable::firstOrCreate(['data_source_id' => $source->id, 'name' => $t->tname]);
                $tableModels[$t->tname] = $model;
                $seenTables[] = $model->id;
            }
            // Tablas que ya no existen en la fuente
            SchemaTable::where('data_source_id', $source->id)->whereNotIn('id', $seenTables)->delete();

            $colModels = [];
            $seenCols = [];
            foreach ($columns as $c) {
                if (! isset($tableModels[$c->tname])) {
                    continue; // vistas u objetos que no son tablas base
                }
                $table = $tableModels[$c->tname];
                $model = SchemaColumn::updateOrCreate(
                    ['schema_table_id' => $table->id, 'name' => $c->cname],
                    [
                        'data_type' => $c->ctype,
                        'is_primary' => $c->ckey === 'PRI',
                        'is_nullable' => strtoupper((string) $c->cnull) === 'YES',
                        'position' => (int) $c->pos,
                    ]
                );
                $colModels[$c->tname.'.'.$c->cname] = $model;
                $seenCols[$table->id][] = $model->id;
            }
            foreach ($tableModels as $table) {
                SchemaColumn::where('schema_table_id', $table->id)->whereNotIn('id', $seenCols[$table->id] ?? [])->delete();
            }

            // Relaciones inferidas de las claves foráneas reales (se conservan las manuales)
            SchemaRelation::where('data_source_id', $source->id)->where('is_inferred', true)->delete();
            $relCount = 0;
            foreach ($fks as $fk) {
                $from = $colModels[$fk->tname.'.'.$fk->cname] ?? null;
                $to = $colModels[$fk->rtable.'.'.$fk->rcolumn] ?? null;
                if ($from && $to) {
                    SchemaRelation::firstOrCreate(
                        ['from_column_id' => $from->id, 'to_column_id' => $to->id],
                        ['data_source_id' => $source->id, 'is_inferred' => true]
                    );
                    $relCount++;
                }
            }

            $source->forceFill(['last_synced_at' => now()])->save();

            return ['tables' => count($tableModels), 'columns' => count($colModels), 'relations' => $relCount];
        });
    }

    /** Prueba la conexión; devuelve null si todo va bien o el mensaje de error. */
    public function test(DataSource $source): ?string
    {
        try {
            $source->connection()->select('SELECT 1');

            return null;
        } catch (\Throwable $e) {
            $msg = preg_replace('/\(Connection: .*$/s', '', $e->getMessage());

            return mb_substr(trim((string) $msg), 0, 300);
        }
    }
}
