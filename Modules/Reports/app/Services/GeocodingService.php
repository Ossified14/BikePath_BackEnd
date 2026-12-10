<?php

namespace Modules\Reports\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class GeocodingService
{
    private const NOMINATIM_REVERSE_URL = 'https://nominatim.openstreetmap.org/reverse';

    /**
     * Resolve a human-readable address from latitude and longitude via Nominatim OSM.
     */
    public function reverseGeocode(float $latitude, float $longitude): ?string
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => config('app.name', 'BikePath').'/1.0',
                'Accept-Language' => 'id,en',
            ])
                ->timeout(5)
                ->get(self::NOMINATIM_REVERSE_URL, [
                    'format' => 'json',
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'addressdetails' => 1,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $displayName = $response->json('display_name');

            return is_string($displayName) && $displayName !== '' ? $displayName : null;
        } catch (Throwable) {
            return null;
        }
    }
}
