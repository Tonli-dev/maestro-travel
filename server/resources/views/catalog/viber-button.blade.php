@if($viberUrl || $viberNumber)
    <a class="btn catalog-chat-button catalog-viber-button" href="{{ $viberUrl ?? 'viber://chat?number='.rawurlencode($viberNumber) }}"@if($viberUrl) target="_blank" rel="noopener noreferrer"@endif>
        <img src="{{ asset('images/brand/viber-chat.svg') }}" alt="" width="24" height="24">
        <span>Otvorite Viber razgovor</span>
    </a>
@endif
