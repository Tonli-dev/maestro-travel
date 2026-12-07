@if($navigationCategories->isNotEmpty())
<nav class="category-navigation" aria-label="Izdvojene kategorije">
    <div class="container category-navigation-inner">
        <div class="category-navigation-links">
            @foreach($navigationCategories as $category)
                @php
                    $currentType = $filters['type'] ?? null;
                    $targetType = match (true) {
                        $currentType === 'hotel' && $category->has_current_hotels => 'hotel',
                        $currentType === 'trip' && $category->has_current_trips => 'trip',
                        $category->has_current_trips => 'trip',
                        default => 'hotel',
                    };
                    $preserved = $currentType === $targetType
                        ? \Illuminate\Support\Arr::except($filters ?? [], ['type', 'category', 'page'])
                        : \Illuminate\Support\Arr::only($filters ?? [], ['q', 'country']);
                @endphp
                <a id="featured-category-{{ $category->id }}" @if(request()->routeIs('home')) data-catalog-filter data-scroll-to-catalog @endif href="{{ route('home', ['type' => $targetType, 'category' => $category->slug] + $preserved) }}#ponude"
                   @if(($filters['category'] ?? null) === $category->slug) aria-current="true" @endif>{{ $category->name }}</a>
            @endforeach
        </div>
    </div>
</nav>
@endif
