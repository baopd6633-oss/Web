<?php

use Illuminate\Support\Facades\Route;
use Modules\Sign\Controllers\SignWorkflowController as C;

Route::controller(C::class)->prefix('documents/{id}')->whereNumber('id')->name('documents.')->group(function () {
    Route::get('workflow', 'show')->name('workflow');
    Route::post('workflow/advance', 'advance')->name('advance');
    Route::post('complete', 'complete')->name('complete');
    Route::post('expire', 'expire')->name('expire');
    Route::post('revoke', 'revoke')->name('revoke');
    Route::get('evidence', 'evidence')->name('evidence');
    Route::get('result', 'result')->name('result');
});
