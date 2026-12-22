@props(['patient', 'consultation', 'persisted'=>false])
<section id="plan-view-{{ $patient['id'] }}" data-nutrition-plan data-plan-view hidden data-patient-name="{{ $patient['first_name'].' '.$patient['last_name'] }}" data-generate-url="{{ ($persisted?route('clinical.plans.generate',['locale'=>app()->getLocale(),'consultation'=>$consultation['id']]):route('preview.consultations.nutrition-plan',['locale'=>app()->getLocale(),'fixture'=>$consultation['id']])) }}" data-meal-url="{{ ($persisted?route('clinical.plans.meal',['locale'=>app()->getLocale(),'consultation'=>$consultation['id']]):route('preview.consultations.nutrition-meal',['locale'=>app()->getLocale(),'fixture'=>$consultation['id']])) }}" data-plan-config="{{ json_encode(['labels'=>__('nutrition_plan'),'maxDays'=>config('nutrition-plan.max_days'),'maxMeals'=>config('nutrition-plan.max_meals_per_day'),'maxIngredients'=>config('nutrition-plan.max_ingredients_per_meal'),'timeoutMs'=>(config('voice-poc.timeout')+20)*1000],JSON_UNESCAPED_UNICODE) }}">
    <header class="nutrition-plan-heading"><div><p class="consultation-overline">{{ __('nutrition_plan.patient') }} · {{ $patient['first_name'].' '.$patient['last_name'] }}</p><h2 tabindex="-1" data-plan-heading>{{ __('nutrition_plan.title') }}</h2></div><div class="d-flex flex-wrap gap-2"><button class="btn btn-outline-primary" type="button" data-plan-back>{{ __('nutrition_plan.back') }}</button><button class="btn btn-outline-primary" type="button" data-plan-regenerate>{{ __('nutrition_plan.regenerate') }}</button></div></header>
    <p class="consultation-draft-alert">{{ __($persisted?'stored_plan.draft_notice':'nutrition_plan.draft_notice') }}</p>
    <p class="alert alert-warning" data-plan-stale hidden>{{ __('nutrition_plan.stale') }}</p>
    <p class="alert alert-danger" role="alert" data-plan-error hidden></p>
    <p role="status" aria-live="polite" class="nutrition-plan-status" data-plan-status></p>
    <fieldset class="nutrition-plan-editor" data-plan-editor><legend class="visually-hidden">{{ __('nutrition_plan.title') }}</legend>
        <section class="consultation-panel nutrition-plan-overview" data-plan-overview>
            @foreach(__('nutrition_plan.fields') as $field=>$label)<div><label class="form-label" data-plan-top-label="{{ $field }}">{{ $label }}</label>@if($field==='plan_title')<input class="form-control" maxlength="180" data-plan-top="{{ $field }}">@else<textarea class="form-control" rows="2" maxlength="2500" data-plan-top="{{ $field }}"></textarea>@endif</div>@endforeach
        </section>
        <label class="form-check nutrition-patient-note-visibility"><input class="form-check-input" type="checkbox" data-patient-notes-visible> {{ __('nutrition_plan.patient_preview.share_notes') }}</label>
        <div data-plan-days-list></div>
        {{ $slot ?? '' }}
        <p class="alert alert-info" data-plan-empty hidden>{{ __('nutrition_plan.empty') }}</p>
        <p class="small text-muted">{{ __('nutrition_plan.safety') }}</p>
        <footer class="nutrition-plan-approval">
            @unless($persisted)
                <span role="status" aria-live="polite" data-plan-review-count></span>
            @endunless
            <button class="btn btn-primary" type="button" data-plan-approve @unless($persisted) disabled @endunless>{{ __('nutrition_plan.approve') }}</button>
        </footer>
    </fieldset>
    <p class="alert alert-info mt-3" role="status" data-plan-approval hidden>{{ __('nutrition_plan.approval') }}</p>
    <button class="btn btn-primary mb-3" type="button" data-patient-preview-open hidden>{{ __('nutrition_plan.patient_preview.open') }}</button>
    <button class="btn btn-outline-primary mb-3" type="button" data-patient-engagement-open hidden>{{ __('engagement.open') }}</button>
    <div data-plan-literacy hidden><x-health-literacy.editor /></div>
    <section data-patient-engagement-shell hidden>
        <button class="btn btn-outline-primary mb-3" type="button" data-patient-preview-edit>{{ __('nutrition_plan.patient_preview.edit') }}</button>
        <x-nutrition-plan.engagement :patient-name="$patient['first_name'].' '.$patient['last_name']" />
    </section>
    <section data-patient-preview-shell hidden>
        <div class="patient-preview-tools"><div class="d-flex flex-wrap gap-2"><button class="btn btn-outline-primary" type="button" data-patient-preview-edit>{{ __('nutrition_plan.patient_preview.edit') }}</button><button class="btn btn-primary" type="button" data-patient-preview-print>{{ __('nutrition_plan.patient_preview.print') }}</button></div></div>
        <x-nutrition-plan.patient-preview />
    </section>
    <template data-plan-day-template><section class="nutrition-plan-day"><header><h3 data-plan-day-title></h3><button class="btn btn-outline-primary" type="button" data-plan-add>{{ __('nutrition_plan.add_meal') }}</button></header><div class="nutrition-plan-meals" data-plan-meals></div></section></template>
    <template data-plan-meal-template><article class="nutrition-meal-card" data-plan-meal>
        @if($persisted)<details class="nutrition-meal-details"><summary><span data-meal-heading></span><span class="badge rounded-pill" data-meal-state></span><x-ui.icon name="chevron-down" class="nutrition-meal-chevron" /></summary><div class="nutrition-meal-body">@else<header><h4 data-meal-heading></h4><span class="badge rounded-pill" data-meal-state></span></header>@endif
        <div class="nutrition-plan-options"><div><label class="form-label" data-meal-label="meal_type">{{ __('nutrition_plan.meal_type') }}</label><select class="form-select" data-meal-field="meal_type">@foreach(__('nutrition_plan.meal_types') as $type=>$label)<option value="{{ $type }}">{{ $label }}</option>@endforeach</select></div><div><label class="form-label" data-meal-label="title">{{ __('nutrition_plan.meal_title') }}</label><input class="form-control" data-meal-field="title" maxlength="180"></div></div>
        @foreach(['description','portion_guidance','preparation_steps','notes'] as $field)<div class="mt-3"><label class="form-label" data-meal-label="{{ $field }}">{{ __('nutrition_plan.'.$field) }}</label><textarea class="form-control" rows="2" maxlength="{{ $field==='portion_guidance'?1000:2500 }}" data-meal-field="{{ $field }}"></textarea>@if($field==='preparation_steps')<small>{{ __('nutrition_plan.steps_hint') }}</small>@endif</div>@endforeach
        <section class="nutrition-meal-ingredients"><h5>{{ __('nutrition_plan.ingredients') }}</h5><div data-meal-ingredients></div><button class="btn btn-outline-primary btn-sm" type="button" data-ingredient-add>{{ __('nutrition_plan.add_ingredient') }}</button></section>
        @unless($persisted)<p class="nutrition-plan-numbers">{{ __('nutrition_plan.nutrition_pending') }}</p>@endunless
        <details class="nutrition-meal-evidence"><summary>{{ __('nutrition_plan.why') }}</summary><ul data-meal-evidence></ul></details>
        <ul class="nutrition-meal-warnings" data-meal-warnings></ul>
        <footer>@unless($persisted)<div class="nutrition-meal-review"><label><input class="form-check-input" type="checkbox" data-meal-reviewed> {{ __('nutrition_plan.reviewed') }}</label><label><input class="form-check-input" type="checkbox" data-meal-needs-changes> {{ __('nutrition_plan.needs_changes') }}</label></div>@endunless<div class="nutrition-meal-actions"><button class="btn btn-outline-primary btn-sm" type="button" data-meal-regenerate>{{ __('nutrition_plan.regenerate_meal') }}</button><button class="btn btn-outline-primary btn-sm" type="button" data-meal-duplicate>{{ __('nutrition_plan.duplicate_meal') }}</button><button class="btn btn-outline-danger btn-sm" type="button" data-meal-remove>{{ __('nutrition_plan.remove_meal') }}</button></div></footer>
        @if($persisted)</div></details>@endif
    </article></template>
    <template data-plan-ingredient-template><div class="nutrition-ingredient"><div><label class="form-label" data-ingredient-label="name">{{ __('nutrition_plan.ingredient') }}</label><input class="form-control" data-ingredient-field="name" maxlength="120" required></div><div><label class="form-label" data-ingredient-label="amount">{{ __('nutrition_plan.amount') }}</label><input class="form-control" type="number" min="0.01" max="10000" step="any" data-ingredient-field="amount"></div><div><label class="form-label" data-ingredient-label="unit">{{ __('nutrition_plan.unit') }}</label><select class="form-select" data-ingredient-field="unit"><option value="">{{ __('nutrition_plan.unspecified') }}</option>@foreach(__('nutrition_plan.units') as $unit=>$label)<option value="{{ $unit }}">{{ $label }}</option>@endforeach</select></div><button class="btn btn-outline-danger btn-sm" type="button" data-ingredient-remove>{{ __('nutrition_plan.remove_ingredient') }}</button></div></template>
</section>
