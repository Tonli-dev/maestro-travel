<?php

namespace App\Support;

/**
 * schema.org JSON-LD for search engines, built from config/seo.php.
 */
class StructuredData
{
    /** @return array<string, mixed> */
    public function travelAgency(?string $image = null): array
    {
        $agency = config('seo.agency');

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'TravelAgency',
            '@id' => route('home').'#agency',
            'name' => $agency['name'],
            'alternateName' => $agency['alternate_name'],
            'url' => route('home'),
            'logo' => asset('images/maestro-logo.png'),
            'image' => $image ?? asset('images/maestro-logo.png'),
            'telephone' => config('contact.business_number'),
            'email' => config('contact.email'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $agency['street_address'],
                'addressLocality' => $agency['locality'],
                'postalCode' => $agency['postal_code'],
                'addressCountry' => $agency['country'],
            ],
            'openingHoursSpecification' => [[
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => $agency['opening_days'],
                'opens' => $agency['opens'],
                'closes' => $agency['closes'],
            ]],
            'sameAs' => $agency['social_profiles'],
        ], fn (mixed $value): bool => $value !== [] && $value !== null);
    }

    /** Encodes data for an inline script tag; "<" is escaped so content cannot close the tag. */
    public function toScript(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
    }
}
