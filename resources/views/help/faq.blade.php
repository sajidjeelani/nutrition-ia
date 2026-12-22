@php($sections = __('help.'.$audience.'.sections'))
<div class="help-page">
    <header class="help-intro">
        <p class="eyebrow mb-2">{{ __('help.eyebrow') }}</p>
        <h1>{{ __('help.'.$audience.'.heading') }}</h1>
        <p class="help-intro__copy">{{ __('help.'.$audience.'.intro') }}</p>
    </header>

    <div class="help-layout">
        <nav class="help-index" aria-label="{{ __('help.sections_label') }}">
            <strong>{{ __('help.on_this_page') }}</strong>
            @foreach($sections as $sectionIndex => $section)
                <a href="#help-section-{{ $sectionIndex }}">{{ $section['title'] }}</a>
            @endforeach
        </nav>

        <div class="help-content">
            @foreach($sections as $sectionIndex => $section)
                <section class="help-section" id="help-section-{{ $sectionIndex }}" aria-labelledby="help-section-title-{{ $sectionIndex }}">
                    <div class="help-section__heading"><span aria-hidden="true">{{ str_pad($sectionIndex + 1, 2, '0', STR_PAD_LEFT) }}</span><h2 id="help-section-title-{{ $sectionIndex }}">{{ $section['title'] }}</h2></div>
                    <div class="accordion accordion-flush" id="help-accordion-{{ $sectionIndex }}">
                        @foreach($section['items'] as $itemIndex => $item)
                            <div class="accordion-item">
                                <h3 class="accordion-header" id="help-question-{{ $sectionIndex }}-{{ $itemIndex }}">
                                    <button class="accordion-button {{ $itemIndex === 0 ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#help-answer-{{ $sectionIndex }}-{{ $itemIndex }}" aria-expanded="{{ $itemIndex === 0 ? 'true' : 'false' }}" aria-controls="help-answer-{{ $sectionIndex }}-{{ $itemIndex }}">{{ $item['question'] }}</button>
                                </h3>
                                <div id="help-answer-{{ $sectionIndex }}-{{ $itemIndex }}" class="accordion-collapse collapse {{ $itemIndex === 0 ? 'show' : '' }}" aria-labelledby="help-question-{{ $sectionIndex }}-{{ $itemIndex }}" data-bs-parent="#help-accordion-{{ $sectionIndex }}">
                                    <div class="accordion-body">
                                        <p class="mb-0">{{ $item['answer'] }}</p>
                                        @if(isset($item['route']))<a class="help-answer-link" href="{{ route($item['route'], ['locale' => app()->getLocale()]) }}">{{ $item['link'] }} <span aria-hidden="true">→</span></a>@endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</div>
