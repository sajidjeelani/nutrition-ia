<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Access\{MfaController,RecoveryController,VerificationController};
foreach (['identity.password'=>'','patient.password'=>'patient/'] as $name=>$prefix) {
    Route::middleware('guest')->group(function()use($name,$prefix){
        Route::get($prefix.'forgot-password',[RecoveryController::class,'show'])->name($name.'.request');
        Route::post($prefix.'forgot-password',[RecoveryController::class,'send'])->middleware('throttle:5,1,recovery')->name($name.'.email');
        Route::get($prefix.'reset-password/{token}',[RecoveryController::class,'form'])->name($name.'.reset');
        Route::post($prefix.'reset-password',[RecoveryController::class,'reset'])->middleware('throttle:5,1,recovery')->name($name.'.update');
    });
}
Route::get('two-factor-challenge',[MfaController::class,'challenge'])->middleware('guest')->name('identity.challenge.show');
Route::post('two-factor-challenge',[MfaController::class,'verify'])->middleware(['guest','throttle:account-factor'])->name('identity.challenge.store');
Route::middleware(['auth',\App\Http\Middleware\ActiveAccount::class,'auth.session',\App\Http\Middleware\StaffIdentity::class])->prefix('account/security')->name('identity.')->group(function(){
    Route::get('/',[MfaController::class,'show'])->name('mfa.show');
    Route::post('password-confirm',[MfaController::class,'password'])->middleware('throttle:5,1,password.confirm')->name('password.confirm');
    Route::post('enroll',[MfaController::class,'begin'])->middleware('throttle:5,1,mfa.begin')->name('mfa.begin');
    Route::post('confirm',[MfaController::class,'confirm'])->middleware('throttle:5,1,mfa.confirm')->name('mfa.confirm');
    Route::post('acknowledge',[MfaController::class,'acknowledge'])->name('mfa.acknowledge');
    Route::post('change',[MfaController::class,'change'])->middleware('throttle:5,1,mfa.change')->name('mfa.change');
    Route::post('trusted-devices/revoke',[MfaController::class,'revokeDevices'])->middleware('throttle:5,1,mfa.devices')->name('mfa.devices.revoke');
    Route::post('verify-factor',[MfaController::class,'verify'])->middleware('throttle:account-factor')->name('mfa.stepup');
    Route::get('verify-email',[VerificationController::class,'notice'])->name('verify.notice');
    Route::post('verify-email',[VerificationController::class,'send'])->middleware('throttle:3,1,verify.send')->name('verify.send');
    Route::get('verify-email/{id}/{hash}',[VerificationController::class,'fulfill'])->middleware('throttle:10,1,verify.fulfill')->name('verify.fulfill');
});
