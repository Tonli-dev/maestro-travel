@include('catalog.whatsapp-button', ['whatsappUrl' => $whatsapp])
@php($viberUrl = app(\App\Support\ContactLinks::class)->viberChatUrl())
@include('catalog.viber-button', ['viberUrl' => $viberUrl, 'viberNumber' => $viber])
<a class="btn secondary catalog-call-button" href="tel:+38762102006">
    @include('catalog.icon', ['name' => 'phone'])
    <span>Nazovite 062 102 006</span>
</a>
