@props(['compact' => false])
<div {{ $attributes->class(['marketing-assistant', 'marketing-assistant--compact' => $compact]) }} role="group" aria-label="{{ __('marketing.assistant_label') }}">
    <div class="marketing-assistant__chrome"><span class="brand">@include('partials.brand')</span><span>{{ __('marketing.assistant_workspace') }}</span><span class="marketing-window-dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
    <div class="marketing-assistant__header"><x-ui.avatar :name="__('marketing.patient')" size="sm" /><div><strong>{{ __('marketing.assistant_title') }}</strong><span>{{ __('marketing.assistant_subtitle') }}</span></div><span class="marketing-mini-label">{{ __('marketing.sample_short') }}</span></div>
    @unless($compact)<div class="marketing-assistant__tabs" aria-hidden="true"><span><x-marketing.icon name="wave" />{{ __('marketing.audio') }}</span><span><x-marketing.icon name="notes" />{{ __('marketing.structured') }}</span></div>@endunless
    <div class="marketing-consent"><x-marketing.icon name="check" />{{ __('marketing.consent') }}</div>
    <div class="marketing-audio"><div><span class="marketing-audio__mic"><x-marketing.icon name="mic" /></span><strong>{{ __('marketing.audio') }}</strong><span>{{ __('marketing.audio_duration') }}</span></div><div class="marketing-wave" aria-hidden="true">@foreach([22,42,30,60,44,76,56,90,62,38,70,95,54,78,34,66,88,48,72,30,52,82,46,64,92,56,34,70,50,26,40,58,32,68] as $height)<i style="--wave-height: {{ $height }}%"></i>@endforeach</div><small>{{ __('marketing.audio_caption') }}</small></div>
    @unless($compact)<div class="marketing-transcript"><span>{{ __('marketing.transcript') }}</span><p>{{ __('marketing.transcript_copy') }}</p></div>@endunless
    <div class="marketing-note"><div class="marketing-note__heading"><span><x-marketing.icon name="notes" />{{ __('marketing.structured') }}</span><span>{{ __('marketing.draft') }}</span></div>
        @foreach($compact ? ['goals'] : ['context', 'goals', 'followup'] as $part)
            <div class="marketing-note__row"><strong>{{ __('marketing.note_'.$part) }}</strong><p>{{ __('marketing.note_'.$part.'_copy') }}</p></div>
        @endforeach
    </div>
    @unless($compact)<div class="marketing-assistant__review"><x-marketing.icon name="check" /><span>{{ __('marketing.review') }}</span></div>@endunless
</div>

