@if($whatsappUrl)
    <a class="btn catalog-chat-button catalog-whatsapp-button{{ ($footer ?? false) ? ' contact-whatsapp' : '' }}" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" @unless($footer ?? false) data-whatsapp-context @endunless>
        <img src="{{ asset('images/brand/whatsapp-glyph-white.svg') }}" alt="" width="24" height="24">
        <span>Pošaljite upit na WhatsApp</span>
    </a>
@endif
