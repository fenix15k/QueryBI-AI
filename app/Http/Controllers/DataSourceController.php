<?php

namespace App\Http\Controllers;

use App\Http\Requests\DataSourceRequest;
use App\Http\Requests\RelationRequest;
use App\Http\Requests\SchemaItemRequest;
use App\Http\Requests\SourceAccessRequest;
use App\Http\Requests\SourceContextRequest;
use App\Models\DataSource;
use App\Models\SchemaColumn;
use App\Models\SchemaRelation;
use App\Models\SchemaTable;
use App\Services\Sql\SchemaIntrospector;
use App\Support\Audit;

/** Administración de fuentes de datos, esquema, tablas, campos y relaciones (solo administrador). */
class DataSourceController extends Controller
{
    public function index()
    {
        return view('sources.index', [
            'sources' => DataSource::withCount(['tables', 'queries', 'users'])->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('sources.form', ['source' => new DataSource(['port' => 3306, 'driver' => 'mysql', 'is_active' => true])]);
    }

    public function store(DataSourceRequest $request)
    {
        $data = $request->payload();
        $source = DataSource::create($data + ['created_by' => $request->user()->id]);
        Audit::log('source.created', $source, ['name' => $source->name]);

        return redirect()->route('sources.show', $source)->with('status', 'Fuente creada. Pruebe la conexión y sincronice el esquema.');
    }

    public function edit(DataSource $source)
    {
        return view('sources.form', ['source' => $source]);
    }

    public function update(DataSourceRequest $request, DataSource $source)
    {
        $data = $request->payload();
        if (($data['password'] ?? '') === '') {
            unset($data['password']); // en blanco = conservar la contraseña actual
        }
        $source->update($data);
        Audit::log('source.updated', $source, ['name' => $source->name]);

        return redirect()->route('sources.show', $source)->with('status', 'Fuente actualizada.');
    }

    public function destroy(DataSource $source)
    {
        Audit::log('source.deleted', $source, ['name' => $source->name]);
        $source->delete();

        return redirect()->route('sources.index')->with('status', 'Fuente eliminada (también su esquema, historial y experimentos).');
    }

    /** Vista de la fuente + editor de esquema. */
    public function show(DataSource $source)
    {
        $source->load(['tables.columns']);
        $relations = $source->relations()->with(['from', 'to'])->get();
        $allColumns = SchemaColumn::whereIn('schema_table_id', $source->tables->pluck('id'))->with('schemaTable:id,name')->orderBy('schema_table_id')->orderBy('position')->get();

        return view('sources.show', [
            'source' => $source,
            'relations' => $relations,
            'allColumns' => $allColumns,
            'users' => \App\Models\User::orderBy('name')->get(['id', 'name', 'email', 'role']),
            'assigned' => $source->users()->pluck('users.id')->all(),
        ]);
    }

    public function test(DataSource $source, SchemaIntrospector $introspector)
    {
        $error = $introspector->test($source);
        Audit::log('source.tested', $source, ['ok' => $error === null]);

        return response()->json(['ok' => $error === null, 'message' => $error ?? 'Conexión exitosa.']);
    }

    public function sync(DataSource $source, SchemaIntrospector $introspector)
    {
        $error = $introspector->test($source);
        if ($error) {
            return back()->withErrors(['sync' => 'No se pudo conectar: '.$error]);
        }
        $r = $introspector->sync($source);
        Audit::log('source.synced', $source, $r);

        return back()->with('status', "Esquema sincronizado: {$r['tables']} tablas, {$r['columns']} campos, {$r['relations']} relaciones.");
    }

    public function updateContext(SourceContextRequest $request, DataSource $source)
    {
        $data = $request->validated();
        $examples = collect($data['examples'] ?? [])
            ->filter(fn ($e) => filled($e['question'] ?? null) && filled($e['sql'] ?? null))
            ->map(fn ($e) => ['question' => trim($e['question']), 'sql' => trim($e['sql'])])->values()->all();

        $source->update(['context_notes' => $data['context_notes'] ?? null, 'few_shot_examples' => $examples]);
        Audit::log('source.context_updated', $source);

        return back()->with('status', 'Contexto y ejemplos guardados.');
    }

    public function updateAccess(SourceAccessRequest $request, DataSource $source)
    {
        $data = $request->validated();
        $source->users()->sync($data['users'] ?? []);
        Audit::log('source.access_updated', $source, ['users' => $data['users'] ?? []]);

        return back()->with('status', 'Accesos actualizados.');
    }

    // ── Editor de esquema (AJAX) ──────────────────────────────────────────────

    public function updateTable(SchemaItemRequest $request, SchemaTable $table)
    {
        $data = $request->validated();
        $table->update($data);
        Audit::log('schema.table_updated', $table, $data);

        return response()->json(['ok' => true]);
    }

    public function updateColumn(SchemaItemRequest $request, SchemaColumn $column)
    {
        $data = $request->validated();
        $column->update($data);
        Audit::log('schema.column_updated', $column, $data);

        return response()->json(['ok' => true]);
    }

    public function storeRelation(RelationRequest $request, DataSource $source)
    {
        $data = $request->validated();

        SchemaRelation::firstOrCreate($data, ['data_source_id' => $source->id, 'is_inferred' => false]);
        Audit::log('schema.relation_created', $source, $data);

        return back()->with('status', 'Relación agregada.');
    }

    public function destroyRelation(SchemaRelation $relation)
    {
        Audit::log('schema.relation_deleted', $relation->dataSource);
        $relation->delete();

        return back()->with('status', 'Relación eliminada.');
    }
}
