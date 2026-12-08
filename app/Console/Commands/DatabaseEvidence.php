<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\DataSource;
use App\Models\Experiment;
use App\Models\ExperimentCase;
use App\Models\ExperimentRun;
use App\Models\Query;
use App\Models\SchemaColumn;
use App\Models\SchemaTable;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Genera la EVIDENCIA de la base de datos de la aplicación (tablas creadas, claves foráneas, datos y persistencia)
 * en Markdown, lista para capturar en pantalla o pegar en el informe.
 */
class DatabaseEvidence extends Command
{
    protected $signature = 'querybi:evidence {--output= : Guarda el informe en este archivo .md (además de mostrarlo)}';

    protected $description = 'Muestra evidencia de la BD: migraciones, tablas, claves foráneas, datos y prueba de persistencia';

    public function handle(): int
    {
        $conn = DB::connection();
        $out = [];
        $out[] = '# Evidencia de base de datos — QueryBI AI';
        $out[] = '';
        $out[] = '- **Fecha:** '.now()->format('d/m/Y H:i:s');
        $out[] = '- **Motor:** '.$conn->getDriverName().' · **Base:** `'.$conn->getDatabaseName().'`';
        $out[] = '';

        // 1. Migraciones
        $out[] = '## 1. Migraciones aplicadas';
        $out[] = '';
        $out[] = '| # | Migración | Lote |';
        $out[] = '|---|---|---|';
        foreach (DB::table('migrations')->orderBy('id')->get(['migration', 'batch']) as $i => $m) {
            $out[] = '| '.($i + 1).' | `'.$m->migration.'` | '.$m->batch.' |';
        }
        $out[] = '';

        // 2. Tablas creadas
        $out[] = '## 2. Tablas creadas';
        $out[] = '';
        $out[] = '| Tabla | Campos | Claves foráneas | Filas |';
        $out[] = '|---|---:|---:|---:|';
        $tables = collect(Schema::getTables())->pluck('name')->sort()->values();
        foreach ($tables as $t) {
            $out[] = '| `'.$t.'` | '.count(Schema::getColumnListing($t)).' | '.count(Schema::getForeignKeys($t)).' | '.DB::table($t)->count().' |';
        }
        $out[] = '';
        $out[] = '**Total:** '.$tables->count().' tablas.';
        $out[] = '';

        // 3. Claves foráneas
        $out[] = '## 3. Relaciones (claves foráneas)';
        $out[] = '';
        $out[] = '| Tabla | Campo | Referencia | Al borrar |';
        $out[] = '|---|---|---|---|';
        foreach ($tables as $t) {
            foreach (Schema::getForeignKeys($t) as $fk) {
                $out[] = '| `'.$t.'` | `'.implode(', ', $fk['columns']).'` | `'.$fk['foreign_table'].'('.implode(', ', $fk['foreign_columns']).')` | '.strtoupper((string) ($fk['on_delete'] ?? 'no action')).' |';
            }
        }
        $out[] = '';

        // 4. Datos
        $out[] = '## 4. Datos almacenados';
        $out[] = '';
        $out[] = '| Entidad | Registros |';
        $out[] = '|---|---:|';
        $out[] = '| Usuarios (administradores / analistas) | '.User::count().' ('.User::where('role', 'admin')->count().' / '.User::where('role', 'analyst')->count().') |';
        $out[] = '| Fuentes de datos | '.DataSource::count().' |';
        $out[] = '| Tablas / campos del esquema | '.SchemaTable::count().' / '.SchemaColumn::count().' |';
        $out[] = '| Consultas en el historial | '.Query::count().' |';
        $out[] = '| Experimentos · casos · ejecuciones | '.Experiment::count().' · '.ExperimentCase::count().' · '.ExperimentRun::count().' |';
        $out[] = '| Registros de auditoría | '.AuditLog::count().' |';
        $out[] = '';

        $out[] = '### Usuarios (sin exponer contraseñas)';
        $out[] = '';
        $out[] = '| id | Nombre | Correo | Rol | Activo | Algoritmo de la contraseña |';
        $out[] = '|---:|---|---|---|---|---|';
        $plain = 0;
        foreach (User::orderBy('id')->limit(20)->get() as $u) {
            $algo = Hash::info($u->password)['algoName'] ?? 'unknown';
            $plain += $algo === 'unknown' ? 1 : 0;
            $out[] = '| '.$u->id.' | '.$u->name.' | '.$u->email.' | '.$u->role.' | '.($u->is_active ? 'sí' : 'no').' | '.$algo.' |';
        }
        $out[] = '';
        $out[] = $plain === 0
            ? '✔ Ninguna contraseña está en texto plano (todas usan hash).'
            : '✘ **'.$plain.' contraseña(s) NO tienen un hash reconocido.**';
        $out[] = '';

        // 5. Persistencia: escribir → leer
        $nonce = Str::random(10);
        $before = AuditLog::where('action', 'evidence.check')->count();
        $row = AuditLog::create(['action' => 'evidence.check', 'entity_type' => 'DatabaseEvidence', 'metadata' => ['nonce' => $nonce]]);
        $back = AuditLog::find($row->id);

        $out[] = '## 5. Prueba de persistencia (registrar → consultar)';
        $out[] = '';
        $out[] = '1. Se **registró** el evento `evidence.check` con la marca `'.$nonce.'` → id **'.$row->id.'**.';
        $out[] = '2. Se **consultó** de nuevo desde la base: '.($back && ($back->metadata['nonce'] ?? null) === $nonce
            ? '✔ encontrado (creado el '.$back->created_at->format('d/m/Y H:i:s').').'
            : '✘ NO se encontró.');
        $out[] = '3. Ejecuciones previas de esta prueba que **siguen guardadas**: '.$before.'. Ejecute el comando otra vez: ese número aumentará en 1 (los datos sobreviven entre ejecuciones).';
        $out[] = '';

        $text = implode(PHP_EOL, $out).PHP_EOL;
        $this->line($text);

        if ($path = $this->option('output')) {
            file_put_contents($path, $text);
            $this->info("Informe guardado en {$path}");
        }

        return ($back && $plain === 0) ? self::SUCCESS : self::FAILURE;
    }
}
