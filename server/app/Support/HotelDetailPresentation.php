<?php

namespace App\Support;

use App\Models\Hotel;

class HotelDetailPresentation
{
    public function __construct(private CatalogPresentation $catalog, private ContactLinks $contacts) {}

    /** @return array<string, mixed> */
    public function detail(Hotel $hotel): array
    {
        $hotel->loadMissing(['amenities', 'country']);
        $offer = $this->catalog->hotelOffer($hotel);
        $message = 'Pozdrav! Zanima me '.$offer['title'].'. Možete li mi poslati više informacija o ponudi?';

        return [
            'offer' => $offer,
            'message' => $message,
            'preview' => false,
            'whatsapp' => $this->contacts->whatsapp($message.' Željeni datum boravka: [DATUM].'),
            'viber' => $this->contacts->viberNumber(),
        ];
    }
}
