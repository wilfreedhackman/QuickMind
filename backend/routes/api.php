<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\LeaderboardController;
use App\Http\Controllers\Api\V1\LessonController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\QaCardController;
use App\Http\Controllers\Api\V1\QuizController;
use App\Http\Controllers\Api\V1\Studio\LessonController as StudioLessonController;
use App\Http\Controllers\Api\V1\Studio\QaCardController as StudioQaCardController;
use App\Http\Controllers\Api\V1\Studio\QuizQuestionController as StudioQuizQuestionController;
use App\Http\Controllers\Api\V1\Studio\TpController as StudioTpController;
use App\Http\Controllers\Api\V1\Studio\WorkshopController as StudioWorkshopController;
use App\Http\Controllers\Api\V1\TpController;
use App\Http\Controllers\Api\V1\WorkshopController;
use Illuminate\Support\Facades\Route;

/*
| API v1 : toutes les routes sont préfixées par /api/v1.
| Le contrat de référence est docs/api/openapi.yaml : toute route ajoutée ici
| doit y être décrite dans la même pull request.
*/
Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    Route::get('health', fn () => ['status' => 'ok'])->name('health');

    Route::prefix('auth')->name('auth.')->middleware('throttle:auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])->name('login');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->name('forgot-password');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('reset-password');
    });

    Route::get('workshops', [WorkshopController::class, 'index'])->name('workshops.index');
    Route::get('workshops/{slug}', [WorkshopController::class, 'show'])->name('workshops.show');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::get('me', [MeController::class, 'show'])->name('me');
        Route::patch('me', [MeController::class, 'update'])->name('me.update');
        Route::get('me/dashboard', [MeController::class, 'dashboard'])->name('me.dashboard');

        Route::get('workshops/{workshop}/lessons', [WorkshopController::class, 'lessons'])->name('workshops.lessons');
        Route::get('lessons/{lesson}', [LessonController::class, 'show'])->name('lessons.show');
        Route::post('lessons/{lesson}/complete', [LessonController::class, 'complete'])->name('lessons.complete');

        Route::post('workshops/{workshop}/quiz-attempts', [QuizController::class, 'start'])->name('quiz.start');
        Route::get('daily-challenge', [QuizController::class, 'daily'])->name('daily.show');
        Route::post('daily-challenge/attempts', [QuizController::class, 'startDaily'])->name('daily.start');
        Route::post('quiz-attempts/{attempt}/answers', [QuizController::class, 'answer'])->name('quiz.answer');
        Route::post('quiz-attempts/{attempt}/finish', [QuizController::class, 'finish'])->name('quiz.finish');

        Route::get('workshops/{workshop}/qa-cards', [QaCardController::class, 'index'])->name('qa.index');
        Route::post('qa-cards/{card}/reviews', [QaCardController::class, 'review'])->name('qa.review');

        Route::get('tps', [TpController::class, 'index'])->name('tps.index');
        Route::get('tps/{tp}', [TpController::class, 'show'])->name('tps.show');
        Route::post('tp-exercises/{exercise}/hints', [TpController::class, 'hint'])->name('tp.hint');
        Route::post('tp-exercises/{exercise}/attempts', [TpController::class, 'attempt'])
            ->middleware('throttle:tp-attempts')->name('tp.attempt');

        Route::get('leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard');

        // Mes workshops (création par import Markdown, édition). Droits : WorkshopPolicy (propriétaire).
        Route::prefix('me')->name('studio.')->group(function () {
            Route::post('workshops/import/preview', [StudioWorkshopController::class, 'preview'])
                ->middleware('throttle:imports')->name('workshops.preview');
            Route::post('workshops/import', [StudioWorkshopController::class, 'import'])
                ->middleware('throttle:imports')->name('workshops.import');
            Route::get('workshops', [StudioWorkshopController::class, 'index'])->name('workshops.index');
            Route::post('workshops', [StudioWorkshopController::class, 'store'])->name('workshops.store');
            Route::get('workshops/{workshop:id}', [StudioWorkshopController::class, 'show'])->name('workshops.show');
            Route::patch('workshops/{workshop:id}', [StudioWorkshopController::class, 'update'])->name('workshops.update');
            Route::delete('workshops/{workshop:id}', [StudioWorkshopController::class, 'destroy'])->name('workshops.destroy');

            Route::post('workshops/{workshop:id}/lessons', [StudioLessonController::class, 'store'])->name('lessons.store');
            Route::patch('lessons/{lesson}', [StudioLessonController::class, 'update'])->name('lessons.update');
            Route::delete('lessons/{lesson}', [StudioLessonController::class, 'destroy'])->name('lessons.destroy');

            Route::post('workshops/{workshop:id}/quiz-questions', [StudioQuizQuestionController::class, 'store'])->name('quiz-questions.store');
            Route::patch('quiz-questions/{question}', [StudioQuizQuestionController::class, 'update'])->name('quiz-questions.update');
            Route::delete('quiz-questions/{question}', [StudioQuizQuestionController::class, 'destroy'])->name('quiz-questions.destroy');

            Route::post('workshops/{workshop:id}/qa-cards', [StudioQaCardController::class, 'store'])->name('qa-cards.store');
            Route::patch('qa-cards/{card}', [StudioQaCardController::class, 'update'])->name('qa-cards.update');
            Route::delete('qa-cards/{card}', [StudioQaCardController::class, 'destroy'])->name('qa-cards.destroy');

            // Mes TP SQL (import Markdown, chargés dans le bac à sable avec un rôle propre au TP).
            Route::post('tps/import/preview', [StudioTpController::class, 'preview'])
                ->middleware('throttle:imports')->name('tps.preview');
            Route::post('tps/import', [StudioTpController::class, 'import'])
                ->middleware('throttle:imports')->name('tps.import');
            Route::get('tps', [StudioTpController::class, 'index'])->name('tps.index');
            Route::patch('tps/{tp:id}', [StudioTpController::class, 'update'])->name('tps.update');
            Route::delete('tps/{tp:id}', [StudioTpController::class, 'destroy'])->name('tps.destroy');
        });
    });
});
