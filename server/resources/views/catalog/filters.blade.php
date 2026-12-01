@php
    $type = $filters['type'];
    $common = \Illuminate\Support\Arr::only($filters, ['q', 'category', 'country', 'month']);
    $selected = collect($chips);
    $secondaryCount = $selected->where('field', '!=', 'q')->count();
@endphp
<div class="catalog-tools">
    <nav class="catalog-types" aria-label="Vrsta ponude">
        @foreach(['trip' => 'Putovanja', 'hotel' => 'Hoteli'] as $key => $name)
            <a id="catalog-type-{{ $key }}" data-catalog-filter data-offer-type="{{ $key }}"
               href="{{ route('home', ['type' => $key] + ($key === $type ? $filters : $common)) }}#ponude"
               @if($key === $type) aria-current="page" @endif>{{ $name }}</a>
        @endforeach
    </nav>
    <form class="catalog-search-form" data-catalog-filters method="get" action="{{ route('home') }}#ponude" role="search">
        <input type="hidden" name="type" value="{{ $type }}">
        <label class="catalog-field catalog-search-field">Pretraži ponude
            <span class="catalog-search-box">@include('catalog.icon', ['name' => 'search'])<input id="catalog-search" type="search" name="q" maxlength="200" value="{{ $filters['q'] ?? '' }}" placeholder="Grad, država ili naziv ponude" aria-controls="catalog-results"></span>
        </label>
        @if($shortcuts->isNotEmpty())
            <nav class="catalog-shortcuts" aria-label="Brzi filtri kategorija">
                @foreach($shortcuts as $label)
                    @php($categoryName = mb_strtolower($label->name))
                    @php($advent = str_contains($categoryName, 'advent'))
                    @php($summer = ! $advent && str_contains($categoryName, 'ljetovanje'))
                    @php($active = ($filters['category'] ?? '') === $label->slug)
                    <a @class(['filter', 'category-advent' => $advent, 'category-summer' => $summer]) id="shortcut-{{ $label->id }}" data-catalog-filter data-category="{{ $label->slug }}"
                       href="{{ route('home', $active ? \Illuminate\Support\Arr::except($filters, ['category']) : ['category' => $label->slug] + $filters) }}#ponude"
                       @if($active) aria-current="true" aria-label="Ukloni filtar: {{ $label->name }}" @endif>@if($advent)<svg class="advent-ornament" viewBox="0 0 12 18" aria-hidden="true"><path d="M6 0v5M4 5h4" fill="none" stroke="#a7813c" stroke-width="1"/><circle cx="6" cy="11" r="4.5" fill="#a83b37"/><path d="M4 9.5c.4-.7 1-1 1.5-1" fill="none" stroke="#fff7e5" stroke-linecap="round"/></svg>@elseif($summer)@include('catalog.summer-icon')@endif{{ $label->name }}@if($advent)<svg class="advent-ornament" viewBox="0 0 12 18" aria-hidden="true"><path d="M6 0v5M4 5h4" fill="none" stroke="#a7813c" stroke-width="1"/><circle cx="6" cy="11" r="4.5" fill="#47785a"/><path d="M4 9.5c.4-.7 1-1 1.5-1" fill="none" stroke="#fff7e5" stroke-linecap="round"/></svg>@endif</a>
                @endforeach
            </nav>
        @endif
        <details class="catalog-filter-disclosure" data-filter-disclosure @if($filterErrors->isNotEmpty()) open @endif>
            <summary id="catalog-more-filters" aria-controls="catalog-secondary-filters">Više filtara{{ $secondaryCount ? ' ('.$secondaryCount.')' : '' }}</summary>
        </details>
        <div class="catalog-secondary-filters" id="catalog-secondary-filters">
            @php($categories = $choices->get('category', collect())->pluck('name', 'slug')->union($selected->where('field', 'category')->pluck('name', 'value')))
            @if($categories->isNotEmpty())
                <label class="catalog-field">Kategorija
                    <select name="category" id="catalog-category"><option value="">Sve kategorije</option>
                        @foreach($categories as $slug => $name)<option value="{{ $slug }}" @selected(($filters['category'] ?? '') === (string) $slug)>{{ $name }}</option>@endforeach
                    </select>
                </label>
            @endif
            <label class="catalog-field">Država
                <select name="country" id="catalog-country" @disabled($countryChoices->isEmpty())><option value="">Sve države</option>
                    @foreach($countryChoices as $code => $name)<option value="{{ $code }}" @selected(($filters['country'] ?? '') === $code)>{{ $name }}</option>@endforeach
                </select>
            </label>
            @if($type === 'trip')
                <label class="catalog-field">Prijevoz
                    <select name="transport" id="catalog-transport"><option value="">Sav prijevoz</option>
                        @foreach(\App\Support\CatalogPresentation::TRANSPORT as $key => $name)
                            @if($key !== 'own' || in_array($key, $availableTransports, true) || ($filters['transport'] ?? '') === $key)
                                <option value="{{ $key }}" @selected(($filters['transport'] ?? '') === $key)>{{ $name }}</option>
                            @endif
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="catalog-field" for="catalog-month">{{ $type === 'hotel' ? 'Mjesec početka boravka' : 'Mjesec polaska' }}
                <select name="month" id="catalog-month" @if($filterErrors->has('month')) aria-invalid="true" aria-describedby="catalog-month-error" @endif><option value="">Svi mjeseci</option>
                    @foreach($months as $value => $label)<option value="{{ $value }}" @selected(($filters['month'] ?? '') === $value)>{{ $label }}</option>@endforeach
                </select>
                @if($filterErrors->has('month'))<span id="catalog-month-error" role="alert">{{ $filterErrors->first('month') }}</span>@endif
            </label>
            <div class="catalog-field">
                <label for="catalog-budget">{{ $type === 'hotel' ? 'Cijena do (KM/noć)' : 'Cijena do (KM po osobi)' }}</label>
                <input id="catalog-budget" name="max_price" type="text" inputmode="decimal" value="{{ $budgetInput }}"
                    @if($type === 'hotel' || $filterErrors->has('max_price')) aria-describedby="catalog-budget-help" @endif
                    @if($filterErrors->has('max_price')) aria-invalid="true" @endif>
                @if($type === 'hotel' || $filterErrors->has('max_price'))
                    <small id="catalog-budget-help">@if($filterErrors->has('max_price'))<span role="alert">{{ $filterErrors->first('max_price') }}</span>
                        @else Uključuje cijene po osobi i po sobi za jednu noć. @endif</small>
                @endif
            </div>
            @php($amenities = $choices->get('amenity', collect())->pluck('name', 'slug')->union($selected->where('field', 'amenities')->pluck('name', 'value')))
            @if($type === 'hotel' && $amenities->isNotEmpty())
                <fieldset class="catalog-amenities"><legend>Sadržaji hotela</legend>
                    <div>@foreach($amenities as $slug => $name)
                        <label><input id="amenity-{{ md5($slug) }}" type="checkbox" name="amenities[]" value="{{ $slug }}" @checked(in_array((string) $slug, $filters['amenities'] ?? [], true))> {{ $name }}</label>
                    @endforeach</div>
                </fieldset>
            @endif
        </div>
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
