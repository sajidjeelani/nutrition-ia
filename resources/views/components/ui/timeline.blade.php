@props(['items' => []])
<ol {{ $attributes->class(['ui-timeline']) }}>@foreach($items as $item)<li class="ui-timeline__item"><span class="ui-timeline__marker ui-timeline__marker--{{ $item['tone'] ?? 'teal' }}" aria-hidden="true"></span><div><div class="ui-timeline__top"><h4>{{ $item['title'] }}</h4><time>{{ $item['time'] }}</time></div><p>{{ $item['body'] }}</p></div></li>@endforeach</ol>
