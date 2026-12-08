<?php

use App\Http\Controllers\Api\QueryController;
use App\Http\Controllers\Api\SourceController;
use Illuminate\Support\Facades\Route;

/*
| API REST/JSON v1 — autenticación: cabecera "Authorization: Bearer <token>"
| (el token se genera en Perfil → Token de API).
*/
Route::prefix('v1')->middleware(['api.token', 'throttle:30,1'])->group(function () {
    Route::get('/me', [SourceController::class, 'me']);
    Route::get('/sources', [SourceController::class, 'index']);
    Route::get('/sources/{source}/schema', [SourceController::class, 'schema']);

    Route::get('/queries', [QueryController::class, 'index']);
    Route::post('/queries', [QueryController::class, 'ask'])->middleware('throttle:10,1');
    Route::get('/queries/{query}', [QueryController::class, 'show']);
    Route::post('/queries/{query}/rerun', [QueryController::class, 'rerun']);
    Route::post('/sql/validate', [QueryController::class, 'validateSql']);
});
