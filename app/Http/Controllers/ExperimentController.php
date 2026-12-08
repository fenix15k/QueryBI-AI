<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExperimentCaseRequest;
use App\Http\Requests\ExperimentRequest;
use App\Models\DataSource;
use App\Models\Experiment;
use App\Models\ExperimentCase;
use App\Models\ExperimentRun;
use App\Services\Demo\DemoCases;
use App\Services\Experiments\ExperimentRunner;
use App\Services\Experiments\MetricsCalculator;
use App\Services\Sql\SchemaProvider;
use App\Services\Sql\SqlValidator;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Módulo de investigación: define experimentos, ejecuta casos con cada enfoque y calcula métricas. */
class ExperimentController extends Controller
{
    public function __construct(private SqlValidator $validator, private SchemaProvider $schemas)
    {
    }

    public function index()
    {
        return view('experiments.index', [
            'experiments' => Experiment::with('dataSource:id,name')->withCount(['cases', 'runs'])->latest()->get(),
        ]);
    }

    public function create()
    {
        return view('experiments.form', $this->formData(new Experiment(['temperature' => 0])));
    }

    public function store(ExperimentRequest $request)
    {
        $data = $request->validated();

        $experiment = Experiment::create([...$data, 'approaches' => $this->canonicalApproaches($data['approaches']), 'created_by' => $request->user()->id]);

        if ($request->boolean('load_demo_cases') && DataSource::find($data['data_source_id'])?->is_demo) {
            foreach (DemoCases::all() as $i => $c) {
                ExperimentCase::create($c + ['experiment_id' => $experiment->id, 'position' => $i + 1]);
            }
        }
        Audit::log('experiment.created', $experiment, ['name' => $experiment->name]);

        return redirect()->route('experiments.show', $experiment);
    }

    public function edit(Experiment $experiment)
    {
        return view('experiments.form', $this->formData($experiment) + ['hasRuns' => $experiment->runs()->exists()]);
    }

    public function update(ExperimentRequest $request, Experiment $experiment)
    {
        $data = $request->validated();
        $data['approaches'] = $this->canonicalApproaches($data['approaches']);

        // Con ejecuciones registradas, cambiar fuente, enfoques o temperatura volvería incomparables los resultados.
        if ($experiment->runs()->exists()) {
            $changed = (int) $data['data_source_id'] !== (int) $experiment->data_source_id
                || $data['approaches'] !== array_values($experiment->approaches ?? [])
                || abs((float) $data['temperature'] - (float) $experiment->temperature) > 0.001;
            if ($changed) {
                return back()->withErrors(['approaches' => 'El experimento ya tiene ejecuciones: no se puede cambiar la fuente, los enfoques ni la temperatura. Borre primero las ejecuciones (o cree un experimento nuevo).'])->withInput();
            }
        }

        $experiment->update($data);
        Audit::log('experiment.updated', $experiment, ['name' => $experiment->name]);

        return redirect()->route('experiments.show', $experiment)->with('status', 'Experimento actualizado.');
    }

    public function show(Experiment $experiment)
    {
        $experiment->load(['dataSource:id,name,is_demo', 'cases']);
        $runsCount = $experiment->runs()->count();

        // Última ejecución por (caso, enfoque) para la matriz de resultados
        $matrix = [];
        foreach ($experiment->runs()->orderBy('id')->get(['id', 'experiment_case_id', 'approach', 'is_correct', 'error_type']) as $r) {
            $matrix[$r->experiment_case_id][$r->approach] = ['correct' => $r->is_correct, 'error' => $r->error_type];
        }

        return view('experiments.show', [
            'matrix' => $matrix,
            'experiment' => $experiment,
            'metrics' => (new MetricsCalculator())->forExperiment($experiment),
            'runsCount' => $runsCount,
            'approachLabels' => collect(config('querybi.approaches'))->map(fn ($a) => $a['label'])->all(),
            'difficulties' => ExperimentCase::DIFFICULTIES,
        ]);
    }

    public function destroy(Experiment $experiment)
    {
        Audit::log('experiment.deleted', $experiment, ['name' => $experiment->name]);
        $experiment->delete();

        return redirect()->route('experiments.index')->with('status', 'Experimento eliminado.');
    }

    // ── Casos ────────────────────────────────────────────────────────────────

