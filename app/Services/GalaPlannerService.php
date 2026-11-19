<?php

namespace App\Services;

use App\Models\PlannerCatalog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GalaPlannerService
{
    public function generateItinerary(string $location, int $totalDays, string $place, string $totalGuest): array
    {
        if (strtolower($totalGuest) === 'solo') {
            $totalGuest = 'solo individual';
        }

        $openAiKey = config('services.openai.key');

        if (! empty($openAiKey)) {
            $prompt = "Generate a {$totalDays}-day travel itinerary for {$location}, Philippines for {$totalGuest} focusing on {$place}. "
                .'Return strict JSON with keys: "hotels" (array of objects with hotel_name, hotel_address, price_per_night, rating, description) '
                .'and "itinerary" (object keyed by day_1, day_2, etc., each containing places_to_visit array with place_name, place_details, ticket_pricing, rating, best_time_to_visit, time_to_travel).';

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

    public function getRecommendations(string $province, string $place, string $budget, string $totalGuest): array
    {
        $googleKey = config('services.google_maps.key');

        if (! empty($googleKey)) {
            $query = trim("{$place} in {$province}, Philippines");
            try {
                $response = Http::timeout(15)->get('https://maps.googleapis.com/maps/api/place/textsearch/json', [
                    'query' => $query,
                    'key' => $googleKey,
                ]);

                if ($response->successful() && is_array($response->json('results'))) {
                    $results = [];
                    foreach (array_slice($response->json('results'), 0, 10) as $item) {
                        $name = $item['name'] ?? 'Place';
                        $results[] = [
                            'name' => $name,
                            'lat' => $item['geometry']['location']['lat'] ?? 0,
                            'lng' => $item['geometry']['location']['lng'] ?? 0,
                            'address' => $item['formatted_address'] ?? '',
                            'type' => $item['types'][0] ?? $place,
                            'location' => $item['vicinity'] ?? $province,
                            'description' => 'Rated '.($item['rating'] ?? 'N/A').' based on '.($item['user_ratings_total'] ?? '0').' reviews.',
                            'link' => 'https://www.google.com/maps/search/?api=1&query='.urlencode($name.' '.$province),
                        ];
                    }
                    if (! empty($results)) {
                        return $results;
                    }
                }
            } catch (ConnectionException $exception) {
                Log::warning('Google Places request failed; using planner catalog content.', [
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $this->catalogRecommendations($province);
    }

    private function catalogItinerary(string $location): array
    {
        return $this->catalogEntry($location)?->itinerary ?? ['hotels' => [], 'itinerary' => []];
    }

    private function catalogRecommendations(string $location): array
    {
        return $this->catalogEntry($location)?->recommendations ?? [];
    }

    private function catalogEntry(string $location): ?PlannerCatalog
    {
        return PlannerCatalog::where('valid', true)
            ->whereRaw('LOWER(location) = ?', [mb_strtolower(trim($location))])
            ->first();
    }
}
