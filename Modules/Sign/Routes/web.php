<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;
use Modules\Sign\Controllers\SignDecisionController;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Sign; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/sign', '/modules/sign/examples')
    ->middleware(['auth', 'can:access Sign'])->name('modules.sign.index');
ExampleRoutes::register('Sign', 'sign');

Route::middleware(['auth', 'can:access Sign'])
    ->prefix('modules/sign')
    ->group(function () {
    Route::get('/signing/pending', [SignDecisionController::class, 'pending']);
    Route::get('/documents/{id}/signing-view', [SignDecisionController::class, 'signingView']);
    Route::post('/documents/{id}/sign', [SignDecisionController::class, 'sign']);
    Route::post('/documents/{id}/reject', [SignDecisionController::class, 'reject']);
    Route::get('/documents/{id}/decisions', [SignDecisionController::class, 'decisions']);
});