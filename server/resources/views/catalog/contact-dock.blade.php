{{--
    Floating contact button (bottom right): one chat button that opens the channels the agency uses.
    A <details> element, so it also works without JavaScript; app.js adds closing on outside click / Escape.
    WhatsApp and Viber marks are the official, unmodified files in public/images/brand (WhatsApp Brand Resources,
    Viber Brand Center "Chat on Viber" icon); keep them unaltered and no larger than the surrounding controls.
--}}
<details class="contact-dock" data-contact-dock>
    <summary class="contact-dock-toggle" aria-label="Kontaktirajte nas">
        <svg class="icon contact-dock-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12.5c0 3.9-3.6 7-8 7-1.1 0-2.1-.2-3.1-.5L4 20.5l1.4-3.8C4.5 15.5 4 14 4 12.5c0-3.9 3.6-7 8-7s8 3.1 8 7Z"/><path d="M8.5 12.5h.01M12 12.5h.01M15.5 12.5h.01"/></svg>
        <svg class="icon contact-dock-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        <span class="contact-dock-label">Kontakt</span>
    </summary>
    <div class="contact-dock-menu" role="group" aria-label="Načini kontakta">
        @if($dockWhatsapp)
            <a class="contact-dock-link is-whatsapp" id="whatsapp-floating" href="{{ $dockWhatsapp }}" target="_blank" rel="noopener noreferrer">
                <img class="contact-dock-logo" src="{{ asset('images/brand/whatsapp-glyph-green.svg') }}" alt="" width="38" height="38"><span>Pošaljite upit na WhatsApp</span>
            </a>
        @endif
        @if($dockViberUrl || $dockViber)
            <a class="contact-dock-link is-viber" href="{{ $dockViberUrl ?? 'viber://chat?number='.rawurlencode($dockViber) }}" @if($dockViberUrl) target="_blank" rel="noopener noreferrer" @endif>
                <img class="contact-dock-logo" src="{{ asset('images/brand/viber-chat.svg') }}" alt="" width="38" height="38"><span>Otvorite Viber razgovor</span>
            </a>
        @endif
        <a class="contact-dock-link is-phone" href="tel:{{ config('contact.business_number') }}" aria-label="Nazovite agenciju: {{ config('contact.business_display') }}">
            <span class="contact-dock-icon">@include('catalog.icon', ['name' => 'phone'])</span><span>{{ config('contact.business_display') }}</span>
        </a>
    </div>
</details>
