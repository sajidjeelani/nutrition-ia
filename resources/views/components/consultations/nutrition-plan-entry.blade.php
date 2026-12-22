@props(['patient'])
<section class="consultation-panel nutrition-plan-entry" data-plan-entry hidden>
    <h3>{{ __('nutrition_plan.title') }}</h3>
    <p>{{ __('nutrition_plan.intro') }}</p>
    <div class="nutrition-plan-options">
        <div><label class="form-label" for="plan-days-{{ $patient['id'] }}">{{ __('nutrition_plan.days') }}</label><select class="form-select" id="plan-days-{{ $patient['id'] }}" data-plan-days>@foreach([1,3,7] as $days)@if($days<=config('nutrition-plan.max_days'))<option value="{{ $days }}">{{ __('nutrition_plan.day_option',['count'=>$days]) }}</option>@endif @endforeach</select></div>
        <div><label class="form-label" for="plan-detail-{{ $patient['id'] }}">{{ __('nutrition_plan.detail') }}</label><select class="form-select" id="plan-detail-{{ $patient['id'] }}" data-plan-detail><option value="simple">{{ __('nutrition_plan.simple') }}</option><option value="detailed">{{ __('nutrition_plan.detailed') }}</option></select></div>
    </div>
    <label class="form-label mt-3" for="plan-instructions-{{ $patient['id'] }}">{{ __('nutrition_plan.instructions') }}</label>
    <textarea class="form-control" id="plan-instructions-{{ $patient['id'] }}" rows="3" maxlength="3000" data-plan-instructions aria-describedby="plan-instructions-hint-{{ $patient['id'] }}"></textarea>
    <p class="small text-muted" id="plan-instructions-hint-{{ $patient['id'] }}">{{ __('nutrition_plan.instructions_hint') }}</p>
    <p class="small text-muted" data-plan-review-required>{{ __('nutrition_plan.review_required') }}</p>
    <button class="btn btn-primary" type="button" data-plan-create disabled>{{ __('nutrition_plan.create') }}</button>
</section>
