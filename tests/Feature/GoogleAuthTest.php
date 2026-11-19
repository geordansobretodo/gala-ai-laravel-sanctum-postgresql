<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_login_verifies_the_token_and_returns_a_sanctum_token(): void
    {
        config()->set('services.google_auth.client_ids', ['web-client-id']);
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'web-client-id',
                'iss' => 'https://accounts.google.com',
                'exp' => (string) (time() + 3600),
                'email_verified' => 'true',
                'sub' => 'google-user-123',
                'email' => 'traveler@example.com',
                'name' => 'Google Traveler',
            ]),
        ]);

        $response = $this->postJson('/api/auth/google', [
            'id_token' => 'signed-google-id-token',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('user.email', 'traveler@example.com')
            ->assertJsonPath('user.username', 'Google Traveler')
            ->assertJsonStructure(['token', 'user']);

        $this->assertDatabaseHas('users', [
            'email' => 'traveler@example.com',
            'username' => 'Google Traveler',
        ]);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => User::where('email', 'traveler@example.com')->value('id'),
            'name' => 'gala-google',
        ]);
    }

    public function test_google_login_rejects_untrusted_audience(): void
    {
        config()->set('services.google_auth.client_ids', ['expected-client-id']);
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'other-client-id',
                'iss' => 'https://accounts.google.com',
                'exp' => (string) (time() + 3600),
                'email_verified' => true,
                'sub' => 'google-user-123',
                'email' => 'traveler@example.com',
            ]),
        ]);

        $this->postJson('/api/auth/google', [
            'id_token' => 'untrusted-google-id-token',
        ])
            ->assertUnauthorized()
            ->assertJson(['message' => 'Invalid Google ID token.']);

        $this->assertDatabaseMissing('users', [
            'email' => 'traveler@example.com',
        ]);
    }

    public function test_google_login_reports_missing_server_configuration(): void
    {
        config()->set('services.google_auth.client_ids', []);

        $this->postJson('/api/auth/google', [
            'id_token' => 'signed-google-id-token',
        ])
            ->assertStatus(503)
            ->assertJson([
                'message' => 'Google sign-in is not configured on the server.',
            ]);
    }
}
