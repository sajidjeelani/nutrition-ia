<?php

use App\Http\Controllers\Portal\AccessController;
use App\Http\Controllers\Portal\AuthController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Middleware\ActiveAccount;
use App\Http\Middleware\PatientPortal;
use App\Http\Middleware\PracticeContext;
use App\Http\Middleware\StaffIdentity;
use Illuminate\Support\Facades\Route;

require __DIR__.'/privacy.php';

Route::prefix('practice/patients/{patient}/portal')->middleware(['auth', ActiveAccount::class, 'auth.session', StaffIdentity::class, PracticeContext::class])->group(function () {
    Route::get('/', [AccessController::class, 'show'])->name('portal.access');
    Route::post('invitations', [AccessController::class, 'invite'])->middleware('throttle:10,1')->name('portal.invite');
    Route::put('/', [AccessController::class, 'update'])->name('portal.update');
});

Route::prefix('patient')->name('patient.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'show'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('authenticate');
        Route::get('activate/{token}', [AuthController::class, 'activation'])->middleware('throttle:30,1')->name('activate');
        Route::post('activate/{token}', [AuthController::class, 'activate'])->middleware('throttle:6,1')->name('activate.store');
    });
    Route::middleware([PatientPortal::class, 'auth.session'])->group(function () {
        Route::view('help', 'help.patient')->name('help');
        Route::get('/', [PortalController::class, 'home'])->name('home');
        Route::get('plan', [PortalController::class, 'latest'])->name('plan');
        Route::get('plans/{plan}', [PortalController::class, 'show'])->name('plans.show');
        Route::get('progress', [PortalController::class, 'progress'])->name('progress');
        Route::get('plans/{plan}/check-ins', [PortalController::class, 'progress'])->name('checkins');
        Route::post('plans/{plan}/check-ins', [PortalController::class, 'save'])->name('checkins.save');
        Route::get('documents/{document}', [PortalController::class, 'document'])->name('documents.show');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        $account = \App\Http\Controllers\Access\AccountController::class;
        Route::get('account', [$account, 'show'])->name('account.show');
        Route::put('account', [$account, 'update'])->name('account.update');
        Route::put('account/password', [$account, 'password'])->name('account.password');
    });
});
