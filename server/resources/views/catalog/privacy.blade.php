@extends('catalog.layout')

@section('title', 'Privatnost — Maestro Travel')
@section('description', 'Kako Maestro Travel obrađuje osobne podatke, koristi kolačiće i prikazuje Instagram objave.')
@section('canonical', route('privacy'))

@section('content')
<article class="container privacy-page">
    <h1>Privatnost</h1>
    <p>Voditelj obrade je Maestro Travel d.o.o., Treća ulica 44, 76270 Orašje, Bosna i Hercegovina. Za pitanja o privatnosti pišite na <a href="mailto:info@maestro.ba">info@maestro.ba</a>.</p>

    <h2>Posjet katalogu</h2>
    <p>Javni katalog možete pregledavati bez računa. Pri pristupu stranici poslužitelj može evidentirati IP adresu, vrijeme pristupa, zatraženu adresu i podatke o pregledniku. Te podatke koristimo za sigurnost stranice, otkrivanje zlouporabe i otklanjanje tehničkih poteškoća na temelju legitimnog interesa.</p>

    <h2 id="postavke-kolacica">Kolačići i Instagram</h2>
    <p>Javni katalog ne postavlja vlastite kolačiće i ne koristi vlastite alate za analitiku ni oglašavanje. Prijava zaposlenika koristi nužne kolačiće za održavanje sesije i zaštitu zahtjeva.</p>
    <p>Kad dopustite prikaz ugrađenih objava na naslovnici, preglednik se povezuje s Instagramom (Meta). Meta može primiti vašu IP adresu i podatke o pregledniku i uređaju te čitati ili postavljati kolačiće i slične tehnologije, ovisno o postavkama preglednika. Meta može obrađivati podatke izvan BiH. Više o tome piše u <a href="https://privacycenter.instagram.com/policy/" rel="noreferrer">Metinim pravilima privatnosti</a> i <a href="https://privacycenter.instagram.com/policies/cookies/" rel="noreferrer">pravilima o kolačićima</a>.</p>
    <p id="instagram-consent-description">Vaš izbor spremamo u lokalnu pohranu ovog preglednika i vrijedi 180 dana. Za povlačenje privole odaberite „Ne dopusti prikaz“. Time se zaustavlja daljnje učitavanje ugrađenih objava. Kolačićima koje je Meta već postavila možete upravljati u pregledniku. Katalog i izravne poveznice na objave dostupni su bez privole.</p>
    @include('catalog.instagram-consent')

    <h2>Upiti i vanjske usluge</h2>
    <p>Ako nam se javite e-poštom, telefonom, WhatsAppom ili Viberom, obrađujemo kontaktne podatke i sadržaj upita. Na opće upite odgovaramo na temelju legitimnog interesa za komunikaciju s korisnicima. Na vaš zahtjev te podatke koristimo za korake prije sklapanja ugovora. Kad je obrada potrebna radi zakonske obveze, temelj je ta obveza.</p>
    <p>Pružatelji hostinga i e-pošte mogu imati pristup podacima potrebnima za pružanje svojih usluga. Poveznice na Instagram, Facebook, Google Maps, WhatsApp i Viber otvaraju vanjske usluge koje primjenjuju vlastita pravila privatnosti. Ovisno o odabranoj usluzi, obrada se može odvijati izvan BiH. Za informacije o primjenjivim zaštitnim mjerama možete nam se obratiti e-poštom.</p>

    <h2>Čuvanje podataka</h2>
    <p>Tehničke zapise čuvamo prema razdoblju potrebnom za sigurnost i dijagnostiku. Trajanje čuvanja upita ovisi o tome koliko je podataka potrebno za odgovor i povezanu komunikaciju te o obveznim rokovima koji se primjenjuju ako se sklopi ugovor.</p>

    <h2>Vaša prava</h2>
    <p>U skladu sa zakonom možete zatražiti pristup, ispravak, brisanje, ograničenje obrade ili prijenos podataka te prigovoriti obradi. Za ostvarivanje prava pišite na <a href="mailto:info@maestro.ba">info@maestro.ba</a>. Pritužbu možete podnijeti <a href="https://azlp.ba/" rel="noreferrer">Agenciji za zaštitu osobnih podataka u Bosni i Hercegovini</a>.</p>
</article>
@endsection
