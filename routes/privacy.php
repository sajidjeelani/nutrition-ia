<?php

use App\Http\Controllers\Privacy\PrivacyController as Controller;
use App\Http\Middleware\ActiveAccount;
use App\Http\Middleware\PatientPortal;
use App\Http\Middleware\PracticeContext;
use App\Http\Middleware\PrivacyHeaders;
use App\Http\Middleware\StaffIdentity;
use Illuminate\Support\Facades\Route;

foreach (['practice' => ['auth', ActiveAccount::class, 'auth.session', StaffIdentity::class, PracticeContext::class], 'patient' => [PatientPortal::class, 'auth.session']] as $area => $middleware) {
    Route::prefix($area.'/privacy')->name($area.'.privacy.')->middleware([...$middleware, PrivacyHeaders::class])->group(function () use ($area) {
        Route::get('/', [Controller::class, 'index'])->name('index');
        Route::get('confirm', [Controller::class, 'confirmation'])->name('confirm');
        Route::post('confirm', [Controller::class, 'confirm'])->middleware('throttle:5,1,privacy-confirm')->name('confirm.store');
        if ($area === 'practice') {
            Route::get('support', [Controller::class, 'support'])->name('support');
        } else {
            Route::post('/', [Controller::class, 'submit'])->middleware('throttle:privacy-submissions')->name('store');
        }
        Route::get('{rights}', [Controller::class, 'show'])->name('show');
        Route::post('{rights}/actions', [Controller::class, 'act'])->middleware('throttle:30,1,privacy-actions')->name('act');
        if ($area === 'practice') {
            Route::post('{rights}/exports', [Controller::class, 'generate'])->middleware('throttle:privacy-exports')->name('generate');
        }
        Route::get('{rights}/exports/{export}', [Controller::class, 'download'])->middleware('throttle:12,1,privacy-download')->name('download');
    });
}
