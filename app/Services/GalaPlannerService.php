<?php

namespace App\Services;

use App\Models\PlannerCatalog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GalaPlannerService
{
    public function generateItinerary(string $location, int $totalDays, string $place, string $totalGuest, array $preferences = []): array
    {
        if (strtolower($totalGuest) === 'solo') {
            $totalGuest = 'solo individual';
        }

        $openAiKey = config('services.openai.key');

        if (! empty($openAiKey)) {
            $preferenceContext = $this->formatPreferencesPrompt($preferences);
            $prompt = "Generate a {$totalDays}-day travel itinerary for {$location}, Philippines for {$totalGuest} focusing on {$place}."
                .$preferenceContext
                .' Return strict JSON with keys: "hotels" (array of objects with hotel_name, hotel_address, price_per_night, rating, description) '
                .'and "itinerary" (object keyed by day_1, day_2, etc., each containing theme and places_to_visit array with place_name, place_details, ticket_pricing, rating, best_time_to_visit, time_to_travel).';

            try {
                $response = Http::withToken($openAiKey)
                    ->timeout(30)
                    ->post('https://api.openai.com/v1/chat/completions', [
                        'model' => 'gpt-4o-mini',
                        'response_format' => ['type' => 'json_object'],
                        'messages' => [
                            ['role' => 'system', 'content' => 'You are a Philippine travel itinerary assistant returning only valid JSON.'],
                            ['role' => 'user', 'content' => $prompt],
                        ],
                    ]);

                if ($response->successful()) {
                    $content = $response->json('choices.0.message.content');
                    $decoded = json_decode((string) $content, true);
                    if (is_array($decoded) && isset($decoded['hotels'], $decoded['itinerary'])) {
                        return $decoded;
                    }
                }
            } catch (ConnectionException $exception) {
                Log::warning('OpenAI request failed; using planner catalog content.', [
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $this->catalogItinerary($location);
    }

    public function getRecommendations(string $province, string $place, string $budget, string $totalGuest, array $preferences = []): array
    {
        if (config('services.openstreetmap.enabled', true)) {
            $osmResults = $this->fetchOpenStreetMapPlaces($province, $place, $preferences);
            if ($osmResults !== []) {
                return $osmResults;
            }
        }

        return $this->catalogRecommendations($province, $preferences);
    }

    private function fetchOpenStreetMapPlaces(string $province, string $place, array $preferences = []): array
    {
        $nominatimUrl = rtrim((string) config('services.openstreetmap.nominatim_url', 'https://nominatim.openstreetmap.org'), '/');
        $overpassUrl = (string) config('services.openstreetmap.overpass_url', 'https://overpass-api.de/api/interpreter');
        $webUrl = rtrim((string) config('services.openstreetmap.web_url', 'https://www.openstreetmap.org'), '/');
        $userAgent = (string) config('services.openstreetmap.user_agent', 'GALA.ai/1.0 (https://gala.ai)');

        try {
            $center = $this->geocodeWithNominatim($nominatimUrl, $userAgent, $province);

            if ($center !== null) {
                $overpassResults = $this->queryOverpassPlaces(
                    $overpassUrl,
                    $webUrl,
                    $userAgent,
                    $center['lat'],
                    $center['lon'],
                    $province,
                    $place,
                    $preferences
                );
                if ($overpassResults !== []) {
                    return $overpassResults;
                }
            }

            return $this->searchNominatimPlaces(
                $nominatimUrl,
                $webUrl,
                $userAgent,
                $province,
                $place
            );
        } catch (ConnectionException $exception) {
            Log::warning('OpenStreetMap request failed; using planner catalog content.', [
                'error' => $exception->getMessage(),
            ]);
        }

        return [];
    }

    private function geocodeWithNominatim(string $nominatimUrl, string $userAgent, string $province): ?array
    {
        $response = Http::withHeaders([
            'User-Agent' => $userAgent,
            'Accept-Language' => 'en',
        ])
            ->timeout(10)
            ->get("{$nominatimUrl}/search", [
                'q' => trim("{$province}, Philippines"),
                'format' => 'jsonv2',
                'limit' => 1,
            ]);

        if (! $response->successful()) {
            return null;
        }

        $first = $response->json('0');
        if (! is_array($first) || ! isset($first['lat'], $first['lon'])) {
            return null;
        }

        return [
            'lat' => (float) $first['lat'],
            'lon' => (float) $first['lon'],
        ];
    }

    private function queryOverpassPlaces(
        string $overpassUrl,
        string $webUrl,
        string $userAgent,
        float $lat,
        float $lon,
        string $province,
        string $place,
        array $preferences = []
    ): array {
        $filters = $this->buildOverpassTagFilters($place, $preferences);
        $clauses = [];
        foreach ($filters as $filter) {
            $clauses[] = "nwr(around:15000,{$lat},{$lon})[{$filter}][\"name\"];";
        }

        $overpassQuery = "[out:json][timeout:15];(\n".implode("\n", $clauses)."\n);out center 15;";

        $response = Http::asForm()
            ->withHeaders(['User-Agent' => $userAgent])
            ->timeout(15)
            ->post($overpassUrl, ['data' => $overpassQuery]);

        if (! $response->successful() || ! is_array($response->json('elements'))) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($response->json('elements') as $element) {
            $tags = $element['tags'] ?? [];
            $name = trim((string) ($tags['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $key = mb_strtolower($name);
            if (isset($seen[$key])) {
                continue;
            }

            $itemLat = $element['lat'] ?? $element['center']['lat'] ?? null;
            $itemLon = $element['lon'] ?? $element['center']['lon'] ?? null;
            if ($itemLat === null || $itemLon === null) {
                continue;
            }

            $seen[$key] = true;
            $osmType = $element['type'] ?? null;
            $osmId = $element['id'] ?? null;
            $link = ($osmType && $osmId)
                ? "{$webUrl}/{$osmType}/{$osmId}"
                : "{$webUrl}/?mlat={$itemLat}&mlon={$itemLon}#map=16/{$itemLat}/{$itemLon}";

            $addressParts = array_filter([
                trim(implode(' ', array_filter([
                    $tags['addr:housenumber'] ?? null,
                    $tags['addr:street'] ?? null,
                ]))),
                $tags['addr:barangay'] ?? $tags['addr:suburb'] ?? null,
                $tags['addr:city'] ?? $tags['addr:municipality'] ?? null,
                $tags['addr:province'] ?? $province,
            ]);

            $results[] = [
                'name' => $name,
                'lat' => (float) $itemLat,
                'lng' => (float) $itemLon,
                'address' => implode(', ', $addressParts) ?: $province,
                'type' => $this->resolveOsmPlaceType($tags, $place),
                'location' => $tags['addr:city'] ?? $tags['addr:municipality'] ?? $province,
                'description' => $this->buildOsmDescription($tags, $place),
                'link' => $link,
            ];

            if (count($results) >= 10) {
                break;
            }
        }

        return $results;
    }

    private function searchNominatimPlaces(
        string $nominatimUrl,
        string $webUrl,
        string $userAgent,
        string $province,
        string $place
    ): array {
        $response = Http::withHeaders([
            'User-Agent' => $userAgent,
            'Accept-Language' => 'en',
        ])
            ->timeout(15)
            ->get("{$nominatimUrl}/search", [
                'q' => trim("{$place} in {$province}, Philippines"),
                'format' => 'jsonv2',
                'addressdetails' => 1,
                'extratags' => 1,
                'limit' => 10,
            ]);

        if (! $response->successful() || ! is_array($response->json())) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($response->json() as $item) {
            if (! is_array($item) || ! isset($item['lat'], $item['lon'])) {
                continue;
            }

            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '' && ! empty($item['display_name'])) {
                $name = trim(explode(',', (string) $item['display_name'])[0]);
            }
            if ($name === '') {
                continue;
            }

            $key = mb_strtolower($name);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $itemLat = (float) $item['lat'];
            $itemLon = (float) $item['lon'];
            $osmType = $item['osm_type'] ?? null;
            $osmId = $item['osm_id'] ?? null;
            $link = ($osmType && $osmId)
                ? "{$webUrl}/{$osmType}/{$osmId}"
                : "{$webUrl}/?mlat={$itemLat}&mlon={$itemLon}#map=16/{$itemLat}/{$itemLon}";

            $extratags = is_array($item['extratags'] ?? null) ? $item['extratags'] : [];
            $address = is_array($item['address'] ?? null) ? $item['address'] : [];
            $location = $address['city']
                ?? $address['town']
                ?? $address['municipality']
                ?? $address['county']
                ?? $province;

            $results[] = [
                'name' => $name,
                'lat' => $itemLat,
                'lng' => $itemLon,
                'address' => $item['display_name'] ?? $province,
                'type' => ucwords(str_replace('_', ' ', (string) ($item['type'] ?? $place))),
                'location' => $location,
                'description' => $this->buildOsmDescription($extratags, $place),
                'link' => $link,
            ];
        }

        return $results;
    }

    private function buildOverpassTagFilters(string $place, array $preferences = []): array
    {
        $categories = array_values(array_unique(array_filter(array_merge(
            [$place],
            is_array($preferences['preferred_place_types'] ?? null) ? $preferences['preferred_place_types'] : []
        ))));

        $filters = [];
        foreach ($categories as $category) {
            $lower = mb_strtolower($category);
            if (str_contains($lower, 'beach') || str_contains($lower, 'resort')) {
                $filters[] = '"natural"~"beach|coastline"';
                $filters[] = '"leisure"~"resort|beach_resort"';
                $filters[] = '"tourism"~"resort|camp_site"';
            } elseif (str_contains($lower, 'hotel') || str_contains($lower, 'staycation')) {
                $filters[] = '"tourism"~"hotel|resort|guest_house|hostel|motel|apartment"';
            } elseif (str_contains($lower, 'restaurant') || str_contains($lower, 'cafe')) {
                $filters[] = '"amenity"~"restaurant|cafe|food_court"';
            } elseif (str_contains($lower, 'park') || str_contains($lower, 'nature')) {
                $filters[] = '"leisure"~"park|nature_reserve|garden"';
                $filters[] = '"natural"~"peak|waterfall|wood"';
            } elseif (str_contains($lower, 'museum') || str_contains($lower, 'heritage')) {
                $filters[] = '"tourism"~"museum|gallery"';
                $filters[] = '"historic"~"monument|memorial|castle|ruins|church|heritage"';
            } elseif (str_contains($lower, 'shopping') || str_contains($lower, 'nightlife')) {
                $filters[] = '"shop"~"mall|department_store|souvenir"';
                $filters[] = '"amenity"~"bar|pub|nightclub|marketplace"';
            } else {
                $filters[] = '"tourism"~"attraction|viewpoint|artwork|theme_park|museum"';
                $filters[] = '"historic"~"."';
            }
        }

        return array_values(array_unique($filters));
    }

    private function resolveOsmPlaceType(array $tags, string $fallback): string
    {
        foreach (['tourism', 'amenity', 'leisure', 'historic', 'natural', 'shop'] as $key) {
            if (! empty($tags[$key])) {
                return ucwords(str_replace('_', ' ', (string) $tags[$key]));
            }
        }

        return $fallback;
    }

    private function buildOsmDescription(array $tags, string $place): string
    {
        if (! empty($tags['description'])) {
            return (string) $tags['description'];
        }

        $details = [];
        if (! empty($tags['cuisine'])) {
            $details[] = 'Cuisine: '.str_replace(';', ', ', (string) $tags['cuisine']);
        }
        if (! empty($tags['opening_hours'])) {
            $details[] = 'Hours: '.$tags['opening_hours'];
        }
        if (! empty($tags['website'])) {
            $details[] = 'Website: '.$tags['website'];
        }

        if ($details !== []) {
            return implode(' • ', $details);
        }

        $type = $this->resolveOsmPlaceType($tags, $place);

        return "{$type} listed on OpenStreetMap.";
    }

    private function catalogItinerary(string $location): array
    {
        return $this->catalogEntry($location)?->itinerary ?? ['hotels' => [], 'itinerary' => []];
    }

    private function catalogRecommendations(string $location, array $preferences = []): array
    {
        $items = $this->catalogEntry($location)?->recommendations ?? [];
        $preferredTypes = $preferences['preferred_place_types'] ?? [];

        if (! is_array($preferredTypes) || $preferredTypes === [] || $items === []) {
            return $items;
        }

        $preferredLookup = array_flip(array_map('mb_strtolower', $preferredTypes));
        usort($items, function (array $a, array $b) use ($preferredLookup): int {
            $aMatch = isset($preferredLookup[mb_strtolower((string) ($a['type'] ?? ''))]) ? 0 : 1;
            $bMatch = isset($preferredLookup[mb_strtolower((string) ($b['type'] ?? ''))]) ? 0 : 1;

            return $aMatch <=> $bMatch;
        });

        return $items;
    }

    private function formatPreferencesPrompt(array $preferences): string
    {
        if (empty($preferences)) {
            return '';
        }

        $parts = [];
        if (! empty($preferences['preferred_themes']) && is_array($preferences['preferred_themes'])) {
            $parts[] = 'Preferred themes: '.implode(', ', $preferences['preferred_themes']);
        }
        if (! empty($preferences['preferred_place_types']) && is_array($preferences['preferred_place_types'])) {
            $parts[] = 'Preferred place types: '.implode(', ', $preferences['preferred_place_types']);
        }
        if (! empty($preferences['travel_pace'])) {
            $parts[] = 'Travel pace: '.$preferences['travel_pace'];
        }
        if (! empty($preferences['budget_range'])) {
            $parts[] = 'Typical budget: '.$preferences['budget_range'];
        }
        if (! empty($preferences['notes'])) {
            $parts[] = 'Traveler notes: '.$preferences['notes'];
        }

        if ($parts === []) {
            return '';
        }

        return ' Tailor the itinerary to these traveler preferences: '.implode('; ', $parts).'.';
    }

    private function catalogEntry(string $location): ?PlannerCatalog
    {
        return PlannerCatalog::where('valid', true)
            ->whereRaw('LOWER(location) = ?', [mb_strtolower(trim($location))])
            ->first();
    }
}
