<?php

namespace Tests\Feature;

use App\Models\SavedPlace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SavedPlaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_list_and_delete_saved_place(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $createResponse = $this->postJson('/api/places', [
            'name' => 'El Nido Lagoon',
            'type' => 'Beach & Resort',
            'location' => 'Palawan',
            'description' => 'Island hopping tour stop.',
            'date' => '2026-12-20',
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.title', 'El Nido Lagoon')
            ->assertJsonPath('data.start', '2026-12-20');

        $placeId = $createResponse->json('data.id');

        $this->getJson('/api/places')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $placeId);

        $this->deleteJson("/api/places/{$placeId}")
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('saved_places', ['id' => $placeId]);
    }

    public function test_user_cannot_delete_another_users_saved_place(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $savedPlace = SavedPlace::create([
            'user_id' => $owner->id,
            'name' => 'Chocolate Hills',
            'type' => 'Nature & Park',
            'location' => 'Bohol',
            'description' => 'Scenic viewpoint.',
            'visit_date' => '2026-12-22',
        ]);

        Sanctum::actingAs($otherUser);

        $this->deleteJson("/api/places/{$savedPlace->id}")
            ->assertForbidden()
            ->assertJsonPath('message', 'Forbidden');

        $this->assertDatabaseHas('saved_places', ['id' => $savedPlace->id]);
    }
}