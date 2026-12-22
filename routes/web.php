<?php

use App\Http\Middleware\SetLocale;
use App\Http\Controllers\ConsultationPreviewController;
use App\Http\Controllers\AppointmentPreviewController;
use Illuminate\Support\Facades\Route;

Route::get('/up', \App\Http\Controllers\HealthController::class)->name('health');

Route::get('/', function () {
    return redirect()->route('locale.home', ['locale' => config('localization.default')]);
});

Route::prefix('{locale}')
    ->whereIn('locale', array_keys(config('localization.supported')))
    ->middleware(SetLocale::class)
    ->group(function () {
        require __DIR__.'/patient-portal.php';
        Route::prefix('nutritionist')->name('clinical.')->middleware(['auth',\App\Http\Middleware\ActiveAccount::class,'auth.session',\App\Http\Middleware\PracticeContext::class,\App\Http\Middleware\ClinicalContext::class])->group(function () {
            Route::view('help', 'help.practitioner')->name('help');
            $nutrition = \App\Http\Controllers\Clinical\NutritionCalculatorController::class;
            Route::get('nutrition-tools', [$nutrition, 'index'])->name('nutrition.index');
            Route::post('nutrition-tools', [$nutrition, 'index'])->name('nutrition.calculate');
            Route::get('nutrition-tools/foods/{version}/{food}', [$nutrition, 'show'])
                ->where(['version' => '[0-9]{4}', 'food' => '[0-9]{1,16}'])->name('nutrition.food');
            $documents=\App\Http\Controllers\Clinical\StoredDocumentController::class;
            $simpleDocuments=\App\Http\Controllers\Clinical\SimpleDocumentController::class;
            Route::get('consultations/{consultation}/documents',[$simpleDocuments,'index'])->name('documents.index');
            Route::post('consultations/{consultation}/documents/simple',[$simpleDocuments,'save'])->name('documents.simple-save');
            Route::post('consultations/{consultation}/documents/save',[$documents,'save'])->name('documents.save');
            Route::post('consultations/{consultation}/documents/generate',[$documents,'generate'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('documents.generate');
            Route::get('documents/{document}',[$simpleDocuments,'show'])->name('documents.show');
            Route::post('documents/{document}/print-audit',[$documents,'printAudit'])->name('documents.print-audit');
            Route::post('documents/{document}/approve',[$documents,'approve'])->name('documents.approve');
            $literacy=\App\Http\Controllers\Clinical\StoredLiteracyController::class;
            Route::get('materials/{sourceType}/{source}/explanations',[$literacy,'show'])->name('literacy.show');
            Route::post('materials/{sourceType}/{source}/explanations',[$literacy,'save'])->name('literacy.save');
            Route::post('materials/{sourceType}/{source}/explanations/generate',[$literacy,'generate'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('literacy.generate');
            $plans=\App\Http\Controllers\Clinical\StoredPlanController::class;
            Route::get('nutrition-plans/food-search',[$plans,'search'])->middleware('throttle:60,1')->name('plans.food-search');
            Route::get('consultations/{consultation}/nutrition-plans',[$plans,'index'])->name('plans.index');
            Route::get('consultations/{consultation}/nutrition-plans/create',[$plans,'create'])->name('plans.create');
            Route::post('consultations/{consultation}/nutrition-plans/save',[$plans,'save'])->name('plans.save');
            Route::post('consultations/{consultation}/nutrition-plans/composition',[$plans,'composition'])->middleware('throttle:60,1')->name('plans.composition');
            Route::post('consultations/{consultation}/nutrition-plans/generate',[$plans,'generate'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('plans.generate');
            Route::post('consultations/{consultation}/nutrition-plans/from-transcript', [$plans, 'generate'])->middleware('throttle:5,1')->name('plans.transcript.generate');
            Route::post('consultations/{consultation}/nutrition-plans/meal',[$plans,'generate'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('plans.meal');
            Route::get('nutrition-plans/{plan}',[$plans,'show'])->name('plans.show');
            Route::post('nutrition-plans/{plan}/approve',[$plans,'approve'])->name('plans.approve');
            $patients=\App\Http\Controllers\Clinical\PatientController::class;
            $consultations=\App\Http\Controllers\Clinical\ConsultationController::class;
            Route::get('patients',[$patients,'index'])->name('patients.index');
            Route::get('patients/create',[$patients,'create'])->name('patients.create');
            Route::post('patients',[$patients,'store'])->name('patients.store');
            Route::get('patients/{patient}/edit',[$patients,'edit'])->name('patients.edit');
            Route::put('patients/{patient}',[$patients,'update'])->name('patients.update');
            Route::delete('patients/{patient}',[$patients,'destroy'])->name('patients.destroy');
            Route::post('patients/{patient}/archive',[$patients,'archive'])->name('patients.archive');
            Route::get('patients/{patient}',[$patients,'show'])->name('patients.show');
            Route::get('patients/{patient}/consultations/create',[$consultations,'create'])->name('consultations.create');
            Route::post('patients/{patient}/consultations',[$consultations,'store'])->name('consultations.store');
            Route::get('consultations',[$consultations,'index'])->name('consultations.index');
            Route::post('consultations/{consultation}/recording-consent',[\App\Http\Controllers\Clinical\RecordingConsentController::class,'change'])->name('consultations.consent');
            Route::get('consultations/{consultation}/recording-authorisation',[\App\Http\Controllers\Clinical\RecordingConsentController::class,'check'])->name('consultations.recording-authorisation');
            Route::get('consultations/{consultation}/workspace',[$consultations,'workspace'])->name('consultations.workspace');
            Route::post('consultations/{consultation}/save',[$consultations,'save'])->name('consultations.save');
            Route::post('consultations/{consultation}/note/generate', [$consultations, 'generateNote'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('consultations.note.generate');
            Route::post('consultations/{consultation}/note/save', [$consultations, 'saveNote'])->name('consultations.note.save');
            Route::post('consultations/{consultation}/complete',[$consultations,'complete'])->name('consultations.complete');
            Route::post('consultations/{consultation}/analyze',[\App\Http\Controllers\ConsultationScribeController::class,'process'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('consultations.analyze');
            Route::post('consultations/{consultation}/transcribe',[\App\Http\Controllers\ConsultationScribeController::class,'transcribe'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('consultations.transcribe');
            Route::post('consultations/{consultation}/document',[\App\Http\Controllers\ConsultationScribeController::class,'process'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('consultations.document');
            Route::get('consultations/{consultation}',[$consultations,'show'])->name('consultations.show');
        });
        Route::get('development/patients/{patient}/documents/{document}',[\App\Http\Controllers\Clinical\StoredDocumentController::class,'patient'])->middleware([\App\Http\Middleware\LocalPatientPreview::class,'auth',\App\Http\Middleware\ActiveAccount::class,'auth.session',\App\Http\Middleware\PracticeContext::class,\App\Http\Middleware\ClinicalContext::class])->name('clinical.documents.patient');
        Route::prefix('development/patients/{patient}/plans/{plan}')->middleware([\App\Http\Middleware\LocalPatientPreview::class,'auth',\App\Http\Middleware\ActiveAccount::class,'auth.session',\App\Http\Middleware\PracticeContext::class,\App\Http\Middleware\ClinicalContext::class])->group(function(){
            Route::get('/',[\App\Http\Controllers\Clinical\StoredEngagementController::class,'show'])->name('clinical.engagement.show');
            Route::post('/',[\App\Http\Controllers\Clinical\StoredEngagementController::class,'save'])->name('clinical.engagement.save');
        });
        Route::post('/previews/patient-language/generate' , [\App\Http\Controllers\HealthLiteracyController::class,'generate'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('preview.health-literacy.generate');
        // Isolated technical experiment. No connection to patient persistence.
        Route::get('/poc/voice-patient-extraction', [\App\Http\Controllers\Poc\PractitionerVoiceController::class, 'index'])->name('poc.voice-patient.index');
        Route::get('/poc/voice-patient-extraction/lab', [\App\Http\Controllers\Poc\VoicePatientExtractionController::class, 'index'])->name('poc.voice-patient.lab');
        Route::post('/poc/voice-patient-extraction/analyze', [\App\Http\Controllers\Poc\PractitionerVoiceController::class, 'analyze'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('poc.voice-patient.analyze');
        Route::post('/poc/voice-patient-extraction/process', [\App\Http\Controllers\Poc\VoicePatientExtractionController::class, 'process'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('poc.voice-patient.process');

        Route::view('/', 'pages.home')
            ->name('locale.home');
        Route::view('/features', 'pages.features')->name('marketing.features');
        Route::view('/how-it-works', 'pages.how-it-works')->name('marketing.how');
        Route::view('/pricing', 'pages.pricing')->name('marketing.pricing');
        require __DIR__.'/identity.php';
        $login=\App\Http\Controllers\Access\LoginController::class;
        Route::get('login',[$login,'show'])->middleware('guest')->name('marketing.login');
        Route::post('login',[$login,'login'])->middleware('guest')->name('auth.login');
        $activation=\App\Http\Controllers\Access\StaffInvitationController::class;
        Route::get('team/activate/{token}',[$activation,'activation'])->middleware(['guest','throttle:30,1'])->name('team.activate');
        Route::post('team/activate/{token}',[$activation,'accept'])->middleware(['guest','throttle:6,1'])->name('team.activate.store');
        Route::middleware(['auth',\App\Http\Middleware\ActiveAccount::class,'auth.session',\App\Http\Middleware\StaffIdentity::class])->group(function()use($login){
            Route::post('logout',[$login,'logout'])->name('auth.logout');
            Route::get('application',[$login,'home'])->name('access.home');
            $practice=\App\Http\Controllers\Access\PracticeController::class;
            Route::get('practice/choose',[$practice,'choose'])->name('practice.choose');
            Route::post('practice/choose',[$practice,'select'])->name('practice.select');
            Route::middleware(\App\Http\Middleware\PracticeContext::class)->group(function()use($practice){
                Route::get('practice/security',[\App\Http\Controllers\Access\SecurityActivityController::class,'index'])->name('practice.security');
                Route::get('practice/settings',[$practice,'settings'])->name('practice.settings');
                Route::put('practice/settings',[$practice,'update'])->name('practice.update');
                $team=\App\Http\Controllers\Access\TeamController::class;
                Route::get('practice/team',[$team,'index'])->name('team.index');
                Route::post('practice/team',[$team,'create'])->name('team.create');
                Route::put('practice/team/{membership}',[$team,'update'])->name('team.update');
                $invite=\App\Http\Controllers\Access\StaffInvitationController::class;
                Route::post('practice/team/invitations',[$invite,'store'])->middleware('throttle:team-invitations')->name('team.invitations.store');
                Route::post('practice/team/invitations/{invitation}/revoke',[$invite,'revoke'])->name('team.invitations.revoke');
                Route::post('practice/team/invitations/{invitation}/reissue',[$invite,'reissue'])->middleware('throttle:team-invitations')->name('team.invitations.reissue');
            });
            $account=\App\Http\Controllers\Access\AccountController::class;
            Route::get('account',[$account,'show'])->name('account.show');
            Route::put('account',[$account,'update'])->name('account.update');
            Route::put('account/password',[$account,'password'])->name('account.password');
        });
        Route::view('/ui-kit', 'pages.ui-kit')->name('ui-kit');
        Route::view('/previews/public', 'pages.previews.public')->name('preview.public');
        Route::view('/previews/nutritionist', 'pages.previews.nutritionist')->name('preview.nutritionist');
        Route::prefix('/previews/nutritionist/appointments')->name('preview.appointments.')->group(function () {
            Route::get('/', [AppointmentPreviewController::class, 'index'])->name('index');
            Route::get('/create', [AppointmentPreviewController::class, 'create'])->name('create');
            Route::get('/{fixture}/edit', [AppointmentPreviewController::class, 'page'])->name('edit');
            Route::get('/{fixture}', [AppointmentPreviewController::class, 'page'])->name('show');
        });
        Route::prefix('/previews/nutritionist/consultations')->name('preview.consultations.')->group(function () {
            Route::post('/{fixture}/clinical-documents', [\App\Http\Controllers\ClinicalDocumentController::class, 'generate'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('clinical-documents');
            Route::post('/{fixture}/nutrition-plan', [\App\Http\Controllers\NutritionPlanController::class, 'generate'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('nutrition-plan');
            Route::post('/{fixture}/nutrition-plan/meal', [\App\Http\Controllers\NutritionPlanController::class, 'generate'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('nutrition-meal');
            Route::get('/', [ConsultationPreviewController::class, 'index'])->name('index');
            Route::get('/create', [ConsultationPreviewController::class, 'create'])->name('create');
            Route::post('/{fixture}/analyze', [\App\Http\Controllers\ConsultationScribeController::class, 'process'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('analyze');
            Route::post('/{fixture}/document', [\App\Http\Controllers\ConsultationScribeController::class, 'process'])->middleware([\App\Http\Middleware\AiAvailable::class, 'throttle:5,1'])->name('document');
            Route::get('/{fixture}/workspace', [ConsultationPreviewController::class, 'page'])->name('workspace');
            Route::get('/{fixture}/review', [ConsultationPreviewController::class, 'page'])->name('review');
            Route::get('/{fixture}', [ConsultationPreviewController::class, 'page'])->name('show');
        });
        Route::prefix('/previews/nutritionist/patients')->name('preview.patients.')->group(function () {
            // Static UI fixtures only; no model binding or persistence.
            $ids = array_column(config('patient-preview.patients'), 'id');
            Route::get('/', fn () => view('pages.patients.index', ['patients' => config('patient-preview.patients')]))->name('index');
            Route::view('/create', 'pages.patients.form', ['mode' => 'create', 'patient' => null])->name('create');
            Route::get('/{patient}/edit', function (string $locale, string $patient) {
                return view('pages.patients.form', ['mode' => 'edit', 'patient' => collect(config('patient-preview.patients'))->firstWhere('id', $patient)]);
            })->whereIn('patient', $ids)->name('edit');
            Route::get('/{patient}', function (string $locale, string $patient) {
                return view('pages.patients.show', ['patient' => collect(config('patient-preview.patients'))->firstWhere('id', $patient)]);
            })->whereIn('patient', $ids)->name('show');
        });
        Route::get('/previews/patient/plan', function () {
            $sample = __('engagement.fixture');
            $meal = ['meal_type'=>'breakfast','title'=>$sample['breakfast'],'description'=>$sample['description'],
                'ingredients'=>[['name'=>$sample['oats'],'amount'=>null,'unit'=>null],['name'=>$sample['yogurt'],'amount'=>null,'unit'=>null]],
                'portion_guidance'=>null,'preparation_steps'=>explode("\n", $sample['preparation']),'notes'=>null];
            $plan = ['plan_title'=>$sample['title'],'plan_summary'=>$sample['summary'],'primary_goals'=>$sample['goals'],
                'follow_up'=>$sample['follow_up'],'education_text'=>__('health_literacy.sample'),'preferred_language'=>app()->getLocale(),'meal_days'=>[['day'=>1,'meals'=>[$meal]],['day'=>2,'meals'=>[array_replace($meal,['title'=>$sample['second'],'description'=>$sample['second_description']])]]]];
            return response()->view('pages.previews.patient-plan', ['plan'=>$plan])->header('Cache-Control', 'no-store, private');
        })->name('preview.patient.plan');
        Route::view('/previews/patient', 'pages.previews.patient')->name('preview.patient');
        Route::view('/previews/super-admin', 'pages.previews.super-admin')->name('preview.super-admin');
    });
