<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\BikeType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_bike_types_and_defaults_to_user_role(): void
    {
        $roadBike = BikeType::factory()->create(['name' => 'Road Bike']);
        $mtb = BikeType::factory()->create(['name' => 'MTB']);

        $response = $this->postJson('/api/register', [
            'name' => 'Budi Pesepeda',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
            'bike_type_ids' => [$roadBike->id, $mtb->id],
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email', 'role', 'bike_types'],
                'token',
                'token_type',
            ])
            ->assertJsonPath('user.email', 'budi@example.com')
            ->assertJsonPath('user.role', UserRole::User->value)
            ->assertJsonCount(2, 'user.bike_types');

        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'role' => UserRole::User->value,
        ]);
    }

    public function test_user_can_login_and_invalid_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'sari@example.com',
            'password' => 'secret1234',
        ]);

        $this->postJson('/api/login', [
            'email' => 'sari@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $response = $this->postJson('/api/login', [
            'email' => 'sari@example.com',
            'password' => 'secret1234',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['message', 'user', 'token', 'token_type']);
    }

    public function test_authenticated_user_can_fetch_profile_with_role_and_bike_types(): void
    {
        $bikeType = BikeType::factory()->create(['name' => 'BMX']);
        $user = User::factory()->create(['role' => UserRole::User]);
        $user->bikeTypes()->attach($bikeType->id);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/user');

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.role', 'user')
            ->assertJsonPath('data.bike_types.0.name', 'BMX');
    }

    public function test_authenticated_user_can_logout_and_revoke_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
