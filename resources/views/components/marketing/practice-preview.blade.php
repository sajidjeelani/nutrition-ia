@props(['type' => 'patient'])
@php($titleKey = $type === 'review' ? 'review' : ($type === 'followup' ? 'followup' : $type))
<x-marketing.mockup-frame :title="__('marketing_pages.mock.'.$titleKey.'_title')" :icon="in_array($type, ['calendar', 'followup']) ? 'calendar' : ($type === 'patient' ? 'users' : 'notes')">
@switch($type)
    @case('setup')
        <div class="marketing-profile-heading"><span class="marketing-icon-tile"><x-marketing.icon name="leaf" /></span><div><strong>{{ __('marketing_pages.mock.practice') }}</strong><span>{{ __('marketing.development') }}</span></div></div>
        <dl class="marketing-profile-fields">@foreach(__('marketing_pages.mock.setup_rows') as $field)<div><dt>{{ $field['label'] }}</dt><dd>{{ $field['value'] }}</dd></div>@endforeach</dl>
        @break
    @case('patient')
        <div class="marketing-profile-heading"><x-ui.avatar :name="__('marketing_pages.mock.patient_name')" /><div><strong>{{ __('marketing_pages.mock.patient_name') }}</strong><span>{{ __('marketing_pages.mock.patient_subtitle') }}</span></div></div>
        <div class="marketing-profile-tabs" aria-hidden="true">@foreach(__('marketing_pages.mock.patient_tabs') as $tab)<span>{{ $tab }}</span>@endforeach</div>
        <dl class="marketing-profile-fields">@foreach(__('marketing_pages.mock.patient_rows') as $field)<div><dt>{{ $field['label'] }}</dt><dd>{{ $field['value'] }}</dd></div>@endforeach</dl>
        <div class="marketing-mock-history"><h3>{{ __('marketing_pages.mock.history') }}</h3>@foreach(__('marketing_pages.mock.history_items') as $item)<span><i aria-hidden="true"></i>{{ $item }}</span>@endforeach</div>
        @break
    @case('calendar')
        <div class="marketing-calendar-top"><strong>{{ __('marketing_pages.mock.week') }}</strong><x-marketing.icon name="calendar" /></div>
        <div class="marketing-calendar-grid" aria-hidden="true">@foreach(__('marketing_pages.mock.days') as $day)<span class="{{ $loop->index === 2 ? 'is-current' : '' }}">{{ $day }}<b>{{ 16 + $loop->index }}</b></span>@endforeach</div>
        <div class="marketing-calendar-agenda">@foreach(__('marketing_pages.mock.slots') as $slot)<div><time>{{ $slot['time'] }}</time><span><strong>{{ $slot['name'] }}</strong><small>{{ $slot['type'] }}</small></span><x-marketing.icon name="check" /></div>@endforeach</div>
        <div class="marketing-mock-callout"><x-marketing.icon name="notes" /><span>{{ __('marketing_pages.mock.task') }}</span></div>
        @break
    @case('notes')
        <span class="marketing-note-state">{{ __('marketing_pages.mock.draft') }}</span><p class="marketing-mock-meta">{{ __('marketing_pages.mock.note_formats') }}</p>
        <dl class="marketing-clinical-note">@foreach(__('marketing_pages.mock.note_sections') as $field)<div><dt>{{ $field['label'] }}</dt><dd>{{ $field['value'] }}</dd></div>@endforeach</dl>
        @break
    @case('review')
        <div class="marketing-review-grid"><div><span class="marketing-note-state">{{ __('marketing_pages.mock.draft') }}</span><p><del>{{ __('marketing_pages.mock.draft_quote') }}</del></p></div><div><span class="marketing-note-state marketing-note-state--review">{{ __('marketing_pages.mock.reviewed') }}</span><p>{{ __('marketing_pages.mock.correction') }}</p></div></div>
        <p class="marketing-review-explanation">{{ __('marketing_pages.mock.correction_reason') }}</p>
        <div class="marketing-mock-callout"><x-marketing.icon name="check" /><span>{{ __('marketing_pages.mock.review_rule') }}</span></div><p class="marketing-mock-meta mb-0">{{ __('marketing_pages.mock.no_auto') }}</p>
        @break
    @case('plan')
        <div class="marketing-profile-heading"><span class="marketing-icon-tile"><x-marketing.icon name="leaf" /></span><div><strong>{{ __('marketing_pages.mock.patient_name') }}</strong><span>{{ __('marketing_pages.mock.revision') }}</span></div></div>
        <ol class="marketing-plan-preview">@foreach(__('marketing_pages.mock.plan_items') as $item)<li><span>{{ $loop->iteration }}</span>{{ $item }}</li>@endforeach</ol>
        <div class="marketing-mock-callout"><x-marketing.icon name="check" /><span>{{ __('marketing_pages.mock.approval') }}</span></div>
        @break
    @case('documents')
        <div class="marketing-document-list">@foreach(__('marketing_pages.mock.document_items') as $document)<div><span class="marketing-icon-tile"><x-marketing.icon name="file" /></span><div><strong>{{ $document['name'] }}</strong><span>{{ $document['type'] }}</span></div></div>@endforeach</div>
        <div class="marketing-mock-callout"><x-marketing.icon name="users" /><span>{{ __('marketing_pages.mock.approval') }}</span></div>
        @break
    @case('followup')
        <div class="marketing-next-visit"><x-marketing.icon name="calendar" /><div><span>{{ __('marketing_pages.mock.next_visit') }}</span><strong>{{ __('marketing_pages.mock.next_visit_value') }}</strong></div></div>
        <ul class="marketing-followup-list">@foreach(__('marketing_pages.mock.followup_items') as $task)<li><x-marketing.icon name="check" />{{ $task }}</li>@endforeach</ul>
        <div class="marketing-patient-summary"><strong>{{ __('marketing_pages.mock.patient_summary') }}</strong><p>{{ __('marketing_pages.mock.patient_summary_copy') }}</p></div>
        @break
@endswitch
</x-marketing.mockup-frame>

