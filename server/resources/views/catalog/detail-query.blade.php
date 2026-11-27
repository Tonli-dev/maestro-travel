@foreach($query as $key => $value)
    @if($value !== null && $value !== '')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
@endforeach
@foreach($catalogContext ?? [] as $key => $value)
    @if($key === 'amenities')
        @foreach($value as $amenity)
            <input type="hidden" name="catalog[amenities][]" value="{{ $amenity }}">
        @endforeach
    @else
        <input type="hidden" name="catalog[{{ $key }}]" value="{{ $value }}">
    @endif
@endforeach
