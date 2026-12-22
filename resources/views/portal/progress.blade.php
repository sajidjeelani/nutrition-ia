@extends('portal.layout')
@section('portal-content')
<div class="portal-heading">
    <h1>{{ __('portal.progress') }}</h1>
    <p>{{ __('portal.progress_copy') }}</p>
</div>

<form method="get" class="d-flex gap-3 align-items-end flex-wrap mb-4">
    <div>
        <label for="checkin-date" class="form-label">{{ __('stored_plan.date') }}</label>
        <input type="date" class="form-control" id="checkin-date" name="date" value="{{ $date }}" min="{{ $start }}" max="{{ $lastDate }}" required>
    </div>
    <button class="btn btn-outline-primary">{{ __('stored_plan.load_date') }}</button>
</form>

<form method="post" action="{{ route('patient.checkins.save', ['locale' => app()->getLocale(), 'plan' => $planId]) }}" data-access-form>
    @csrf
    <input type="hidden" name="date" value="{{ $date }}">

    <h2 class="mb-3">{{ __('engagement.today') }}</h2>
    @php($mealTypes = __('nutrition_plan.meal_types'))
    @forelse($mealEntries as $index => $entry)
        <section class="card p-4 mb-4 portal-checkin-card">
            <h3 class="h5 mb-1">{{ $mealTypes[$entry['type'] ?? ''] ?? __('nutrition_plan.meal_type') }}</h3>
            @if($entry['title'] !== '')<p class="portal-checkin-food">{{ $entry['title'] }}</p>@endif
            <input type="hidden" name="meals[{{ $index }}][id]" value="{{ $entry['id'] }}">
            <label for="meals-status-{{ $index }}" class="form-label">{{ __('engagement.meal_status') }}</label>
            <select class="form-select mb-3" id="meals-status-{{ $index }}" name="meals[{{ $index }}][status]">
                @foreach(__('engagement.meal_statuses') as $value => $label)
                    <option value="{{ $value }}" @selected(old('meals.'.$index.'.status', $entry['checkin']?->status ?? 'not_yet') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label for="meals-note-{{ $index }}" class="form-label">{{ __('stored_plan.comment') }}</label>
            <textarea class="form-control" rows="2" maxlength="500" id="meals-note-{{ $index }}" name="meals[{{ $index }}][note]">{{ old('meals.'.$index.'.note', $entry['checkin']?->note) }}</textarea>
        </section>
    @empty
        <p>{{ __('engagement.no_meals') }}</p>
    @endforelse

    <h2 class="mb-3">{{ __('engagement.goals') }}</h2>
    @forelse($goalEntries as $index => $entry)
        <section class="card p-4 mb-4 portal-checkin-card">
            <h3 class="h5 portal-checkin-goal">{{ $entry['title'] }}</h3>
            <input type="hidden" name="goals[{{ $index }}][id]" value="{{ $entry['id'] }}">
            <label for="goals-status-{{ $index }}" class="form-label">{{ __('engagement.goal_status') }}</label>
            <select class="form-select mb-3" id="goals-status-{{ $index }}" name="goals[{{ $index }}][status]">
                @foreach(__('engagement.goal_statuses') as $value => $label)
                    <option value="{{ $value }}" @selected(old('goals.'.$index.'.status', $entry['checkin']?->status ?? 'unmarked') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label for="goals-note-{{ $index }}" class="form-label">{{ __('stored_plan.comment') }}</label>
            <textarea class="form-control" rows="2" maxlength="500" id="goals-note-{{ $index }}" name="goals[{{ $index }}][note]">{{ old('goals.'.$index.'.note', $entry['checkin']?->note) }}</textarea>
        </section>
    @empty
        <p>{{ __('engagement.no_goals') }}</p>
    @endforelse

    <section class="card p-4 mb-4 portal-checkin-card">
        <h2>{{ __('engagement.daily') }}</h2>
        <label class="form-label" for="daily-status">{{ __('engagement.daily_question') }}</label>
        <select class="form-select mb-3" id="daily-status" name="daily[status]">
            @foreach(__('engagement.daily_statuses') as $value => $label)
                <option value="{{ $value }}" @selected(old('daily.status', $daily?->status ?? 'unmarked') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <label class="form-label" for="daily-note">{{ __('stored_plan.comment') }}</label>
        <textarea id="daily-note" class="form-control" rows="3" name="daily[note]" maxlength="500">{{ old('daily.note', $daily?->note) }}</textarea>
    </section>

    <p class="small text-secondary">{{ __('portal.explicit_save') }}</p>
    <button class="btn btn-primary" data-access-submit>{{ __('stored_plan.checkins_save') }}</button>
</form>
@endsection
