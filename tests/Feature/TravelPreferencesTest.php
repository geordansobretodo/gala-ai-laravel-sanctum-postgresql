<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\GalaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TravelPreferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(GalaSeeder::class);
    }

    public function test_newly_registered_user_requires_preferences_onboarding(): void
    {
        $response = $this->postJson('/api/register', [
            'username' => 'New Traveler',
            'email' => 'new-traveler@example.com',
            'password' => 'password123',
            'gender' => 'Female',
            'birthdate' => '1999-03-14',
            'phone' => '+639171234567',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('user.needs_preferences_onboarding', true)
            ->assertJsonPath('user.travel_preferences', null);
    }

    public function test_planner_options_includes_themes_paces_and_budget_ranges(): void
    {
        $this->getJson('/api/planner/options')
            ->assertOk()
            ->assertJsonStructure([
                'provinces',
                'places',
                'counts',
                'genders',
                'themes',
                'paces',
                'budget_ranges',
            ])
            ->assertJsonPath('themes.0', 'Adventure & Outdoor')
            ->assertJsonPath('paces.0', 'Relaxed (1-2 spots/day)')
            ->assertJsonPath('budget_ranges.0', 'Budget (Under PHP 5,000)');
    }

    public function test_user_can_save_valid_travel_preferences_and_complete_onboarding(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->assertTrue($user->fresh()->needs_preferences_onboarding);

        $payload = [
            'preferred_provinces' => ['Palawan', 'Cebu'],
            'preferred_place_types' => ['Restaurant & Cafe', 'Beach & Resort'],
            'preferred_themes' => ['Beach & Island Hopping', 'Food & Culinary'],
            'preferred_companion' => 'Couple',
            'travel_pace' => 'Balanced (3-4 spots/day)',
            'budget_range' => 'Mid-Range (PHP 5,000 - 15,000)',
            'notes' => 'Love local seafood and sunrise spots.',
        ];

        $this->putJson('/api/preferences', $payload)
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('user.needs_preferences_onboarding', false)
            ->assertJsonPath('preferences.preferred_provinces', ['Palawan', 'Cebu'])
            ->assertJsonPath('preferences.preferred_themes', ['Beach & Island Hopping', 'Food & Culinary'])
            ->assertJsonPath('preferences.preferred_companion', 'Couple')
            ->assertJsonPath('preferences.travel_pace', 'Balanced (3-4 spots/day)')
            ->assertJsonPath('preferences.budget_range', 'Mid-Range (PHP 5,000 - 15,000)')
            ->assertJsonPath('preferences.notes', 'Love local seafood and sunrise spots.');

        $this->getJson('/api/preferences')
            ->assertOk()
            ->assertJsonPath('needs_preferences_onboarding', false)
            ->assertJsonPath('preferences.preferred_provinces.0', 'Palawan');
    }

    public function test_preferences_validation_rejects_unknown_options(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/preferences', [
            'preferred_provinces' => ['Atlantis'],
            'preferred_themes' => ['Unknown Theme'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['preferred_provinces.0', 'preferred_themes.0']);
    }

    public function test_user_can_skip_preferences_onboarding(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/preferences/skip')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('user.needs_preferences_onboarding', false)
            ->assertJsonPath('user.travel_preferences', null);
    }

    public function test_itinerary_and_recommendations_use_saved_user_preferences(): void
    {
        $user = User::factory()->create([
            'travel_preferences' => [
                'preferred_provinces' => ['Palawan'],
                'preferred_place_types' => ['Restaurant & Cafe'],
                'preferred_themes' => ['Food & Culinary'],
                'preferred_companion' => 'Couple',
                'travel_pace' => 'Relaxed (1-2 spots/day)',
                'budget_range' => 'Mid-Range (PHP 5,000 - 15,000)',
                'notes' => 'Vegetarian friendly',
            ],
            'preferences_completed_at' => now(),
        ]);
        Sanctum::actingAs($user);

        config()->set('services.openai.key', 'test-openai-key');
        config()->set('services.openstreetmap.enabled', false);

        Http::fake([
            'api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'hotels' => [],
                            'itinerary' => ['day_1' => ['theme' => 'Food & Culinary', 'places_to_visit' => []]],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $this->postJson('/api/planner/itinerary', [
            'location' => 'Palawan',
            'total_days' => 2,
            'place' => 'Tourist Attraction',
            'total_guest' => 'Couple',
        ])->assertOk();

        Http::assertSent(function ($request) {
            $userPrompt = $request['messages'][1]['content'] ?? '';

            return str_contains($userPrompt, 'Food & Culinary')
                && str_contains($userPrompt, 'Relaxed (1-2 spots/day)')
                && str_contains($userPrompt, 'Vegetarian friendly');
        });

        $this->postJson('/api/planner/recommendations', [
            'province' => 'Palawan',
            'place' => 'Tourist Attraction',
            'budget' => '10000',
            'total_guest' => 'Couple',
        ])
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Kalui Seafood Restaurant');
    }
}
