<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_upload_and_persist_an_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $image = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l2cAAAAASUVORK5CYII=',
            true
        );
        $this->assertNotFalse($image);

        $response = $this->postJson('/api/profile/avatar', [
            'avatar' => UploadedFile::fake()->createWithContent('profile.png', $image),
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $avatarPath = $user->fresh()->avatar_path;
        $this->assertNotEmpty($avatarPath);
        Storage::disk('public')->assertExists($avatarPath);
    }
}
