<?php

use App\Http\Controllers\Api\V1\WorkshopController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| API v1 : toutes les routes sont préfixées par /api/v1.
| Le contrat de référence est docs/api/openapi.yaml : toute route ajoutée ici
| doit y être décrite dans la même pull request.
*/
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('health', fn () => ['status' => 'ok'])->name('health');

    Route::get('workshops', [WorkshopController::class, 'index'])->name('workshops.index');
    Route::get('workshops/{workshop}', [WorkshopController::class, 'show'])->name('workshops.show');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', fn (Request $request) => $request->user())->name('me');
    });
});
