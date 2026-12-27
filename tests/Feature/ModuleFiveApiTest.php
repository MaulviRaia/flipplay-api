<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Database\Seeders\CreatorUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModuleFiveApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['jwt.secret' => 'module-five-feature-test-secret-key']);
    }

    public function test_registration_cannot_assign_the_creator_role(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Test User',
            'email' => 'test-user@example.test',
            'password' => 'TestPassword123!',
            'password_confirmation' => 'TestPassword123!',
            'role' => 'creator',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.role', 'user')
            ->assertJsonStructure(['data' => ['access_token', 'token_type', 'expires_in']]);

        $this->assertDatabaseHas('users', [
            'email' => 'test-user@example.test',
            'role' => 'user',
        ]);
    }

    public function test_creator_account_is_created_with_creator_role_by_seeder(): void
    {
        $this->seed(CreatorUserSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'creator@flipplay.test',
            'role' => 'creator',
        ]);
    }

    public function test_login_me_logout_and_revoked_token(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.test',
            'password' => 'TestPassword123!',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
        $login->assertUnauthorized();

        $login = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'TestPassword123!',
        ]);
        $login->assertOk();
        $token = $login->json('data.access_token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_creator_studio_requires_authentication_and_creator_role(): void
    {
        $this->getJson('/api/creator/studio/media')->assertUnauthorized();

        $user = User::factory()->create();
        $token = auth('api')->login($user);

        $this->withToken($token)
            ->getJson('/api/creator/studio/media')
            ->assertForbidden();
    }

    public function test_users_cannot_access_another_users_collection(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $token = auth('api')->login($user);

        $this->withToken($token)
            ->getJson("/api/users/{$otherUser->id}/collection")
            ->assertForbidden();
    }

    public function test_creator_can_upload_and_delete_a_media_image(): void
    {
        Storage::fake('public');

        $creator = User::factory()->create(['role' => 'creator']);
        $token = auth('api')->login($creator);
        $response = $this->withToken($token)->post('/api/creator/studio/media', [
            'title' => 'Uploaded Media',
            'type' => 'Anime',
            'genre' => 'Drama',
            'image' => UploadedFile::fake()->image('cover.png'),
        ]);

        $response->assertCreated();
        $mediaId = $response->json('data.id');
        $media = Media::findOrFail($mediaId);

        $this->assertNotNull($media->image_path);
        Storage::disk('public')->assertExists($media->image_path);
        $this->assertStringContainsString('/storage/media/', $response->json('data.image_url'));

        $this->withToken($token)
            ->deleteJson("/api/creator/studio/media/{$mediaId}")
            ->assertOk();

        Storage::disk('public')->assertMissing($media->image_path);
    }

    public function test_creator_studio_rejects_non_image_uploads_and_invalid_media(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $token = auth('api')->login($creator);

        $this->withToken($token)
            ->postJson('/api/creator/studio/media', [
                'type' => 'Anime',
                'genre' => 'Drama',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        $response = $this->withToken($token)
            ->withHeader('Accept', 'application/json')
            ->post('/api/creator/studio/media', [
                'title' => 'Invalid Image',
                'type' => 'Anime',
                'genre' => 'Drama',
                'image' => UploadedFile::fake()->create('payload.txt', 10, 'text/plain'),
            ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['image']);

        $this->withToken($token)
            ->withHeader('Accept', 'application/json')
            ->post('/api/creator/studio/media', [
                'title' => 'Oversized Image',
                'type' => 'Anime',
                'genre' => 'Drama',
                'image' => UploadedFile::fake()->image('oversized.png')->size(2049),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
    }

    public function test_public_catalog_is_read_only_while_creator_can_update_media(): void
    {
        $media = Media::create([
            'title' => 'Existing Media',
            'type' => 'Anime',
            'genre' => 'Action',
        ]);

        $this->getJson('/api/media')->assertOk();
        $this->getJson("/api/media/{$media->id}")->assertOk();
        $this->postJson('/api/media', [])->assertMethodNotAllowed();

        $creator = User::factory()->create(['role' => 'creator']);
        $token = auth('api')->login($creator);

        $this->withToken($token)
            ->patchJson("/api/creator/studio/media/{$media->id}", [
                'title' => 'Updated Media',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Media');

        $this->assertDatabaseHas('media', [
            'id' => $media->id,
            'title' => 'Updated Media',
        ]);
    }
}
