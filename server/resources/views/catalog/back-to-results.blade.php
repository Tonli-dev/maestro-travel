@php($hasContext = ! empty($catalogContext))
<a class="back" href="{{ $hasContext ? route('home', $catalogContext).'#catalog-results' : route('home', ['type' => $offer['type']]).'#ponude' }}">
    @include('catalog.icon', ['name' => 'left'])
    {{ $hasContext ? 'Natrag na rezultate' : $fallbackLabel }}
</a>
