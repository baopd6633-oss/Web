<?php

use Illuminate\Support\Facades\Route;
use Modules\Sign\Http\Controllers\PlaybookReviewController;

Route::prefix('ai/playbook-review')->middleware(['auth'])->group(function () {
    Route::get('/', [PlaybookReviewController::class, 'index'])->name('sign.ai02.index');
    Route::post('/analyze', [PlaybookReviewController::class, 'analyze'])->name('sign.ai02.analyze');
    Route::get('/{jobId}', [PlaybookReviewController::class, 'show'])->name('sign.ai02.show');
    Route::post('/{jobId}/accept', [PlaybookReviewController::class, 'accept'])->name('sign.ai02.accept');
    Route::post('/{jobId}/reject', [PlaybookReviewController::class, 'reject'])->name('sign.ai02.reject');
});