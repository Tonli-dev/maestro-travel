@if($navigationCategories->isNotEmpty())
<nav class="category-navigation" aria-label="Izdvojene kategorije">
    <div class="container category-navigation-inner">
        <div class="category-navigation-links">
            @foreach($navigationCategories as $category)
                @php
                    $currentType = $filters['type'] ?? null;
                    $categoryName = mb_strtolower($category->name);
                    $isAdvent = \Illuminate\Support\Str::contains($categoryName, 'advent');
                    $isSummer = ! $isAdvent && \Illuminate\Support\Str::contains($categoryName, 'ljetovanje');
                    $targetType = match (true) {
                        $currentType === 'hotel' && $category->has_current_hotels => 'hotel',
                        $currentType === 'trip' && $category->has_current_trips => 'trip',
                        $category->has_current_trips => 'trip',
                        default => 'hotel',
                    };
                    $preserved = $currentType === $targetType
                        ? \Illuminate\Support\Arr::except($filters ?? [], ['type', 'category', 'page'])
                        : \Illuminate\Support\Arr::only($filters ?? [], ['q', 'country', 'month']);
                @endphp
                <a id="featured-category-{{ $category->id }}" @class(['category-advent' => $isAdvent, 'category-summer' => $isSummer]) @if(request()->routeIs('home')) data-catalog-filter data-scroll-to-catalog @endif href="{{ route('home', ['type' => $targetType, 'category' => $category->slug] + $preserved) }}#ponude"
                   @if(($filters['category'] ?? null) === $category->slug) aria-current="true" @endif>@if($isAdvent)<svg class="advent-ornament" viewBox="0 0 12 18" aria-hidden="true"><path d="M6 0v5M4 5h4" fill="none" stroke="#a7813c" stroke-width="1"/><circle cx="6" cy="11" r="4.5" fill="#a83b37"/><path d="M4 9.5c.4-.7 1-1 1.5-1" fill="none" stroke="#fff7e5" stroke-linecap="round"/></svg>@elseif($isSummer)@include('catalog.summer-icon')@endif{{ $category->name }}@if($isAdvent)<svg class="advent-ornament" viewBox="0 0 12 18" aria-hidden="true"><path d="M6 0v5M4 5h4" fill="none" stroke="#a7813c" stroke-width="1"/><circle cx="6" cy="11" r="4.5" fill="#47785a"/><path d="M4 9.5c.4-.7 1-1 1.5-1" fill="none" stroke="#fff7e5" stroke-linecap="round"/></svg>@endif</a>
            @endforeach
        </div>
    </div>
</nav>
@endif
