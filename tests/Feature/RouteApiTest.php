<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Routes\Enums\RouteDifficulty;
use Modules\Routes\Models\Route;
use Modules\Routes\Services\DistanceCalculatorService;
use Tests\TestCase;

class RouteApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_routes_endpoints(): void
    {
        $this->getJson('/api/routes')->assertUnauthorized();
        $this->postJson('/api/routes', [])->assertUnauthorized();
    }

    public function test_creating_route_calculates_distance_via_haversine_and_ignores_request_distance(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $path = [
            ['lat' => -6.917464, 'lng' => 107.619123],
            ['lat' => -6.902481, 'lng' => 107.618810],
            ['lat' => -6.891480, 'lng' => 107.610659],
        ];

        $expectedDistance = app(DistanceCalculatorService::class)->calculateFromPath($path);

        $response = $this->postJson('/api/routes', [
            'name' => 'Bandung Morning Loop',
            'description' => 'Rute santai pagi hari',
            'difficulty' => RouteDifficulty::Easy->value,
            'distance' => 999.99,
            'path' => $path,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Bandung Morning Loop')
            ->assertJsonPath('data.difficulty', 'easy')
            ->assertJsonPath('data.is_published', false)
            ->assertJsonPath('data.created_by', $user->id)
            ->assertJsonPath('data.distance', $expectedDistance);

        $this->assertNotEquals(999.99, $response->json('data.distance'));
    }

    public function test_creating_route_requires_valid_path_and_difficulty(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/routes', [
            'name' => 'Invalid Route',
            'difficulty' => 'extreme',
            'path' => [
                ['lat' => -6.917464, 'lng' => 107.619123],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['difficulty', 'path']);
    }

    public function test_creator_can_update_route_and_distance_is_recalculated(): void
    {
        $creator = User::factory()->create();
        $otherUser = User::factory()->create();

        $route = Route::factory()->create([
            'created_by' => $creator->id,
            'distance' => 1.5,
        ]);

        Sanctum::actingAs($otherUser);
        $this->putJson("/api/routes/{$route->id}", [
            'name' => 'Hijacked Name',
        ])->assertForbidden();

        $newPath = [
            ['lat' => -6.917464, 'lng' => 107.619123],
            ['lat' => -6.850000, 'lng' => 107.650000],
        ];
        $expectedDistance = app(DistanceCalculatorService::class)->calculateFromPath($newPath);

        Sanctum::actingAs($creator);
        $response = $this->putJson("/api/routes/{$route->id}", [
            'name' => 'Updated Loop',
            'difficulty' => RouteDifficulty::Hard->value,
            'distance' => 500.0,
            'path' => $newPath,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Updated Loop')
            ->assertJsonPath('data.difficulty', 'hard')
            ->assertJsonPath('data.distance', $expectedDistance);
    }

    public function test_creator_can_delete_route_while_other_users_cannot(): void
    {
        $creator = User::factory()->create();
        $otherUser = User::factory()->create();

        $route = Route::factory()->create(['created_by' => $creator->id]);

        Sanctum::actingAs($otherUser);
        $this->deleteJson("/api/routes/{$route->id}")->assertForbidden();

        Sanctum::actingAs($creator);
        $this->deleteJson("/api/routes/{$route->id}")->assertOk();

        $this->assertDatabaseMissing('routes', ['id' => $route->id]);
    }

    public function test_admin_cannot_access_any_routes_endpoints(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $route = Route::factory()->published()->create(['created_by' => $owner->id]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/routes')->assertForbidden();
        $this->postJson('/api/routes', [
            'name' => 'Admin Route',
            'difficulty' => RouteDifficulty::Easy->value,
            'path' => [
                ['lat' => -6.917464, 'lng' => 107.619123],
                ['lat' => -6.902481, 'lng' => 107.618810],
            ],
        ])->assertForbidden();
        $this->getJson("/api/routes/{$route->id}")->assertForbidden();
        $this->putJson("/api/routes/{$route->id}", ['name' => 'Admin Edit'])->assertForbidden();
        $this->deleteJson("/api/routes/{$route->id}")->assertForbidden();
        $this->patchJson("/api/routes/{$route->id}/publish", ['is_published' => false])->assertForbidden();
    }

    public function test_index_returns_own_routes_and_other_users_published_routes_only(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownPrivate = Route::factory()->create(['created_by' => $user->id, 'is_published' => false]);
        $ownPublished = Route::factory()->published()->create(['created_by' => $user->id]);
        $otherPublished = Route::factory()->published()->create(['created_by' => $otherUser->id]);
        $otherPrivate = Route::factory()->create(['created_by' => $otherUser->id, 'is_published' => false]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/routes')->assertOk();

        $returnedIds = collect($response->json('data'))->pluck('id')->all();

        $this->assertContains($ownPrivate->id, $returnedIds);
        $this->assertContains($ownPublished->id, $returnedIds);
        $this->assertContains($otherPublished->id, $returnedIds);
        $this->assertNotContains($otherPrivate->id, $returnedIds);
    }

    public function test_show_denies_other_users_unpublished_route_and_allows_own_or_published_route(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $unpublishedRoute = Route::factory()->create([
            'created_by' => $owner->id,
            'is_published' => false,
        ]);
        $publishedRoute = Route::factory()->published()->create([
            'created_by' => $owner->id,
        ]);

        Sanctum::actingAs($otherUser);
        $this->getJson("/api/routes/{$unpublishedRoute->id}")->assertForbidden();
        $this->getJson("/api/routes/{$publishedRoute->id}")
            ->assertOk()
            ->assertJsonPath('data.is_published', true);

        Sanctum::actingAs($owner);
        $this->getJson("/api/routes/{$unpublishedRoute->id}")
            ->assertOk()
            ->assertJsonPath('data.is_published', false);
    }

    public function test_only_route_owner_can_publish_or_unpublish_route(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $route = Route::factory()->create([
            'created_by' => $owner->id,
            'is_published' => false,
        ]);

        Sanctum::actingAs($otherUser);
        $this->patchJson("/api/routes/{$route->id}/publish", [
            'is_published' => true,
        ])->assertForbidden();

        Sanctum::actingAs($admin);
        $this->patchJson("/api/routes/{$route->id}/publish", [
            'is_published' => true,
        ])->assertForbidden();

        Sanctum::actingAs($owner);
        $this->patchJson("/api/routes/{$route->id}/publish", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_published']);

        $this->patchJson("/api/routes/{$route->id}/publish", [
            'is_published' => true,
        ])->assertOk()
            ->assertJsonPath('data.is_published', true);

        $this->patchJson("/api/routes/{$route->id}/publish", [
            'is_published' => false,
        ])->assertOk()
            ->assertJsonPath('data.is_published', false);
    }
}
