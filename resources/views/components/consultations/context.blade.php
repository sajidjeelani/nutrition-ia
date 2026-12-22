@props(['patient', 'consultation' => null])
<aside {{ $attributes->class(['consultation-context']) }} aria-label="{{ __('consultations.context') }}">
    <p class="consultation-overline">{{ __('consultations.context') }}</p>
    <x-ui.avatar :name="$patient['first_name'].' '.$patient['last_name']" />
    <h2>{{ $patient['first_name'] }} {{ $patient['last_name'] }}</h2>
    <a class="consultation-profile-link" href="{{ route('preview.patients.show', ['locale' => app()->getLocale(), 'patient' => $patient['id']]) }}">{{ __('consultations.profile') }} <span aria-hidden="true">↗</span></a>
    @if($consultation)<div class="consultation-context-meta"><x-ui.badge variant="navy" data-context-type>{{ __('consultations.types.'.$consultation['type']) }}</x-ui.badge><span data-context-mode>{{ __('consultations.modes.'.$consultation['mode']) }}</span><span data-context-date><x-patients.date :value="$consultation['date']" /></span></div>@endif
    <dl><dt>{{ __('consultations.goals') }}</dt><dd>{{ __('patients.mock.goals') }}</dd><dt>{{ __('consultations.preferences') }}</dt><dd>{{ __('patients.mock.preferences') }}</dd><dt>{{ __('consultations.previous_visit') }}</dt><dd><x-patients.date :value="$patient['last_consultation']" /><p>{{ __('consultations.previous_copy') }}</p></dd></dl>
    <div class="consultation-allergy"><x-ui.icon name="file" /><strong>{{ __('consultations.allergies') }}</strong><p>{{ __('consultations.allergy_copy') }}</p></div>
</aside>
