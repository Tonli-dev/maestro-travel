<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Trip;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CatalogPdfController extends Controller
{
    public function trip(Trip $trip): BinaryFileResponse
    {
        abort_unless($trip->status === 'published', 404);

        return $this->previewTrip($trip);
    }

    public function previewTrip(Trip $trip): BinaryFileResponse
    {
        return $this->document($trip, 'program-putovanja.pdf');
    }

    public function hotel(Hotel $hotel): BinaryFileResponse
    {
        abort_unless($hotel->status === 'published', 404);

        return $this->previewHotel($hotel);
    }

    public function previewHotel(Hotel $hotel): BinaryFileResponse
    {
        return $this->document($hotel, 'hotelska-ponuda.pdf');
    }

    private function document(Trip|Hotel $offer, string $filename): BinaryFileResponse
    {
        $file = $offer->pdfFile();
        abort_if($file === null, 404);

        return response()->file($file, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ])->setPrivate()->setCache([
            'no_store' => true,
        ])->setContentDisposition('inline', $filename);
    }
}
