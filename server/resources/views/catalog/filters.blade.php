@php
    $type = $filters['type'];
    $common = \Illuminate\Support\Arr::only($filters, ['q', 'category', 'country']);
    $selected = collect($chips);
@endphp
<div class="catalog-tools">
    <nav class="catalog-types" aria-label="Vrsta ponude">
        @foreach(['trip' => 'Putovanja', 'hotel' => 'Hoteli', 'recommendations' => 'Naše preporuke'] as $key => $name)
            <a id="catalog-type-{{ $key }}" data-catalog-filter data-offer-type="{{ $key }}"
               href="{{ route('home', ['type' => $key] + ($key === $type ? $filters : $common)) }}#ponude"
               @if($key === $type) aria-current="page" @endif>{{ $name }}</a>
        @endforeach
    </nav>
    <form class="catalog-search-form" data-catalog-filters method="get" action="{{ route('home') }}#ponude" role="search">
        <input type="hidden" name="type" value="{{ $type }}">
        @foreach(\Illuminate\Support\Arr::only($filters, ['month', 'max_price']) as $field => $value)
            <input type="hidden" name="{{ $field }}" value="{{ $value }}">
        @endforeach
        @foreach($filters['amenities'] ?? [] as $amenity)
            <input type="hidden" name="amenities[]" value="{{ $amenity }}">
        @endforeach
        <label class="catalog-field catalog-search-field">Pretraži ponude
            <span class="catalog-search-box">@include('catalog.icon', ['name' => 'search'])<input id="catalog-search" type="search" name="q" maxlength="200" value="{{ $filters['q'] ?? '' }}" placeholder="Grad, država ili naziv ponude" aria-controls="catalog-results"></span>
        </label>
        @if($shortcuts->isNotEmpty())
            <nav class="catalog-shortcuts" aria-label="Brzi filtri kategorija">
                @foreach($shortcuts as $label)
                    @php($active = ($filters['category'] ?? '') === $label->slug)
                    <a class="filter" id="shortcut-{{ $label->id }}" data-catalog-filter data-category="{{ $label->slug }}"
                       href="{{ route('home', $active ? \Illuminate\Support\Arr::except($filters, ['category']) : ['category' => $label->slug] + $filters) }}#ponude"
                       @if($active) aria-current="true" aria-label="Ukloni filtar: {{ $label->name }}" @endif>{{ $label->name }}</a>
                @endforeach
            </nav>
        @endif
        @php($categories = $choices->get('category', collect())->pluck('name', 'slug')->union($selected->where('field', 'category')->pluck('name', 'value')))
        <label class="catalog-field">Kategorija
            <select name="category" id="catalog-category" @disabled($categories->isEmpty())><option value="">Sve kategorije</option>
                @foreach($categories as $slug => $name)<option value="{{ $slug }}" @selected(($filters['category'] ?? '') === (string) $slug)>{{ $name }}</option>@endforeach
            </select>
        </label>
        <label class="catalog-field">Prijevoz
            <select name="transport" id="catalog-transport"><option value="">Sav prijevoz</option>
                @foreach(\App\Support\CatalogPresentation::TRANSPORT as $key => $name)
                    @php($active = ($filters['transport'] ?? '') === $key)
                    @if($active || ($type === 'hotel' ? $key === 'own' : ($key !== 'own' || in_array($key, $availableTransports, true))))
                        <option value="{{ $key }}" @selected($active)>{{ $name }}</option>
                    @endif
                @endforeach
            </select>
        </label>
        <label class="catalog-field">Država
            <select name="country" id="catalog-country" @disabled($countryChoices->isEmpty())><option value="">Sve države</option>
                @foreach($countryChoices as $code => $name)<option value="{{ $code }}" @selected(($filters['country'] ?? '') === $code)>{{ $name }}</option>@endforeach
            </select>
        </label>
        <div class="catalog-search-actions">
            <button id="catalog-apply" class="btn catalog-search-submit" type="submit">Primijeni filtre</button>
        </div>
    </form>
    @if($chips)
        <div class="catalog-chips" role="group" aria-label="Odabrani filtri">
            @foreach($chips as $chip)
                <a id="catalog-chip-{{ md5($chip['field'] . ':' . $chip['value']) }}" data-catalog-filter class="catalog-chip" href="{{ route('home', $chip['remaining']) }}#ponude" aria-label="Ukloni filtar: {{ $chip['name'] }}">{{ $chip['name'] }} @include('catalog.icon', ['name' => 'close'])</a>
            @endforeach
            <a data-catalog-filter class="catalog-clear" href="{{ route('home', ['type' => $type]) }}#ponude">Očisti filtre</a>
        </div>
    @endif
</div>