    public function storeCase(ExperimentCaseRequest $request, Experiment $experiment)
    {
        $data = $request->validated();
        if ($errors = $this->goldErrors($experiment, $data['expected_sql'])) {
            return back()->withErrors(['expected_sql' => 'El SQL de referencia no es válido: '.implode(' ', $errors)])->withInput();
        }
        ExperimentCase::create($data + ['experiment_id' => $experiment->id, 'position' => ($experiment->cases()->max('position') ?? 0) + 1]);

        return back()->with('status', 'Caso agregado.');
    }

    public function updateCase(ExperimentCaseRequest $request, ExperimentCase $case)
    {
        $data = $request->validated();
        if ($errors = $this->goldErrors($case->experiment, $data['expected_sql'])) {
            return back()->withErrors(['expected_sql' => 'El SQL de referencia no es válido: '.implode(' ', $errors)])->withInput();
        }
        $case->update($data);
        // Los resultados anteriores de este caso dejan de ser comparables
        $case->runs()->delete();

        return back()->with('status', 'Caso actualizado (se descartaron sus ejecuciones previas).');
    }

    public function destroyCase(ExperimentCase $case)
    {
        $case->delete();

        return back()->with('status', 'Caso eliminado.');
    }

    /** Importa casos desde CSV (question,expected_sql,difficulty,category) o JSON. */
    public function importCases(Request $request, Experiment $experiment)
    {
        $request->validate(['file' => ['required', 'file', 'max:512', 'mimes:csv,txt,json']]);
        $file = $request->file('file');
        $content = file_get_contents($file->getRealPath());
        $rows = [];

        if (strtolower($file->getClientOriginalExtension()) === 'json') {
            $decoded = json_decode($content, true);
            $rows = is_array($decoded) ? $decoded : [];
        } else {
            $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
            $lines = array_map('str_getcsv', preg_split('/\r\n|\n|\r/', trim($content)));
            $header = array_map(fn ($h) => strtolower(trim($h)), array_shift($lines) ?? []);
            foreach ($lines as $l) {
                if (count($l) === count($header)) {
                    $rows[] = array_combine($header, $l);
                }
            }
        }

        $added = 0;
        $skipped = [];
        $pos = $experiment->cases()->max('position') ?? 0;
        foreach ($rows as $i => $r) {
            $q = trim((string) ($r['question'] ?? ''));
            $sql = trim((string) ($r['expected_sql'] ?? ''));
            $diff = in_array($r['difficulty'] ?? '', array_keys(ExperimentCase::DIFFICULTIES), true) ? $r['difficulty'] : 'medium';
            if ($q === '' || $sql === '') {
                $skipped[] = 'fila '.($i + 1).': faltan datos';
                continue;
            }
            if ($errs = $this->goldErrors($experiment, $sql)) {
                $skipped[] = 'fila '.($i + 1).': '.implode(' ', $errs);
                continue;
            }
            ExperimentCase::create(['experiment_id' => $experiment->id, 'question' => mb_substr($q, 0, 600), 'expected_sql' => $sql, 'difficulty' => $diff, 'category' => mb_substr((string) ($r['category'] ?? ''), 0, 60) ?: null, 'position' => ++$pos]);
            $added++;
        }

        $msg = "Importados {$added} casos.";
        $resp = back()->with('status', $msg);

        return $skipped ? $resp->withErrors(['import' => 'Omitidos: '.implode(' | ', array_slice($skipped, 0, 5))]) : $resp;
    }

    // ── Ejecución (AJAX: la interfaz llama caso por caso para mostrar progreso) ──

    public function runCase(Request $request, Experiment $experiment, ExperimentRunner $runner)
    {
        $data = $request->validate([
            'case_id' => ['required', 'integer'],
            'approach' => ['required', Rule::in($experiment->approaches)],
        ]);
        $case = $experiment->cases()->findOrFail($data['case_id']);

        @set_time_limit(180);
        $run = $runner->runCase($experiment, $case, $data['approach']);

        return response()->json([
            'id' => $run->id,
            'case_id' => $case->id,
            'approach' => $run->approach,
            'is_valid' => $run->is_valid,
            'is_executed' => $run->is_executed,
            'is_correct' => $run->is_correct,
            'error_type' => $run->error_type,
            'error_message' => $run->error_message,
            'generated_sql' => $run->generated_sql,
            'ai_ms' => $run->ai_ms,
        ]);
    }

    public function metrics(Experiment $experiment)
    {
        return response()->json((new MetricsCalculator())->forExperiment($experiment));
    }

