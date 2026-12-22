<template data-match-template>
    <div class="nutrition-ingredient-match">
        <div class="border rounded-3 p-3 mt-2">
            <label class="form-label d-block">{{ __('plan_nutrition.amount_text') }}<input type="text" class="form-control mt-1" maxlength="120" data-match-amount></label>
            <div class="d-flex flex-wrap align-items-end gap-2">
                <label class="form-label mb-0 flex-grow-1">{{ __('plan_nutrition.query') }}<input type="search" class="form-control mt-1" maxlength="100" data-match-query></label>
                <button type="button" class="btn btn-outline-primary" data-match-search>{{ __('plan_nutrition.search') }}</button>
            </div>
            <p class="small text-secondary mt-2 mb-1" role="status" data-match-search-status></p>
            <ul class="list-unstyled mb-2" data-match-results></ul>
            <p class="fw-semibold mb-1" role="status" data-match-state></p>
            <p class="small text-break mb-2" data-match-name></p>
            <div data-match-selected hidden>
                <label class="form-label d-block">{{ __('plan_nutrition.grams') }}<input type="text" class="form-control mt-1" inputmode="decimal" maxlength="8" data-match-grams></label>
                <p class="small text-secondary mb-2">{{ __('plan_nutrition.grams_help') }}</p>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-match-remove>{{ __('plan_nutrition.remove') }}</button>
            </div>
        </div>
    </div>
</template>
