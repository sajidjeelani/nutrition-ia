<div {{ $attributes->class(['marketing-dashboard']) }} role="group" aria-label="{{ __('marketing.dashboard_label') }}">
    <div class="marketing-dashboard__chrome"><span aria-hidden="true"><i></i><i></i><i></i></span><span>{{ __('marketing.sample') }}</span><x-marketing.icon name="leaf" /></div>
    <div class="marketing-dashboard__shell">
        <div class="marketing-dashboard__sidebar" aria-hidden="true">
            <span class="brand">@include('partials.brand')</span>
            @foreach(['overview' => 'chart', 'patients' => 'users', 'appointments' => 'calendar', 'notes' => 'notes', 'plans' => 'leaf', 'documents' => 'file'] as $key => $icon)
                <span class="{{ $loop->first ? 'is-active' : '' }}"><x-marketing.icon :name="$icon" />{{ __('marketing.'.$key) }}</span>
            @endforeach
            <div class="marketing-dashboard__profile"><x-ui.avatar :name="__('marketing.practitioner')" size="sm" /><span>{{ __('marketing.practitioner') }}</span></div>
        </div>
        <div class="marketing-dashboard__main">
            <div class="marketing-dashboard__heading"><div><span>{{ __('marketing.today') }}</span><h3>{{ __('marketing.greeting') }}</h3><p>{{ __('marketing.dashboard_intro') }}</p></div><span class="marketing-mini-label">{{ __('marketing.sample_short') }}</span></div>
            <div class="marketing-dashboard__stats">
                @foreach([['patients', '128', 'users'], ['appointments', '06', 'calendar'], ['notes', '03', 'notes'], ['followups', '12', 'check']] as [$key, $value, $icon])
                    <div><x-marketing.icon :name="$icon" /><span>{{ __('marketing.stat_'.$key) }}</span><strong>{{ $value }}</strong></div>
                @endforeach
            </div>
            <div class="marketing-dashboard__columns">
                <div class="marketing-dashboard__panel"><h4>{{ __('marketing.agenda') }}</h4>
                    <div class="marketing-agenda">
                        @foreach(__('marketing.sample_people') as $person)
                            <div><x-ui.avatar :name="$person['name']" size="sm" :tone="$loop->index === 1 ? 'sand' : 'teal'" /><div><strong>{{ $person['name'] }}</strong><span>{{ $person['visit'] }}</span></div><time>{{ $person['time'] }}</time><span class="marketing-agenda__status {{ $loop->index === 1 ? 'is-pending' : '' }}">{{ $person['status'] }}</span></div>
                        @endforeach
                    </div>
                    <div class="marketing-dashboard__activity"><x-marketing.icon name="check" /><div><strong>{{ __('marketing.activity') }}</strong><span>{{ __('marketing.activity_copy') }}</span></div></div>
                </div>
                <div class="marketing-dashboard__panel marketing-dashboard__note"><div><x-marketing.icon name="spark" /><span>{{ __('marketing.note_preview') }}</span></div><p>{{ __('marketing.note_preview_caption') }}</p><span class="marketing-mini-label">{{ __('marketing.note_preview_tag') }}</span><h4>{{ __('marketing.note_goals') }}</h4><p>{{ __('marketing.note_goals_copy') }}</p><div class="marketing-dashboard__next"><strong>{{ __('marketing.upcoming') }}</strong><span>{{ __('marketing.upcoming_copy') }}</span></div></div>
            </div>
        </div>
    </div>
</div>

