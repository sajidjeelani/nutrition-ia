@props(['id', 'items', 'title' => null])
<section class="marketing-section marketing-faq" aria-labelledby="{{ $id }}-heading"><div class="container marketing-faq__grid"><div><p class="marketing-eyebrow">{{ __('marketing_pages.shared.faq_kicker') }}</p><h2 id="{{ $id }}-heading">{{ $title ?? __('marketing_pages.shared.faq_title') }}</h2></div><x-ui.accordion :id="$id" :items="$items" /></div></section>

