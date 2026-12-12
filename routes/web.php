<?php

use App\Http\Controllers\ChallengeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ChallengeController::class, 'show'])->name('challenge.show');
Route::get('/challenge/{id}', [ChallengeController::class, 'show']);

// Rate limit: maksimum 20 percubaan seminit untuk elak spam
Route::post('/challenge/{id}/evaluate', [ChallengeController::class, 'evaluate'])
    ->middleware('throttle:20,1')
    ->name('challenge.evaluate');