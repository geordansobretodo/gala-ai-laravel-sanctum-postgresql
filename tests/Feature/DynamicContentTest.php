<?php

namespace Tests\Feature;

use App\Models\CarouselImage;
use App\Models\PlannerOption;
use App\Models\TrendingPlace;
use App\Models\User;
use App\Services\GalaPlannerService;
use Database\Seeders\GalaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(GalaSeeder::class);
    }

    public function test_home_content_comes_from_database_and_image_files_exist(): void
    {
        CarouselImage::query()->create([
            'title' => 'Database slide',
            'subtitle' => 'Current content',
            'description' => 'Loaded from the database.',
            'image_path' => 'images/gala/carousel-1.jpg',
            'sort_order' => 0,
            'valid' => true,
        ]);
        TrendingPlace::query()->create([
            'trend_place_name' => 'Database destination',
            'trend_place_address' => 'Database location',
            'description' => 'Loaded from the database.',
            'photo_path' => 'images/gala/boracay.png',
            'rating' => 4,
            'sort_order' => 0,
            'valid' => true,
        ]);

        $this->getJson('/api/carousel-slides')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Database slide')
            ->assertJsonPath('data.0.image_url', url('images/gala/carousel-1.jpg'));

        $this->getJson('/api/trending-places')
            ->assertOk()
            ->assertJsonPath('data.0.trend_place_name', 'Database destination')
            ->assertJsonPath('data.0.image_url', url('images/gala/boracay.png'));

        foreach (CarouselImage::all() as $slide) {
            $this->assertFileExists(public_path($slide->image_path));
        }
        foreach (TrendingPlace::all() as $place) {
            $this->assertFileExists(public_path($place->photo_path));
        }
    }

    public function test_planner_options_are_returned_in_database_order_and_only_when_valid(): void
    {
        PlannerOption::query()->where('type', 'gender')->where('value', 'Female')->update([
            'valid' => false,
        ]);
        PlannerOption::query()->create([
            'type' => 'gender',
            'value' => 'Custom gender',
            'sort_order' => 4,
            'valid' => true,
        ]);
        PlannerOption::query()->create([
            'type' => 'gender',
            'value' => 'Inactive gender',
            'sort_order' => 0,
            'valid' => false,
        ]);
        PlannerOption::query()->create([
            'type' => 'province',
            'value' => 'Database destination',
            'sort_order' => 0,
            'valid' => true,
        ]);
        $this->seed(GalaSeeder::class);

        $this->getJson('/api/planner/options')
            ->assertOk()
            ->assertJsonPath('provinces.0', 'Database destination')
            ->assertJsonPath('genders', ['Male', 'Non-binary', 'Custom gender']);
    }

    public function test_planner_catalog_returns_database_records_and_empty_content_for_unseeded_locations(): void
    {
        $this->getJson('/api/planner/catalog?location=PALAWAN')
            ->assertOk()
            ->assertJsonPath('location', 'PALAWAN')
            ->assertJsonPath(
                'itinerary.hotels.0.hotel_name',
                'Hue Hotels and Resorts Puerto Princesa'
            )
            ->assertJsonPath('recommendations.0.name', "Baker's Hill");

        $this->getJson('/api/planner/catalog?location=Bohol')
            ->assertOk()
            ->assertJsonPath('itinerary.hotels', [])
            ->assertJsonPath('itinerary.itinerary', [])
            ->assertJsonPath('recommendations', []);
    }

    public function test_registration_options_are_validated_against_database_choices(): void
    {
        $this->postJson('/api/register', [
            'username' => 'Database User',
            'email' => 'database-user@example.com',
            'password' => 'password123',
            'gender' => 'Unlisted',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['gender']);
    }

    public function test_registration_accepts_an_active_gender_option_from_the_database(): void
    {
        PlannerOption::query()->create([
            'type' => 'gender',
            'value' => 'Custom gender',
            'sort_order' => 4,
            'valid' => true,
        ]);

        $this->postJson('/api/register', [
            'username' => 'Database User',
            'email' => 'database-user@example.com',
            'password' => 'password123',
            'gender' => 'Custom gender',
        ])
            ->assertCreated()
            ->assertJsonPath('user.gender', 'Custom gender');
    }

    public function test_profile_gender_updates_are_database_locked_but_allow_an_unchanged_legacy_value(): void
    {
        $user = User::factory()->create(['gender' => 'Legacy gender']);
        $this->actingAs($user)
            ->putJson('/api/profile', [
                'username' => $user->username ?? $user->name,
                'gender' => 'Unavailable gender',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['gender']);

        $this->putJson('/api/profile', [
            'username' => $user->username ?? $user->name,
            'gender' => 'Legacy gender',
        ])->assertOk();

        PlannerOption::query()->create([
            'type' => 'gender',
            'value' => 'Custom gender',
            'sort_order' => 4,
            'valid' => true,
        ]);

        $this->putJson('/api/profile', [
            'username' => $user->username ?? $user->name,
            'gender' => 'Custom gender',
        ])
            ->assertOk()
            ->assertJsonPath('user.gender', 'Custom gender');
    }

    public function test_planner_fallbacks_use_database_catalog_content(): void
    {
        config()->set('services.openai.key', null);
        config()->set('services.openstreetmap.enabled', false);

        $planner = app(GalaPlannerService::class);
        $itinerary = $planner->generateItinerary(
            'Palawan',
            2,
            'Tourist Attraction',
            'Solo'
        );
        $recommendations = $planner->getRecommendations(
            'Palawan',
            'Tourist Attraction',
            '5000',
            'Solo'
        );

        $this->assertSame(
            'Hue Hotels and Resorts Puerto Princesa',
            $itinerary['hotels'][0]['hotel_name']
        );
        $this->assertSame("Baker's Hill", $recommendations[0]['name']);
    }
}