    /** Detalle de ejecuciones por caso (para el desglose en la interfaz). */
    public function caseRuns(Experiment $experiment, ExperimentCase $case)
    {
        abort_unless($case->experiment_id === $experiment->id, 404);
        $runs = $case->runs()->orderByDesc('id')->get()->unique('approach')->map(function ($r) {
            $r->makeVisible(['system_prompt', 'user_prompt', 'raw_response']);

            return $r;
        })->values();

        return response()->json(['case' => $case, 'runs' => $runs]);
    }

    public function clearRuns(Experiment $experiment)
    {
        $experiment->runs()->delete();
        Audit::log('experiment.runs_cleared', $experiment);

        return back()->with('status', 'Ejecuciones eliminadas.');
    }

    // ── Exportación (reproducibilidad) ───────────────────────────────────────

    public function exportCsv(Experiment $experiment): StreamedResponse
    {
        $runs = $experiment->runs()->with('case:id,question,difficulty,category')->orderBy('experiment_case_id')->orderBy('approach')->orderBy('id')->get();

        return response()->streamDownload(function () use ($runs) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['run_id', 'caso_id', 'dificultad', 'categoria', 'pregunta', 'enfoque', 'modelo', 'temperatura', 'sql_generado', 'valido', 'ejecutado', 'correcto', 'tipo_error', 'mensaje_error', 'filas', 'ms_ia', 'ms_sql', 'tokens_in', 'tokens_out', 'costo_usd']);
            foreach ($runs as $r) {
                fputcsv($out, array_map(fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) ? "'".$v : $v, [
                    $r->id, $r->experiment_case_id, $r->case?->difficulty, $r->case?->category, $r->case?->question, $r->approach, $r->model, $r->temperature,
                    $r->generated_sql, (int) $r->is_valid, (int) $r->is_executed, (int) $r->is_correct, $r->error_type, $r->error_message,
                    $r->rows_returned, $r->ai_ms, $r->exec_ms, $r->input_tokens, $r->output_tokens, $r->cost_usd,
                ]));
            }
            fclose($out);
        }, 'experimento-'.$experiment->id.'-ejecuciones.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Paquete de reproducibilidad: configuración + esquema + casos + prompts + respuestas + métricas. */
    public function exportJson(Experiment $experiment)
    {
        $experiment->load(['dataSource', 'cases']);
        $runs = $experiment->runs()->orderBy('id')->get()->each->makeVisible(['system_prompt', 'user_prompt', 'raw_response']);

        $package = [
            'generated_at' => now()->toIso8601String(),
            'application' => ['name' => config('app.name'), 'laravel' => app()->version(), 'php' => PHP_VERSION],
            'experiment' => $experiment->only(['id', 'name', 'research_question', 'hypothesis', 'approaches', 'temperature', 'notes']),
            'data_source' => [
                'name' => $experiment->dataSource->name, 'database' => $experiment->dataSource->database,
                'context_notes' => $experiment->dataSource->context_notes, 'few_shot_examples' => $experiment->dataSource->few_shot_examples,
                'schema' => $this->schemas->forSource($experiment->dataSource),
            ],
            'approach_definitions' => config('querybi.approaches'),
            'ai' => ['provider' => config('querybi.ai.driver'), 'models_used' => $runs->pluck('model')->unique()->values()],
            'cases' => $experiment->cases->map->only(['id', 'question', 'expected_sql', 'difficulty', 'category']),
            'metrics' => (new MetricsCalculator())->forExperiment($experiment),
            'runs' => $runs,
        ];

        return response()->streamDownload(function () use ($package) {
            echo json_encode($package, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        }, 'experimento-'.$experiment->id.'-paquete-reproducibilidad.json', ['Content-Type' => 'application/json']);
    }

    private function formData(Experiment $experiment): array
    {
        return [
            'experiment' => $experiment,
            'sources' => DataSource::orderBy('name')->get(['id', 'name', 'is_demo']),
            'approaches' => config('querybi.approaches'),
            'hasRuns' => false,
        ];
    }

    /** Mantiene el orden canónico de los enfoques: el primero es la línea base. */
    private function canonicalApproaches(array $selected): array
    {
        return array_values(array_intersect(array_keys(config('querybi.approaches')), $selected));
    }

    /** @return string[] errores del validador (vacío si el SQL de referencia es seguro y consistente con el esquema) */
    private function goldErrors(Experiment $experiment, string $sql): array
    {
        $schema = SchemaProvider::validatorSchema($this->schemas->forSource($experiment->dataSource));
        $r = $this->validator->validate($sql, $schema);

        return $r->ok() ? [] : $r->errors;
    }
}
