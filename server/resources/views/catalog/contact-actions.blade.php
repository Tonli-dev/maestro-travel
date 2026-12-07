@include('catalog.whatsapp-button', ['whatsappUrl' => $whatsapp])
@php($viberUrl = app(\App\Support\ContactLinks::class)->viberChatUrl())
@include('catalog.viber-button', ['viberUrl' => $viberUrl, 'viberNumber' => $viber])
<a class="btn secondary catalog-call-button" href="tel:{{ config('contact.business_number') }}">
    @include('catalog.icon', ['name' => 'phone'])
    <span>Nazovite {{ config('contact.business_display') }}</span>
</a>
