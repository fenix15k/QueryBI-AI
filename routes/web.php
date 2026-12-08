<?php

use App\Http\Controllers\Api\QueryController as ApiQueryController;
use App\Http\Controllers\Api\SourceController as ApiSourceController;
use App\Http\Controllers\AiStatusController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataSourceController;
use App\Http\Controllers\ExperimentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueryPageController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// ── Invitados ────────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.attempt');
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
});

// ── Usuarios autenticados ────────────────────────────────────────────────────
Route::middleware(['auth', 'role:admin,analyst'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/consultar', [QueryPageController::class, 'create'])->name('queries.create');
    Route::get('/historial', [QueryPageController::class, 'index'])->name('queries.index');
    Route::get('/historial/exportar', [QueryPageController::class, 'exportHistory'])->name('queries.export');
    Route::get('/historial/{query}', [QueryPageController::class, 'show'])->name('queries.show');
    Route::post('/historial/{query}/valoracion', [QueryPageController::class, 'feedback'])->name('queries.feedback');
    Route::get('/historial/{query}/csv', [QueryPageController::class, 'csv'])->name('queries.csv');
    Route::delete('/historial/{query}', [QueryPageController::class, 'destroy'])->name('queries.destroy');

    Route::get('/reportes', [ReportController::class, 'index'])->name('reports.index');

    Route::get('/perfil', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/perfil/token', [ProfileController::class, 'generateToken'])->name('profile.token');
    Route::delete('/perfil/token', [ProfileController::class, 'revokeToken'])->name('profile.token.revoke');
    Route::put('/perfil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // API JSON para la propia interfaz (sesión + CSRF)
    Route::prefix('ajax')->group(function () {
        Route::post('/queries', [ApiQueryController::class, 'ask'])->middleware('throttle:20,1')->name('ajax.queries.ask');
        Route::post('/queries/{query}/rerun', [ApiQueryController::class, 'rerun'])->middleware('throttle:30,1')->name('ajax.queries.rerun');
        Route::post('/sql/validate', [ApiQueryController::class, 'validateSql'])->middleware('throttle:60,1')->name('ajax.sql.validate');
        Route::get('/sources/{source}/schema', [ApiSourceController::class, 'schema'])->name('ajax.sources.schema');
    });
});

// ── Solo administrador ───────────────────────────────────────────────────────
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::resource('sources', DataSourceController::class)->parameters(['sources' => 'source']);
    Route::post('sources/{source}/test', [DataSourceController::class, 'test'])->name('sources.test');
    Route::post('sources/{source}/sync', [DataSourceController::class, 'sync'])->name('sources.sync');
    Route::put('sources/{source}/context', [DataSourceController::class, 'updateContext'])->name('sources.context');
    Route::put('sources/{source}/access', [DataSourceController::class, 'updateAccess'])->name('sources.access');
    Route::post('sources/{source}/relations', [DataSourceController::class, 'storeRelation'])->name('sources.relations.store');
    Route::delete('relations/{relation}', [DataSourceController::class, 'destroyRelation'])->name('relations.destroy');
    Route::patch('schema/tables/{table}', [DataSourceController::class, 'updateTable'])->name('schema.tables.update');
    Route::patch('schema/columns/{column}', [DataSourceController::class, 'updateColumn'])->name('schema.columns.update');

    Route::resource('users', UserController::class)->except(['show'])->parameters(['users' => 'user']);

    Route::resource('experiments', ExperimentController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])->parameters(['experiments' => 'experiment']);
    Route::post('experiments/{experiment}/cases', [ExperimentController::class, 'storeCase'])->name('experiments.cases.store');
    Route::post('experiments/{experiment}/cases/import', [ExperimentController::class, 'importCases'])->name('experiments.cases.import');
    Route::put('cases/{case}', [ExperimentController::class, 'updateCase'])->name('cases.update');
    Route::delete('cases/{case}', [ExperimentController::class, 'destroyCase'])->name('cases.destroy');
    Route::post('experiments/{experiment}/run-case', [ExperimentController::class, 'runCase'])->name('experiments.run-case');
    Route::get('experiments/{experiment}/metrics', [ExperimentController::class, 'metrics'])->name('experiments.metrics');
    Route::get('experiments/{experiment}/cases/{case}/runs', [ExperimentController::class, 'caseRuns'])->name('experiments.case-runs');
    Route::delete('experiments/{experiment}/runs', [ExperimentController::class, 'clearRuns'])->name('experiments.runs.clear');
    Route::get('experiments/{experiment}/export.csv', [ExperimentController::class, 'exportCsv'])->name('experiments.export.csv');
    Route::get('experiments/{experiment}/export.json', [ExperimentController::class, 'exportJson'])->name('experiments.export.json');

    Route::post('ai/test', [AiStatusController::class, 'test'])->middleware('throttle:5,1')->name('ai.test');

    Route::get('auditoria', [AuditController::class, 'index'])->name('audit.index');
});
