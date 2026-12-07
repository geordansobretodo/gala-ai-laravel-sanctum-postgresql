<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\GalaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OpenStreetMapPlacesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(GalaSeeder::class);
    }

    public function test_recommendations_fetch_places_from_openstreetmap_nominatim_and_overpass(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        config()->set('services.openstreetmap.enabled', true);

        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([
                [
                    'lat' => '9.8349',
                    'lon' => '118.7384',
                    'display_name' => 'Palawan, Mimaropa, Philippines',
                ],
            ]),
            'overpass-api.de/api/interpreter*' => Http::response([
                'elements' => [
                    [
                        'type' => 'node',
                        'id' => 123456789,
                        'lat' => 9.7967,
                        'lon' => 118.7429,
                        'tags' => [
                            'name' => 'Puerto Princesa Baywalk',
                            'tourism' => 'attraction',
                            'addr:city' => 'Puerto Princesa',
                            'description' => 'Scenic seaside promenade in Palawan.',
                        ],
                    ],
                    [
                        'type' => 'way',
                        'id' => 987654321,
                        'center' => [
                            'lat' => 9.7422,
                            'lon' => 118.7445,
                        ],
                        'tags' => [
                            'name' => 'Kalui Native Cafe',
                            'amenity' => 'restaurant',
                            'cuisine' => 'seafood;filipino',
                            'opening_hours' => 'Mo-Sa 11:00-22:00',
                            'addr:street' => '369 Rizal Avenue',
                            'addr:city' => 'Puerto Princesa',
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson('/api/planner/recommendations', [
            'province' => 'Palawan',
            'place' => 'Tourist Attraction',
            'budget' => '5000',
            'total_guest' => 'Solo',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.0.name', 'Puerto Princesa Baywalk')
            ->assertJsonPath('data.0.link', 'https://www.openstreetmap.org/node/123456789')
            ->assertJsonPath('data.0.description', 'Scenic seaside promenade in Palawan.')
            ->assertJsonPath('data.1.name', 'Kalui Native Cafe')
            ->assertJsonPath('data.1.link', 'https://www.openstreetmap.org/way/987654321')
            ->assertJsonPath('data.1.address', '369 Rizal Avenue, Puerto Princesa, Palawan');
    }

    public function test_recommendations_fall_back_to_nominatim_search_when_overpass_returns_no_elements(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        config()->set('services.openstreetmap.enabled', true);

        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::sequence()
                ->push([
                    [
                        'lat' => '11.9674',
                        'lon' => '121.9248',
                    ],
                ])
                ->push([
                    [
                        'name' => 'White Beach',
                        'display_name' => 'White Beach, Malay, Aklan, Philippines',
                        'lat' => '11.9612',
                        'lon' => '121.9244',
                        'osm_type' => 'way',
                        'osm_id' => 555666,
                        'type' => 'beach',
                        'address' => [
                            'town' => 'Malay',
                        ],
                        'extratags' => [
                            'description' => 'Famous powdery white sand beach.',
                        ],
                    ],
                ]),
            'overpass-api.de/api/interpreter*' => Http::response(['elements' => []]),
        ]);

        $this->postJson('/api/planner/recommendations', [
            'province' => 'Aklan (Boracay)',
            'place' => 'Beach & Resort',
            'budget' => '10000',
            'total_guest' => 'Couple',
        ])
            ->assertOk()
            ->assertJsonPath('data.0.name', 'White Beach')
            ->assertJsonPath('data.0.location', 'Malay')
            ->assertJsonPath('data.0.link', 'https://www.openstreetmap.org/way/555666');
    }
}
