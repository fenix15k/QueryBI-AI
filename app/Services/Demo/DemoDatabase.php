<?php

namespace App\Services\Demo;

use App\Models\DataSource;
use App\Models\Experiment;
use App\Models\ExperimentCase;
use App\Models\SchemaColumn;
use App\Models\SchemaTable;
use App\Models\User;
use App\Services\Sql\SchemaIntrospector;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/** Instala la base de datos de ejemplo, la registra como fuente y crea el experimento de demostración. */
class DemoDatabase
{
    public function __construct(private SchemaIntrospector $introspector)
    {
    }

    /** Crea la BD ventas_demo, sus tablas y sus datos (determinista). @return array<string,int> filas por tabla */
    public function install(): array
    {
        $cfg = config('querybi.demo');
        $base = [
            'driver' => 'mysql', 'host' => $cfg['host'], 'port' => $cfg['port'],
            'username' => $cfg['admin_username'], 'password' => $cfg['admin_password'],
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '', 'strict' => true,
        ];

        // Intenta crear la base (en Docker ya la crea docker/mysql/init.sql)
        try {
            config(['database.connections.demo_bootstrap' => $base + ['database' => null]]);
            DB::purge('demo_bootstrap');
            DB::connection('demo_bootstrap')->unprepared('CREATE DATABASE IF NOT EXISTS `'.str_replace('`', '', $cfg['database']).'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (\Throwable) {
            // sin privilegios: se asume que la base ya existe
        }

        config(['database.connections.demo_admin' => $base + ['database' => $cfg['database']]]);
        DB::purge('demo_admin');
        /** @var Connection $conn */
        $conn = DB::connection('demo_admin');

        foreach (DemoDataset::ddl() as $statement) {
            $conn->unprepared($statement);
        }

        $counts = [];
        foreach (DemoDataset::rows() as $table => $rows) {
            foreach (array_chunk($rows, 250) as $chunk) {
                $conn->table($table)->insert($chunk);
            }
            $counts[$table] = count($rows);
        }

        return $counts;
    }

    /** Registra (o actualiza) la fuente "Ventas Demo" con el usuario SOLO LECTURA y sincroniza su esquema. */
    public function registerSource(?User $creator = null): DataSource
    {
        $cfg = config('querybi.demo');

        $source = DataSource::updateOrCreate(
            ['name' => 'Ventas Demo (TecnoAndes)'],
            [
                'description' => 'Base de ejemplo: tienda de tecnología con clientes, productos, vendedores y ventas (oct 2024 – dic 2025).',
                'driver' => 'mysql',
                'host' => $cfg['host'],
                'port' => $cfg['port'],
                'database' => $cfg['database'],
                'username' => $cfg['readonly_username'],
                'password' => $cfg['readonly_password'],
                'context_notes' => DemoDataset::businessContext(),
                'few_shot_examples' => self::fewShotExamples(),
                'is_active' => true,
                'is_demo' => true,
                'created_by' => $creator?->id,
            ]
        );

        $this->introspector->sync($source);

        // Descripciones de negocio
        foreach (DemoDataset::descriptions() as $tableName => $descs) {
            $table = SchemaTable::where('data_source_id', $source->id)->where('name', $tableName)->first();
            if (! $table) {
                continue;
            }
            $table->update(['description' => $descs['_'] ?? null]);
            foreach ($descs as $col => $text) {
                if ($col !== '_') {
                    SchemaColumn::where('schema_table_id', $table->id)->where('name', $col)->update(['description' => $text]);
                }
            }
        }

        // Dato personal: el correo del cliente no se expone a la IA ni se permite consultar
        $clientes = SchemaTable::where('data_source_id', $source->id)->where('name', 'clientes')->first();
        if ($clientes) {
            SchemaColumn::where('schema_table_id', $clientes->id)->where('name', 'email')
                ->update(['is_enabled' => false, 'description' => 'Dato personal: oculto para la IA']);
        }

        return $source;
    }

    /** Ejemplos few-shot: NO coinciden con ningún caso de evaluación (evita fuga de datos). */
    public static function fewShotExamples(): array
    {
        return [
            ['question' => '¿Cuántos clientes hay por segmento?',
                'sql' => 'SELECT segmento, COUNT(*) AS total_clientes FROM clientes GROUP BY segmento'],
            ['question' => '¿Cuál es el monto total vendido en 2024?',
                'sql' => "SELECT SUM(total) AS monto_total FROM ventas WHERE estado = 'Completada' AND YEAR(fecha_venta) = 2024"],
            ['question' => '¿Cuáles son los 3 productos más caros?',
                'sql' => 'SELECT nombre, precio_unitario FROM productos ORDER BY precio_unitario DESC LIMIT 3'],
            ['question' => '¿Cuánto ha comprado cada cliente de la ciudad de Cusco?',
                'sql' => "SELECT c.nombre, SUM(v.total) AS total_comprado FROM clientes c JOIN ventas v ON v.id_cliente = c.id_cliente WHERE v.estado = 'Completada' AND c.ciudad = 'Cusco' GROUP BY c.id_cliente, c.nombre"],
        ];
    }

    /** Experimento de demostración con los 40 casos y los 4 enfoques. */
    public function createDemoExperiment(DataSource $source, ?User $creator = null): Experiment
    {
        $experiment = Experiment::firstOrCreate(
            ['name' => 'Efecto del contexto del esquema en la precisión de Text-to-SQL', 'data_source_id' => $source->id],
            [
                'research_question' => '¿En qué medida mejora la precisión (execution accuracy) de las consultas SQL generadas por un LLM cuando se le proporciona el contexto del esquema de la base de datos —y, además, descripciones de negocio y ejemplos— frente a recibir solo la pregunta en lenguaje natural?',
                'hypothesis' => 'H1: incluir el esquema aumenta significativamente la precisión respecto a la línea base. H2: las descripciones y reglas de negocio mejoran la precisión frente al esquema básico. H3: los ejemplos few-shot aportan una mejora adicional, sobre todo en consultas difíciles.',
                'approaches' => ['baseline', 'schema_basic', 'schema_full', 'schema_fewshot'],
                'temperature' => 0,
                'notes' => 'Variable independiente: enfoque de prompt. Variable dependiente: execution accuracy. Controladas: modelo, temperatura, base de datos, casos y SQL de referencia.',
                'created_by' => $creator?->id,
            ]
        );

        if ($experiment->cases()->count() === 0) {
            foreach (DemoCases::all() as $i => $c) {
                ExperimentCase::create($c + ['experiment_id' => $experiment->id, 'position' => $i + 1]);
            }
        }

        return $experiment;
    }
}
